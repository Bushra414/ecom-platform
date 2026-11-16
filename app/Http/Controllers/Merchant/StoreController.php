<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Catalog\Models\Category;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StoreController extends Controller
{
    use HasActiveStore;

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $stores = Store::query()
            ->when($merchant, fn ($q) => $q->where('merchant_id', $merchant->id))
            ->with(['market', 'location', 'storeType', 'governorate', 'city'])
            ->withCount(['listings', 'suborders'])
            ->get();

        $canAddStore = $merchant ? $merchant->canCreateAdditionalStore() : false;
        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();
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

        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();
        $markets = Market::where('status', 'active')->orderBy('name_ar')->get();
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
            'whatsapp_phone' => ['nullable', 'string', 'max:20'],
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'plus_code' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'storefront_file' => ['nullable', 'image', 'max:10240'],
            'interior_file' => ['nullable', 'image', 'max:10240'],
            'commercial_register_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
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

        $crKey = null;
        if ($request->hasFile('commercial_register_file')) {
            $crKey = $request->file('commercial_register_file')->storeAs("stores/{$merchant->public_id}", 'cr_'.Str::random(8).'.'.$request->file('commercial_register_file')->getClientOriginalExtension(), 'local');
        }

        $data = new CreateStoreData(
            marketId: (int) $request->input('market_id'),
            nameAr: $request->input('name_ar'),
            nameEn: $request->input('name_en'),
            storeTypeId: (int) $request->input('store_type_id'),
            governorateId: $request->filled('governorate_id') ? (int) $request->input('governorate_id') : null,
            cityId: $request->filled('city_id') ? (int) $request->input('city_id') : null,
            district: $request->input('district'),
            description: $request->input('description'),
            contactPhone: $request->input('contact_phone'),
            whatsappPhone: $request->input('whatsapp_phone'),
            addressText: $request->input('address_text'),
            plusCode: $request->filled('plus_code') ? trim((string) $request->input('plus_code')) : null,
            latitude: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            longitude: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            logoKey: $logoKey,
            storefrontPhotoKey: $storefrontKey,
            interiorPhotoKey: $interiorKey,
            licenseDocumentKey: $crKey,
            categoryIds: (array) $request->input('category_ids', []),
        );

        $newStore = $createStoreAction->execute($merchant, $data);

        // If photos or CR provided, put in pending_verification status
        if ($storefrontKey || $crKey) {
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

        $store->load(['location', 'market', 'storeType', 'governorate.cities', 'city']);
        $governorates = Governorate::with('cities')->orderBy('name_ar')->get();
        $markets = Market::where('status', 'active')->orderBy('name_ar')->get();

        return view('merchant.stores.edit', compact('store', 'merchant', 'governorates', 'markets'));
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
            'market_id' => ['nullable', 'integer', 'exists:markets,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'district' => ['nullable', 'string', 'max:100'],
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'plus_code' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_phone' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'storefront_file' => ['nullable', 'image', 'max:10240'],
            'interior_file' => ['nullable', 'image', 'max:10240'],
        ]);

        $updates = [
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'district' => $request->input('district'),
            'description' => $request->input('description'),
            'contact_phone' => $request->input('contact_phone'),
            'whatsapp_phone' => $request->input('whatsapp_phone'),
        ];

        if ($request->filled('market_id')) {
            $updates['market_id'] = (int) $request->input('market_id');
        }
        if ($request->filled('governorate_id')) {
            $updates['governorate_id'] = (int) $request->input('governorate_id');
        }
        if ($request->filled('city_id')) {
            $updates['city_id'] = (int) $request->input('city_id');
        }

        if ($request->hasFile('logo_file')) {
            $updates['logo_key'] = $request->file('logo_file')->storeAs("stores/{$merchant->public_id}", 'logo_'.Str::random(8).'.'.$request->file('logo_file')->getClientOriginalExtension(), 'local');
        }
        if ($request->hasFile('storefront_file')) {
            $updates['storefront_photo_key'] = $request->file('storefront_file')->storeAs("stores/{$merchant->public_id}", 'front_'.Str::random(8).'.'.$request->file('storefront_file')->getClientOriginalExtension(), 'local');
        }
        if ($request->hasFile('interior_file')) {
            $updates['interior_photo_key'] = $request->file('interior_file')->storeAs("stores/{$merchant->public_id}", 'interior_'.Str::random(8).'.'.$request->file('interior_file')->getClientOriginalExtension(), 'local');
        }

        $store->update($updates);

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
}
