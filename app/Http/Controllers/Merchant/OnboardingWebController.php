<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Actions\SubmitVerification;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Http\Resources\OnboardingProgressResource;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $store = $merchant->stores()->first();

        return view('merchant.onboarding.store', [
            'merchant' => $merchant,
            'store' => $store,
            'markets' => $markets,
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
            'name_ar' => ['required', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_phone' => ['nullable', 'string', 'max:20'],
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'category_ids' => ['nullable', 'array'],
        ]);

        $action->execute($merchant, CreateStoreData::fromRequest($request));

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding.listing')
            ->with('success', __('تم تسجيل المتجر بنجاح! الخطوة التالية: إضافة أول منتج معروض.'));
    }

    /**
     * Stage 4: First Listing & Catalog Selection Form.
     */
    public function listingForm(Request $request): View|RedirectResponse
    {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
        }

        $store = $merchant->stores()->first();
        if (! $store) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.store');
        }

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $brands = Brand::orderBy('name')->get();
        $sampleProducts = Product::with(['variants', 'brand', 'primaryCategory'])
            ->where('catalog_status', 'active')
            ->latest()
            ->take(12)
            ->get();

        return view('merchant.onboarding.listing', [
            'merchant' => $merchant,
            'store' => $store,
            'categories' => $categories,
            'brands' => $brands,
            'sampleProducts' => $sampleProducts,
            'conditions' => ProductCondition::cases(),
            'user' => $request->user(),
        ]);
    }

    /**
     * Save First Listing.
     */
    public function saveListing(
        Request $request,
        CreateListing $createListingAction,
        ProposeProduct $proposeAction
    ): RedirectResponse {
        $merchant = $this->getActiveMerchant($request);

        if (! $merchant) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.business');
        }

        $store = $merchant->stores()->first();
        if (! $store) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'merchant.onboarding.store');
        }

        $request->validate([
            'is_new_proposal' => ['nullable', 'boolean'],
            'product_variant_id' => ['required_without:is_new_proposal', 'nullable', 'integer', 'exists:product_variants,id'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'in:new,used,refurbished'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'warranty_type' => ['nullable', 'string', 'in:none,seller,manufacturer,platform'],
            'warranty_months' => ['nullable', 'integer', 'min:1', 'max:120'],

            // For new product proposal if not in catalog:
            'proposed_name_ar' => ['required_if:is_new_proposal,1', 'nullable', 'string', 'max:255'],
            'proposed_category_id' => ['required_if:is_new_proposal,1', 'nullable', 'integer', 'exists:categories,id'],
            'proposed_brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'proposed_model' => ['nullable', 'string', 'max:100'],
        ]);

        $variantId = $request->input('product_variant_id');

        if ($request->boolean('is_new_proposal')) {
            $proposedProduct = $proposeAction->execute($merchant, $request->user(), [
                'name_ar' => $request->input('proposed_name_ar'),
                'primary_category_id' => (int) $request->input('proposed_category_id'),
                'brand_id' => $request->input('proposed_brand_id') ? (int) $request->input('proposed_brand_id') : null,
                'model' => $request->input('proposed_model'),
            ]);
            $variantId = $proposedProduct->variants->first()?->id;
        }

        $listingData = new CreateListingData(
            productVariantId: (int) $variantId,
            price: (float) $request->input('price'),
            compareAtPrice: $request->filled('compare_at_price') ? (float) $request->input('compare_at_price') : null,
            condition: ProductCondition::tryFrom($request->input('condition')) ?? ProductCondition::New,
            stockQuantity: (int) $request->input('stock_quantity', 0),
            sellerSku: $request->input('seller_sku'),
            warrantyType: $request->input('warranty_type', 'none'),
            warrantyMonths: $request->filled('warranty_months') ? (int) $request->input('warranty_months') : null,
            submitForReview: true,
        );

        $createListingAction->execute($store, $request->user(), $listingData);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.onboarding.verification')
            ->with('success', __('تم إرسال المنتج للمراجعة! الخطوة التالية: تقديم مستندات توثيق المتجر.'));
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
