<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Catalog\Models\Category;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use App\Services\Images\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class StoreController extends Controller
{
    use HasActiveStore;

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $stores = Store::query()
            ->where('merchant_id', $merchant?->id ?? 0)
            ->with(['market', 'location', 'storeType', 'governorate', 'city', 'categories', 'hours'])
            ->withCount(['listings', 'suborders'])
            ->get();

        $canAddStore = $merchant ? $merchant->canCreateAdditionalStore() : false;
        $storeTypes = StoreType::with('categories')->where('is_active', true)->orderBy('sort_order')->get();
        $markets = Market::where('status', 'active')->orderBy('name_ar')->get();
        $governorates = Governorate::orderBy('name_ar')->get();

        return view('merchant.stores.index', compact(
            'stores',
            'merchant',
            'activeStore',
            'canAddStore',
            'storeTypes',
            'markets',
            'governorates'
        ));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || ! $merchant->canCreateAdditionalStore()) {
            return localized_redirect('merchant.stores.index')
                ->with('error', __('لا يمكنك إضافة متجر جديد قبل توثيق واعتماد متجرك الأول بنجاح من قِبل الإدارة.'));
        }

        $storeTypes = StoreType::with('categories')->where('is_active', true)->orderBy('sort_order')->get();
        $markets = Market::with('city.governorate')->where('status', 'active')->orderBy('name_ar')->get();
        $governorates = Governorate::with('cities')->orderBy('name_ar')->get();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('merchant.stores.create', compact(
            'merchant',
            'storeTypes',
            'markets',
            'governorates',
            'categories'
        ));
    }

    public function store(Request $request, CreateStore $createStoreAction): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || ! $merchant->canCreateAdditionalStore()) {
            return localized_redirect('merchant.stores.index')
                ->with('error', __('لا يمكنك إضافة متجر جديد قبل توثيق واعتماد متجرك الأول بنجاح من قِبل الإدارة.'));
        }

        $request->validate([
            'market_id' => ['required', 'integer', 'exists:markets,id'],
            'store_type_id' => ['required', 'integer', 'exists:store_types,id'],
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
            'category_scope' => ['nullable', 'string', 'in:preset,custom'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'storefront_file' => ['nullable', 'image', 'max:10240'],
            'interior_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $storeType = StoreType::with('categories')->find($request->input('store_type_id'));
        $presetIds = $storeType ? $storeType->getPresetCategoryIds() : [];

        if (! empty($presetIds) && $request->filled('category_ids')) {
            $invalid = array_diff((array) $request->input('category_ids'), $presetIds);
            if (! empty($invalid)) {
                throw ValidationException::withMessages([
                    'category_ids' => [__('One or more selected categories are not permitted for this store type.')],
                ]);
            }
        }

        $imageUpload = app(ImageUploadService::class);

        $logoKey = null;
        if ($request->hasFile('logo_file')) {
            $logoKey = $imageUpload->upload($request->file('logo_file'), 'stores', $merchant->public_id)['object_key'];
        }

        $storefrontKey = null;
        if ($request->hasFile('storefront_file')) {
            $storefrontKey = $imageUpload->upload($request->file('storefront_file'), 'stores', $merchant->public_id)['object_key'];
        }

        $interiorKey = null;
        if ($request->hasFile('interior_file')) {
            $interiorKey = $imageUpload->upload($request->file('interior_file'), 'stores', $merchant->public_id)['object_key'];
        }

        $selectedMarket = Market::with('city.governorate')->find($request->input('market_id'));
        $cityId = $request->filled('city_id') ? (int) $request->input('city_id') : $selectedMarket?->city_id;
        $govId = $request->filled('governorate_id') ? (int) $request->input('governorate_id') : $selectedMarket?->city?->governorate_id;
        $district = $request->filled('district') ? $request->input('district') : ($selectedMarket?->city?->name_ar ?? $selectedMarket?->name_ar);

        $categoryScope = $request->input('category_scope', 'preset');

        $finalCategoryIds = $categoryScope === 'custom' && $request->filled('category_ids')
            ? (array) $request->input('category_ids')
            : ($storeType ? $storeType->categories()->pluck('categories.id')->all() : []);

        $data = new CreateStoreData(
            marketId: (int) $request->input('market_id'),
            nameAr: $request->input('name_ar'),
            nameEn: $request->input('name_en'),
            storeTypeId: (int) $request->input('store_type_id'),
            governorateId: $govId,
            cityId: $cityId,
            district: $district,
            description: $request->input('description'),
            contactPhone: $request->input('contact_phone'),
            addressText: $request->input('address_text'),
            plusCode: $request->filled('plus_code') ? trim((string) $request->input('plus_code')) : null,
            latitude: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            longitude: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            logoKey: $logoKey,
            storefrontPhotoKey: $storefrontKey,
            interiorPhotoKey: $interiorKey,
            licenseDocumentKey: null,
            categoryIds: $finalCategoryIds,
            categoryScope: $categoryScope,
        );

        $newStore = $createStoreAction->execute($merchant, $data);

        // If photos provided, put in pending_verification status
        if ($storefrontKey) {
            $newStore->update(['verification_status' => StoreVerificationStatus::PendingVerification]);
        }

        session(['active_store_id' => $newStore->id]);

        return localized_redirect('merchant.stores.index')
            ->with('success', __('تم إنشاء المتجر الإضافي بنجاح! تم تعيينه كمتجرك النشط حالياً.'));
    }

    public function edit(Request $request, Store $store): View
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $store->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized store access.');
        }

        $store->load(['location', 'market.city.governorate', 'storeType', 'governorate.cities', 'city', 'categories', 'hours']);
        $merchantStores = $merchant->stores()->with(['storeType', 'market', 'location'])->get();
        $governorates = Governorate::with('cities')->orderBy('name_ar')->get();
        $markets = Market::with('city.governorate')->where('status', 'active')->orderBy('name_ar')->get();
        $storeTypes = StoreType::with('categories')->where('is_active', true)->orderBy('sort_order')->get();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('merchant.stores.edit', compact(
            'store',
            'merchant',
            'merchantStores',
            'governorates',
            'markets',
            'storeTypes',
            'categories'
        ));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $store->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized store access.');
        }

        $request->validate([
            'name_ar' => ['required', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'store_type_id' => ['nullable', 'integer', 'exists:store_types,id'],
            'market_id' => ['nullable', 'integer', 'exists:markets,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'district' => ['nullable', 'string', 'max:100'],
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'plus_code' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'visibility' => ['nullable', 'string', 'in:public,hidden'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'category_scope' => ['nullable', 'string', 'in:preset,custom'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'storefront_file' => ['nullable', 'image', 'max:10240'],
            'interior_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $targetStoreTypeId = $request->filled('store_type_id') ? (int) $request->input('store_type_id') : $store->store_type_id;
        if ($targetStoreTypeId) {
            $selectedStoreType = StoreType::with('categories')->find($targetStoreTypeId);
            $presetIds = $selectedStoreType ? $selectedStoreType->getPresetCategoryIds() : [];

            if (! empty($presetIds) && $request->filled('category_ids')) {
                $invalid = array_diff((array) $request->input('category_ids'), $presetIds);
                if (! empty($invalid)) {
                    throw ValidationException::withMessages([
                        'category_ids' => [__('One or more selected categories are not permitted for this store type.')],
                    ]);
                }
            }
        }

        $updates = [
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'district' => $request->input('district'),
            'description' => $request->input('description'),
            'contact_phone' => $request->input('contact_phone'),
        ];

        if ($request->filled('store_type_id')) {
            $updates['store_type_id'] = (int) $request->input('store_type_id');
        }
        if ($request->filled('market_id')) {
            $selectedMarket = Market::with('city.governorate')->find($request->input('market_id'));
            $updates['market_id'] = (int) $request->input('market_id');

            if ($request->filled('city_id')) {
                $updates['city_id'] = (int) $request->input('city_id');
            } elseif ($selectedMarket?->city_id) {
                $updates['city_id'] = $selectedMarket->city_id;
            }

            if ($request->filled('governorate_id')) {
                $updates['governorate_id'] = (int) $request->input('governorate_id');
            } elseif ($selectedMarket?->city?->governorate_id) {
                $updates['governorate_id'] = $selectedMarket->city->governorate_id;
            }

            if ($request->filled('district')) {
                $updates['district'] = $request->input('district');
            } elseif ($selectedMarket?->city?->name_ar) {
                $updates['district'] = $selectedMarket->city->name_ar;
            }
        } elseif ($request->filled('governorate_id')) {
            $updates['governorate_id'] = (int) $request->input('governorate_id');
        }

        if ($request->filled('city_id')) {
            $updates['city_id'] = (int) $request->input('city_id');
        }
        if ($request->filled('visibility')) {
            $updates['visibility'] = $request->input('visibility');
        }

        $imageUpload = app(ImageUploadService::class);

        if ($request->hasFile('logo_file')) {
            $updates['logo_key'] = $imageUpload->replace($request->file('logo_file'), $store->logo_key, 'stores', $merchant->public_id)['object_key'];
        }
        if ($request->hasFile('storefront_file')) {
            $updates['storefront_photo_key'] = $imageUpload->replace($request->file('storefront_file'), $store->storefront_photo_key, 'stores', $merchant->public_id)['object_key'];
        }
        if ($request->hasFile('interior_file')) {
            $updates['interior_photo_key'] = $imageUpload->replace($request->file('interior_file'), $store->interior_photo_key, 'stores', $merchant->public_id)['object_key'];
        }
        // If store was rejected and new storefront photo was uploaded, reset to pending verification
        if ($store->verification_status === StoreVerificationStatus::Rejected && $request->hasFile('storefront_file')) {
            $updates['verification_status'] = StoreVerificationStatus::PendingVerification;
        }

        if ($request->filled('category_scope')) {
            $updates['category_scope'] = $request->input('category_scope');
        }

        $store->update($updates);

        if ($request->has('category_ids')) {
            $store->categories()->sync((array) $request->input('category_ids', []));
        }

        $store->location()->updateOrCreate(
            ['store_id' => $store->id],
            [
                'address_text' => $request->input('address_text'),
                'plus_code' => $request->filled('plus_code') ? trim((string) $request->input('plus_code')) : null,
                'latitude' => $request->filled('latitude') ? (float) $request->input('latitude') : null,
                'longitude' => $request->filled('longitude') ? (float) $request->input('longitude') : null,
            ]
        );

        return localized_redirect('merchant.stores.index')
            ->with('success', __('تم تحديث بيانات وموقع المتجر بنجاح!'));
    }

    public function switch(Request $request, Store $store): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $store->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized store access.');
        }

        session(['active_store_id' => $store->id]);

        return redirect()->back()
            ->with('success', __('تم التبديل إلى متجر :name بنجاح', ['name' => $store->name]));
    }

    /**
     * Temporarily deactivate a store and safely cascade pause all its active product offers.
     */
    public function deactivate(Request $request, Store $store): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $store->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized store access.');
        }

        $affectedCount = 0;

        DB::transaction(function () use ($store, &$affectedCount): void {
            // Update all active listings of this store to paused and hidden (O(log N + M) indexed batch)
            $affectedCount = $store->listings()
                ->where('status', ListingStatus::Active)
                ->update([
                    'status' => ListingStatus::Paused,
                    'visibility' => ListingVisibility::Hidden,
                    'updated_at' => now(),
                ]);

            $store->update([
                'status' => StoreStatus::Inactive,
                'visibility' => StoreVisibility::Hidden,
            ]);
        });

        $message = app()->getLocale() === 'ar'
            ? "تم إيقاف المتجر مؤقتاً بنجاح. تم حفظ كافة بيانات المنتجات والمخزون بأمان، وتم إيقاف {$affectedCount} عرض منتج عن الظهور للعملاء."
            : "Store temporarily deactivated. All product details and stock are safely preserved, and {$affectedCount} product offers have been paused from customer listings.";

        return redirect()->back()->with('success', $message);
    }

    /**
     * Reactivate a store without blindly reactivating products, routing merchant to inventory review.
     */
    public function activate(Request $request, Store $store): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $store->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized store access.');
        }

        if ($merchant->status !== MerchantStatus::Active
            || $store->status === StoreStatus::Suspended
            || $store->verification_status !== StoreVerificationStatus::Verified) {
            $errorMessage = app()->getLocale() === 'ar'
                ? 'لا يمكن تنشيط المتجر قبل توثيقه أو أثناء إيقافه الإداري.'
                : 'Cannot activate a store that is unverified or administratively suspended.';

            return redirect()->back()->with('error', $errorMessage);
        }

        $store->update([
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
        ]);

        session(['active_store_id' => $store->id]);

        $message = app()->getLocale() === 'ar'
            ? 'تم إعادة تنشيط المتجر بنجاح! حرصاً على حماية العملاء وتحديث الأسعار والمخزون، تظل عروض منتجاتك متوقفة مؤقتاً حتى تقوم بمراجعتها وتفعيل ما هو جاهز للبيع.'
            : 'Store reactivated successfully! To ensure accurate stock and pricing, your product offers remain paused until you review and selectively activate them.';

        return localized_redirect('merchant.products.index', [
            'status' => 'paused',
            'reactivated' => 1,
            'store_id' => $store->id,
        ])->with('success', $message);
    }

    /**
     * Preview an uploaded private store photo or document for authorized merchant or admin.
     */
    public function photo(Request $request, Store $store, string $type): Response
    {
        $merchant = $this->getMerchant($request);
        $user = $request->user();

        $isOwner = $merchant && $store->merchant_id === $merchant->id;
        $isAdmin = $user && $user->hasRole(['admin', 'super_admin']);

        if (! $isOwner && ! $isAdmin) {
            abort(403, 'Unauthorized store asset access.');
        }

        $key = match ($type) {
            'storefront' => $store->storefront_photo_key,
            'interior' => $store->interior_photo_key,
            'logo' => $store->logo_key,
            'commercial_register', 'license' => $store->license_document_key,
            default => null,
        };

        if (! $key || ! Storage::disk('local')->exists($key)) {
            abort(404, 'Store asset not found on disk.');
        }

        return Storage::disk('local')->response($key);
    }
}
