<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Actions\SubmitVerification;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Http\Resources\OnboardingProgressResource;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OnboardingWebController extends Controller
{
    /**
     * Resolve the active merchant for the current user, or null if none.
     */
    protected function getActiveMerchant(Request $request): ?Merchant
    {
        $user = $request->user();

        return Merchant::query()
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->with(['stores.location', 'stores.listings.variant.product', 'stores.market', 'onboarding', 'documents', 'categories'])
            ->first();
    }

    /**
     * Onboarding Milestone Hub.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if ($merchant && $merchant->verification_status?->isApproved()) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.dashboard')
                ->with('info', 'Your business is fully verified! Welcome to your merchant management panel.');
        }

        if (! $merchant) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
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

        $merchant = $this->getActiveMerchant($request);

        if ($merchant) {
            // Already has business, redirect to store creation
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.store');
        }

        $merchant = $action->execute($request->user(), CreateMerchantData::fromRequest($request));

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding.store')
            ->with('success', __('تم إنشاء النشاط التجاري بنجاح! الخطوة التالية: تسجيل متجرك الفعلي.'));
    }

    /**
     * Stage 3: Physical Store Registration Form.
     */
    public function storeForm(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
        }

        $markets = Market::where('status', 'active')->orderBy('name_ar')->get();
        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();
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
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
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
            'whatsapp_phone' => ['nullable', 'string', 'max:20'],
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'category_ids' => ['nullable', 'array'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'storefront_file' => ['nullable', 'image', 'max:10240'],
            'interior_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $logoKey = null;
        if ($request->hasFile('logo_file')) {
            $logoKey = $request->file('logo_file')->storeAs("stores/{$merchant->public_id}", 'logo_'.Str::random(8).'.'.$request->file('logo_file')->getClientOriginalExtension(), 'local');
        }

        $storefrontKey = null;
        if ($request->hasFile('storefront_file')) {
            $storefrontKey = $request->file('storefront_file')->storeAs("stores/{$merchant->public_id}", 'front_'.Str::random(8).'.'.$request->file('storefront_file')->getClientOriginalExtension(), 'local');
        }

        $interiorKey = null;
        if ($request->hasFile('interior_file')) {
            $interiorKey = $request->file('interior_file')->storeAs("stores/{$merchant->public_id}", 'interior_'.Str::random(8).'.'.$request->file('interior_file')->getClientOriginalExtension(), 'local');
        }

        $storeData = new CreateStoreData(
            marketId: (int) $request->input('market_id'),
            nameAr: $request->input('name_ar'),
            nameEn: $request->input('name_en'),
            storeTypeId: $request->filled('store_type_id') ? (int) $request->input('store_type_id') : null,
            governorateId: $request->filled('governorate_id') ? (int) $request->input('governorate_id') : null,
            cityId: $request->filled('city_id') ? (int) $request->input('city_id') : null,
            district: $request->input('district'),
            description: $request->input('description'),
            contactPhone: $request->input('contact_phone'),
            whatsappPhone: $request->input('whatsapp_phone'),
            addressText: $request->input('address_text'),
            latitude: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            longitude: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            logoKey: $logoKey,
            storefrontPhotoKey: $storefrontKey,
            interiorPhotoKey: $interiorKey,
            categoryIds: (array) $request->input('category_ids', []),
        );

        $action->execute($merchant, $storeData);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding.verification')
            ->with('success', __('تم تسجيل المتجر بنجاح! الخطوة التالية: تقديم مستند السجل التجاري لتوثيق المتجر.'));
    }

    /**
     * Stage 4: Legacy listing step redirected to verification.
     */
    public function listingForm(Request $request): RedirectResponse
    {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding.verification');
    }

    /**
     * Legacy save listing redirected to verification.
     */
    public function saveListing(Request $request): RedirectResponse
    {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding.verification');
    }

    /**
     * Stage 6: Business Verification Documents Form.
     */
    public function verificationForm(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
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
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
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
            return back()->withErrors(['documents' => __('يرجى اختيار ملف واحد على الأقل للرفع.')]);
        }

        $action->execute($merchant, $request->user(), $documents);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding')
            ->with('success', __('تم إرسال مستندات التوثيق بنجاح! سيتم مراجعتها من قِبل الإدارة.'));
    }
}
