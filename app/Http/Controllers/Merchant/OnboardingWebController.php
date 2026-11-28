<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Actions\SubmitVerification;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Http\Resources\OnboardingProgressResource;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use App\Services\Images\ImageUploadService;
use App\Services\OtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OnboardingWebController extends Controller
{
    /**
     * Resolve the active merchant for the current user, or null if none.
     */
    protected function getActiveMerchant(Request $request): ?Merchant
    {
        return $request->user()?->activeMerchant();
    }

    /**
     * Onboarding Milestone Hub.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if ($merchant && $merchant->verification_status?->isApproved()) {
            return localized_redirect('merchant.dashboard')
                ->with('info', __('merchant.onboarding.flash.verified_welcome'));
        }

        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        $progressData = (new OnboardingProgressResource($merchant))->toArray($request);

        return view('merchant.onboarding.dashboard', [
            'merchant' => $merchant,
            'progress' => $progressData,
            'user' => $request->user(),
        ]);
    }

    /**
     * Stage 2: Business Profile Registration Form.
     */
    public function businessForm(Request $request): View
    {
        $merchant = $this->getActiveMerchant($request);
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('sort_order')->get();

        return view('merchant.onboarding.business', [
            'merchant' => $merchant,
            'categories' => $categories,
            'user' => $request->user(),
        ]);
    }

    /**
     * Save Business Profile.
     */
    public function saveBusiness(Request $request, CreateMerchant $action): RedirectResponse
    {
        $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'business_type' => ['required', 'string', 'in:retail,wholesale,both'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'primary_category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        if (! $request->filled('legal_name') && $request->filled('display_name')) {
            $request->merge(['legal_name' => $request->input('display_name')]);
        }

        $merchant = $this->getActiveMerchant($request);

        if ($merchant) {
            if ($merchant->verification_status?->isApproved()) {
                return back()->withErrors(['status' => __('merchant.onboarding.flash.locked_approved')]);
            }

            $this->maybeWithdrawPendingSubmission($merchant);

            $merchant->update([
                'display_name' => $request->input('display_name'),
                'legal_name' => $request->input('legal_name'),
                'business_type' => $request->input('business_type'),
                'description' => $request->input('description'),
            ]);

            $this->syncCategories($merchant, $request);

            if ($request->input('action') === 'save_and_hub' || $request->boolean('return_to_hub')) {
                return localized_redirect('merchant.onboarding')
                    ->with('success', __('merchant.onboarding.flash.business_updated'));
            }

            if (config('services.otp.enabled')) {
                if (empty($request->user()->phone_verified_at)) {
                    return localized_redirect('merchant.onboarding.phone_otp')
                        ->with('success', __('merchant.onboarding.flash.business_updated'));
                }

                if (empty($request->user()->email_verified_at)) {
                    return localized_redirect('merchant.onboarding.email_otp')
                        ->with('success', __('merchant.onboarding.flash.business_updated'));
                }
            }

            return localized_redirect('merchant.onboarding.store')
                ->with('success', __('merchant.onboarding.flash.business_updated'));
        }

        $merchant = $action->execute($request->user(), CreateMerchantData::fromRequest($request));

        if ($request->input('action') === 'save_and_hub' || $request->boolean('return_to_hub')) {
            return localized_redirect('merchant.onboarding')
                ->with('success', __('merchant.onboarding.flash.business_saved'));
        }

        if (config('services.otp.enabled')) {
            if (empty($request->user()->phone_verified_at)) {
                return localized_redirect('merchant.onboarding.phone_otp')
                    ->with('success', __('merchant.onboarding.flash.business_saved'));
            }

            if (empty($request->user()->email_verified_at)) {
                return localized_redirect('merchant.onboarding.email_otp')
                    ->with('success', __('merchant.onboarding.flash.business_saved'));
            }
        }

        return localized_redirect('merchant.onboarding.store')
            ->with('success', __('merchant.onboarding.flash.business_saved'));
    }

    /**
     * Stage 2: Phone OTP Verification Form.
     */
    public function phoneOtpForm(Request $request, OtpService $otpService): View|RedirectResponse
    {
        if (! config('services.otp.enabled')) {
            return localized_redirect('merchant.onboarding.store');
        }

        $user = $request->user();
        $merchant = $this->getActiveMerchant($request);

        if (! empty($user->phone_verified_at)) {
            if (empty($user->email_verified_at)) {
                return localized_redirect('merchant.onboarding.email_otp');
            }

            return localized_redirect('merchant.onboarding.store');
        }

        $cooldown = $otpService->getRemainingCooldown($user, OtpService::TYPE_PHONE);

        // Auto-generate code if none was sent yet
        if ($cooldown === 0 && ! empty($user->phone)) {
            try {
                $otpService->generate($user, OtpService::TYPE_PHONE);
                $cooldown = OtpService::RESEND_COOLDOWN_SECONDS;
            } catch (\Throwable) {
                // Ignore if rate-limited or error
            }
        }

        return view('merchant.onboarding.phone-otp', [
            'user' => $user,
            'merchant' => $merchant,
            'phone' => $user->phone ?? '',
            'cooldown' => $cooldown,
        ]);
    }

    /**
     * Verify Phone OTP.
     */
    public function verifyPhoneOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $otpService->verify($user, OtpService::TYPE_PHONE, (string) $request->input('code'));

        $successMsg = app()->getLocale() === 'ar'
            ? 'تم التحقق من رقم هاتفك بنجاح!'
            : 'Phone number verified successfully!';

        if (empty($user->email_verified_at)) {
            return localized_redirect('merchant.onboarding.email_otp')
                ->with('success', $successMsg);
        }

        return localized_redirect('merchant.onboarding.store')
            ->with('success', $successMsg);
    }

    /**
     * Resend Phone OTP.
     */
    public function resendPhoneOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $request->user();
        $otpService->generate($user, OtpService::TYPE_PHONE);

        $msg = app()->getLocale() === 'ar'
            ? 'تم إرسال رمز تحقق جديد إلى هاتفك عبر رسالة نصية!'
            : 'A new verification code has been sent to your phone via SMS!';

        return back()->with('success', $msg);
    }

    /**
     * Stage 3: Email OTP Verification Form.
     */
    public function emailOtpForm(Request $request, OtpService $otpService): View|RedirectResponse
    {
        if (! config('services.otp.enabled')) {
            return localized_redirect('merchant.onboarding.store');
        }

        $user = $request->user();
        $merchant = $this->getActiveMerchant($request);

        if (! empty($user->email_verified_at)) {
            return localized_redirect('merchant.onboarding.store');
        }

        $cooldown = $otpService->getRemainingCooldown($user, OtpService::TYPE_EMAIL);

        if ($cooldown === 0 && ! empty($user->email)) {
            try {
                $otpService->generate($user, OtpService::TYPE_EMAIL);
                $cooldown = OtpService::RESEND_COOLDOWN_SECONDS;
            } catch (\Throwable) {
                // Ignore if rate-limited or error
            }
        }

        return view('merchant.onboarding.email-otp', [
            'user' => $user,
            'merchant' => $merchant,
            'email' => $user->email ?? '',
            'cooldown' => $cooldown,
        ]);
    }

    /**
     * Verify Email OTP.
     */
    public function verifyEmailOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $otpService->verify($user, OtpService::TYPE_EMAIL, (string) $request->input('code'));

        $successMsg = app()->getLocale() === 'ar'
            ? 'تم التحقق من بريدك الإلكتروني بنجاح!'
            : 'Email address verified successfully!';

        return localized_redirect('merchant.onboarding.store')
            ->with('success', $successMsg);
    }

    /**
     * Resend Email OTP.
     */
    public function resendEmailOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $request->user();
        $otpService->generate($user, OtpService::TYPE_EMAIL);

        $msg = app()->getLocale() === 'ar'
            ? 'تم إرسال رمز تحقق جديد إلى بريدك الإلكتروني!'
            : 'A new verification code has been sent to your email!';

        return back()->with('success', $msg);
    }

    /**
     * Stage 3: Physical Store Registration Form.
     */
    public function storeForm(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        $markets = Market::where('status', 'active')->orderBy('name_ar')->get();
        $storeTypes = StoreType::with('categories')->where('is_active', true)->orderBy('sort_order')->get();
        $governorates = Governorate::with('cities')->orderBy('name_ar')->get();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $store = $merchant->stores()->first();

        return view('merchant.onboarding.store', [
            'merchant' => $merchant,
            'store' => $store,
            'markets' => $markets,
            'storeTypes' => $storeTypes,
            'governorates' => $governorates,
            'categories' => $categories,
            'user' => $request->user(),
        ]);
    }

    /**
     * Save Physical Store.
     */
    public function saveStore(Request $request, CreateStore $action): RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        if ($merchant->verification_status?->isApproved()) {
            return back()->withErrors(['status' => __('merchant.onboarding.flash.locked_approved')]);
        }

        $request->validate([
            'market_id' => ['required', 'integer', 'exists:markets,id'],
            'store_type_id' => ['nullable', 'integer', 'exists:store_types,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'district' => ['nullable', 'string', 'max:100'],
            'name_ar' => ['required', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'plus_code' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'storefront_file' => ['nullable', 'image', 'max:10240'],
            'interior_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $selectedStoreTypeId = $request->filled('store_type_id') ? (int) $request->input('store_type_id') : null;
        if ($selectedStoreTypeId) {
            $selectedType = StoreType::with('categories')->find($selectedStoreTypeId);
            $presetIds = $selectedType ? $selectedType->getPresetCategoryIds() : [];

            if (! empty($presetIds) && $request->filled('category_ids')) {
                $invalidCategories = array_diff((array) $request->input('category_ids'), $presetIds);
                if (! empty($invalidCategories)) {
                    throw ValidationException::withMessages([
                        'category_ids' => [__('One or more selected categories are not permitted for this store type.')],
                    ]);
                }
            }
        }

        $store = $merchant->stores()->first();
        $imageUpload = app(ImageUploadService::class);

        $logoKey = null;
        if ($request->hasFile('logo_file')) {
            $logoKey = $imageUpload->replace($request->file('logo_file'), $store?->logo_key, 'stores', $merchant->public_id)['object_key'];
        }

        $storefrontKey = null;
        if ($request->hasFile('storefront_file')) {
            $storefrontKey = $imageUpload->replace($request->file('storefront_file'), $store?->storefront_photo_key, 'stores', $merchant->public_id)['object_key'];
        }

        $interiorKey = null;
        if ($request->hasFile('interior_file')) {
            $interiorKey = $imageUpload->replace($request->file('interior_file'), $store?->interior_photo_key, 'stores', $merchant->public_id)['object_key'];
        }

        if ($store) {
            $this->maybeWithdrawPendingSubmission($merchant);

            $updateData = [
                'market_id' => (int) $request->input('market_id'),
                'name_ar' => $request->input('name_ar'),
                'name_en' => $request->filled('name_en') ? $request->input('name_en') : $request->input('name_ar'),
                'store_type_id' => $request->filled('store_type_id') ? (int) $request->input('store_type_id') : $store->store_type_id,
                'governorate_id' => $request->filled('governorate_id') ? (int) $request->input('governorate_id') : $store->governorate_id,
                'city_id' => $request->filled('city_id') ? (int) $request->input('city_id') : $store->city_id,
                'district' => $request->input('district', $store->district),
                'description' => $request->input('description', $store->description),
                'contact_phone' => $request->input('contact_phone', $store->contact_phone),
            ];

            if ($logoKey) {
                $updateData['logo_key'] = $logoKey;
            }
            if ($storefrontKey) {
                $updateData['storefront_photo_key'] = $storefrontKey;
            }
            if ($interiorKey) {
                $updateData['interior_photo_key'] = $interiorKey;
            }

            $store->update($updateData);

            if ($request->filled('address_text')) {
                $store->location()->updateOrCreate(
                    ['store_id' => $store->id],
                    [
                        'address_text' => $request->input('address_text'),
                        'plus_code' => $request->filled('plus_code') ? trim((string) $request->input('plus_code')) : null,
                        'latitude' => $request->filled('latitude') ? (float) $request->input('latitude') : null,
                        'longitude' => $request->filled('longitude') ? (float) $request->input('longitude') : null,
                    ]
                );
            }

            $categoryIds = $request->filled('category_ids')
                ? (array) $request->input('category_ids')
                : ($store->storeType ? $store->storeType->categories()->pluck('categories.id')->all() : []);

            if (! empty($categoryIds)) {
                $syncData = [];
                foreach ($categoryIds as $catId) {
                    $syncData[$catId] = ['is_primary' => false];
                }
                $store->categories()->sync($syncData);
            }

            if ($request->input('action') === 'save_and_hub' || $request->boolean('return_to_hub')) {
                return localized_redirect('merchant.onboarding')
                    ->with('success', __('merchant.onboarding.flash.store_updated'));
            }

            return localized_redirect('merchant.onboarding.verification')
                ->with('success', __('merchant.onboarding.flash.store_updated'));
        }

        $finalCategoryIds = $request->filled('category_ids')
            ? (array) $request->input('category_ids')
            : ($selectedStoreTypeId && isset($selectedType) ? $selectedType->categories()->pluck('categories.id')->all() : []);

        $storeData = new CreateStoreData(
            marketId: (int) $request->input('market_id'),
            nameAr: $request->input('name_ar'),
            nameEn: $request->filled('name_en') ? $request->input('name_en') : $request->input('name_ar'),
            storeTypeId: $selectedStoreTypeId,
            governorateId: $request->filled('governorate_id') ? (int) $request->input('governorate_id') : null,
            cityId: $request->filled('city_id') ? (int) $request->input('city_id') : null,
            district: $request->input('district'),
            description: $request->input('description'),
            contactPhone: $request->input('contact_phone'),
            addressText: $request->input('address_text'),
            plusCode: $request->filled('plus_code') ? trim((string) $request->input('plus_code')) : null,
            latitude: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            longitude: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            logoKey: $logoKey,
            storefrontPhotoKey: $storefrontKey,
            interiorPhotoKey: $interiorKey,
            categoryIds: $finalCategoryIds,
        );

        $action->execute($merchant, $storeData);

        if ($request->input('action') === 'save_and_hub' || $request->boolean('return_to_hub')) {
            return localized_redirect('merchant.onboarding')
                ->with('success', __('merchant.onboarding.flash.store_saved'));
        }

        return localized_redirect('merchant.onboarding.verification')
            ->with('success', __('merchant.onboarding.flash.store_saved'));
    }

    /**
     * Stage 6: Business Verification Documents Form.
     */
    public function verificationForm(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        $documents = $merchant->documents()->latest()->get();
        $reviews = $merchant->verificationReviews()->with('reviewer')->latest('created_at')->get();

        return view('merchant.onboarding.verification', [
            'merchant' => $merchant,
            'documents' => $documents,
            'reviews' => $reviews,
            'user' => $request->user(),
        ]);
    }

    /**
     * Save Verification Documents.
     */
    public function saveVerification(Request $request, SubmitVerification $action): RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        if ($merchant->verification_status?->isApproved()) {
            return back()->withErrors(['documents' => __('merchant.onboarding.flash.locked_approved')]);
        }

        $request->validate([
            'national_id_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'commercial_register_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'tax_card_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'other_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $documents = [];
        if ($request->hasFile('national_id_file')) {
            $documents[] = [
                'file' => $request->file('national_id_file'),
                'document_type' => 'national_id',
            ];
        }
        if ($request->hasFile('commercial_register_file')) {
            $documents[] = [
                'file' => $request->file('commercial_register_file'),
                'document_type' => 'commercial_register',
            ];
        }
        if ($request->hasFile('tax_card_file')) {
            $documents[] = [
                'file' => $request->file('tax_card_file'),
                'document_type' => 'tax_card',
            ];
        }
        if ($request->hasFile('other_file')) {
            $documents[] = [
                'file' => $request->file('other_file'),
                'document_type' => 'other',
            ];
        }

        if (empty($documents)) {
            return back()->withErrors(['documents' => __('merchant.onboarding.flash.no_documents_selected')]);
        }

        $action->execute($merchant, $request->user(), $documents);

        return localized_redirect('merchant.onboarding')
            ->with('success', __('merchant.onboarding.flash.verification_submitted'));
    }

    /**
     * If the merchant is currently under pending review, automatically withdraw the submission
     * when they modify their onboarding identity or storefront information.
     */
    protected function maybeWithdrawPendingSubmission(Merchant $merchant): void
    {
        if ($merchant->verification_status === VerificationStatus::Pending) {
            $merchant->update(['verification_status' => VerificationStatus::NotSubmitted]);
            if ($merchant->onboarding) {
                $merchant->onboarding->update(['verification_submitted' => false]);
            }
        }
    }

    /**
     * Synchronize business primary and secondary categories.
     */
    protected function syncCategories(Merchant $merchant, Request $request): void
    {
        $primaryId = $request->input('primary_category_id');
        $categoryIds = (array) $request->input('category_ids', []);
        if ($primaryId && ! in_array($primaryId, $categoryIds)) {
            $categoryIds[] = (int) $primaryId;
        }

        if (! empty($categoryIds)) {
            $syncData = [];
            foreach ($categoryIds as $catId) {
                $syncData[(int) $catId] = [
                    'is_primary' => ((int) $catId === (int) $primaryId),
                ];
            }
            $merchant->categories()->sync($syncData);
        }
    }
}
