<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Catalog\Actions\DetectBrandFromTitle;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\BarcodeLookupService;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Catalog\Services\CategorySpecificationService;
use App\Modules\Catalog\Services\ColorEngineService;
use App\Modules\Catalog\Services\GtinValidator;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Actions\DuplicateListing;
use App\Modules\Listings\Actions\UpdateMerchantListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Services\Images\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    use HasActiveStore;

    public function __construct(
        private readonly CategoryHierarchyService $hierarchyService,
        private readonly CategorySpecificationService $specificationService,
        private readonly ColorEngineService $colorEngineService,
        private readonly DetectBrandFromTitle $detectBrandFromTitle,
        private readonly DuplicateListing $duplicateListing,
        private readonly UpdateMerchantListing $updateMerchantListing,
    ) {}

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $status = $request->query('status', 'all');
        $search = $request->query('search');

        $query = Listing::query()
            ->where('merchant_id', $merchant?->id ?? 0)
            ->when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))
            ->where('status', '!=', ListingStatus::Rejected)
            ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store', 'media']);

        if ($status !== 'all' && $status !== 'rejected') {
            $query->where('status', $status);
        } elseif ($status === 'rejected') {
            $query->whereRaw('1 = 0');
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('seller_sku', 'like', "%{$search}%")
                    ->orWhereHas('variant.product', function ($pq) use ($search): void {
                        $pq->where('name_ar', 'like', "%{$search}%")
                            ->orWhere('name_en', 'like', "%{$search}%")
                            ->orWhere('model', 'like', "%{$search}%");
                    });
            });
        }

        $listings = $query->latest()->paginate(15)->withQueryString();

        $rawCounts = Listing::query()
            ->where('merchant_id', $merchant?->id ?? 0)
            ->when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))
            ->where('status', '!=', ListingStatus::Rejected)
            ->select('status', DB::raw('count(*) as aggregate_count'))
            ->groupBy('status')
            ->pluck('aggregate_count', 'status')
            ->toArray();

        $counts = [
            'all' => array_sum($rawCounts),
            'active' => $rawCounts[ListingStatus::Active->value] ?? 0,
            'paused' => $rawCounts[ListingStatus::Paused->value] ?? 0,
            'pending' => $rawCounts[ListingStatus::PendingReview->value] ?? 0,
            'draft' => $rawCounts[ListingStatus::Draft->value] ?? 0,
        ];

        $isReactivated = $request->boolean('reactivated');

        return view('merchant.products.index', compact('listings', 'merchant', 'activeStore', 'status', 'search', 'counts', 'isReactivated'));
    }

    public function create(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $search = $request->query('q');

        $allowedCatIds = $activeStore ? $activeStore->getAllowedCategoryIds() : [];

        // Build hierarchical allowed category tree and selector list
        $categoriesTree = $this->hierarchyService->getAllowedCategoryTree($allowedCatIds);
        $selectorCategories = $this->hierarchyService->flattenTreeForSelector($categoriesTree);

        // Fallback root categories for backward compatibility
        $categoriesQuery = Category::where('is_active', true)->whereNull('parent_id');
        if (! empty($allowedCatIds)) {
            $categoriesQuery->where(function ($q) use ($allowedCatIds): void {
                $q->whereIn('id', $allowedCatIds)
                    ->orWhereHas('children', fn ($cq) => $cq->whereIn('id', $allowedCatIds));
            });
        }
        $categories = $categoriesQuery->orderBy('sort_order')->get();

        $brands = Brand::orderBy('name')->get();
        $conditions = ProductCondition::cases();
        $stores = $merchant ? $merchant->stores : collect();

        // Only query catalog products when user explicitly searched (restricted to active store's allowed categories)
        $catalogProductsQuery = Product::query()
            ->where('catalog_status', CatalogStatus::Active);

        if (! empty($allowedCatIds)) {
            $catalogProductsQuery->whereIn('primary_category_id', $allowedCatIds);
        }

        $catalogProducts = ! empty($search)
            ? $catalogProductsQuery
                ->where(function ($query) use ($search): void {
                    $query->where('name_ar', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('variants', function ($vq) use ($search): void {
                            $vq->where('gtin', 'like', "%{$search}%")
                                ->orWhere('canonical_sku', 'like', "%{$search}%");
                        });
                })
                ->with(['brand', 'primaryCategory', 'variants'])
                ->take(12)
                ->get()
            : collect();

        $canProposeNew = ($activeStore && $activeStore->isVerified()) || ($merchant && $merchant->verification_status?->isApproved());

        $duplicateContext = $merchant
            ? $this->duplicateListing->buildFormContext($merchant, $request->query('duplicate'))
            : $this->duplicateListing->buildFormContext($merchant ?? new Merchant, null);

        $duplicateListing = $duplicateContext['duplicateListing'];
        $duplicateProduct = $duplicateContext['duplicateProduct'];
        $duplicateVariant = $duplicateContext['duplicateVariant'];
        $duplicateRootCategoryId = $duplicateContext['duplicateRootCategoryId'];
        $duplicateSubcategoryId = $duplicateContext['duplicateSubcategoryId'];
        $initialSubcategories = $duplicateContext['initialSubcategories'];
        $initialCategoryAttrs = $duplicateContext['initialCategoryAttrs'];
        $savedAttributes = $duplicateContext['savedAttributes'];
        $duplicateColors = $duplicateContext['duplicateColors'];

        // Resolve store's default category (e.g. smartphones / mobile phones)
        $defaultCategory = $this->hierarchyService->resolveDefaultCategoryForStore($activeStore);
        $defaultCategoryId = $defaultCategory?->id;

        // Auto-select category if no duplicate product/category was loaded
        if (empty($duplicateSubcategoryId) && empty($duplicateRootCategoryId)) {
            $duplicateSubcategoryId = $defaultCategoryId;
            $duplicateRootCategoryId = $defaultCategory?->parent_id ?? $defaultCategoryId;

            if ($defaultCategory && $initialCategoryAttrs->isEmpty()) {
                $initialCategoryAttrs = $this->duplicateListing->formatCategoryAttributes($defaultCategory);
            }
        }

        // Auto-select single root category if only 1 exists and no duplicate was loaded
        if ($categories->count() === 1 && empty($duplicateRootCategoryId) && empty(old('root_category_id'))) {
            $singleRoot = $categories->first();
            $duplicateRootCategoryId = $singleRoot->id;
            $childrenQuery = $singleRoot->children()->where('is_active', true);
            if (! empty($allowedCatIds)) {
                $childrenQuery->whereIn('id', $allowedCatIds);
            }
            $initialSubcategories = $childrenQuery->orderBy('sort_order')->get();
        }

        return view('merchant.products.create', compact(
            'merchant',
            'activeStore',
            'stores',
            'canProposeNew',
            'search',
            'catalogProducts',
            'brands',
            'categories',
            'conditions',
            'duplicateListing',
            'duplicateProduct',
            'duplicateVariant',
            'duplicateRootCategoryId',
            'duplicateSubcategoryId',
            'defaultCategory',
            'defaultCategoryId',
            'initialSubcategories',
            'initialCategoryAttrs',
            'savedAttributes',
            'duplicateColors',
            'categoriesTree',
            'selectorCategories'
        ));
    }

    /**
     * Duplicate an existing listing into the create form.
     */
    public function duplicate(Request $request, Listing $listing): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant) {
            abort(404, 'Product listing not found.');
        }

        $this->duplicateListing->authorizeForMerchant($merchant, $listing);

        return localized_redirect('merchant.products.create', ['duplicate' => $listing->public_id]);
    }

    /**
     * Method A: Create a New Product (Provisional in shared catalog + Store Listing)
     */
    public function storeNewProduct(
        Request $request,
        ProposeProduct $proposeProductAction,
        CreateListing $createListingAction
    ): RedirectResponse {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        if (! $activeStore) {
            return localized_redirect('merchant.stores.index')
                ->with('error', __('يرجى تحديد أو إنشاء متجر أولاً.'));
        }

        $isStoreApproved = ($activeStore && $activeStore->isVerified()) || ($merchant && $merchant->verification_status?->isApproved());
        if (! $isStoreApproved) {
            return redirect()->back()
                ->with('error', __('لا يمكنك تقديم منتجات جديدة غير موجودة بالكتالوج قبل توثيق واعتماد متجرك أولاً من قِبل الإدارة. يمكنك فقط بيع المنتجات المتوفرة بالفعل بالكتالوج العام.'));
        }

        $request->validate([
            'name_ar' => ['required', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'primary_category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable'],
            'brand_name' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'in:new,used,refurbished,open_box'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'gtin' => ['nullable', 'string', 'max:20'],
            'warranty_type' => ['nullable', 'string', 'in:none,seller,manufacturer,platform'],
            'warranty_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'colors' => ['nullable'],
            'attributes' => ['nullable', 'array'],
            'images.*' => ['nullable', 'image', 'max:5120'],
        ]);

        // Server-side GTIN format, check-digit & conflict check
        $normalizedGtin = null;
        if ($request->filled('gtin')) {
            $gtinValidator = app(GtinValidator::class);
            $gtinCheck = $gtinValidator->validate((string) $request->input('gtin'));
            if (! $gtinCheck['valid']) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['gtin' => $gtinCheck['error']]);
            }
            $normalizedGtin = $gtinCheck['normalized'];
            $existingVariant = ProductVariant::query()->where('gtin', $normalizedGtin)->first();
            if ($existingVariant) {
                app(BarcodeLookupService::class)->recordConflict(
                    merchant: $merchant,
                    rawGtin: $normalizedGtin,
                    existingVariant: $existingVariant,
                    store: $activeStore,
                    actor: $request->user(),
                    attemptedProductName: (string) ($request->input('name_en') ?: $request->input('name_ar')),
                    source: 'manual',
                );

                return redirect()->back()
                    ->withInput()
                    ->withErrors(['gtin' => __('هذا الباركود الدولي (GTIN) مسجل بالفعل لمنتج موجود في الكتالوج. تم تسجيل تعارض للمراجعة — يمكنك البحث عن المنتج وربطه بمتجرك مباشرة.')]);
            }
        }

        // Parse and validate colors array with independent stock
        [$colors, $totalColorStock] = $this->parseColorPayload($request->input('colors'));

        if (empty($colors) && ! $request->filled('stock_quantity')) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['stock_quantity' => __('يرجى تحديد الكمية المتوفرة بالمخزون.')]);
        }

        $stockQuantity = ! empty($colors) ? $totalColorStock : (int) $request->input('stock_quantity', 0);

        $primaryCategoryId = $request->input('primary_category_id');
        if (empty($primaryCategoryId)) {
            $defaultCat = $this->hierarchyService->resolveDefaultCategoryForStore($activeStore);
            $primaryCategoryId = $defaultCat?->id;
        }

        if (! $activeStore->isCategoryAllowed($primaryCategoryId)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['primary_category_id' => __('نوع متجرك لا يسمح بإضافة منتجات ضمن هذا القسم أو التصنيف.')]);
        }

        $targetCategory = Category::find($primaryCategoryId);
        if ($targetCategory && ! $targetCategory->is_assignable) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['primary_category_id' => __('هذا القسم رئيسي/تجميعي ولا يمكن إضافة منتجات داخله مباشرة. يرجى اختيار تصنيف فرعي محدد.')]);
        }

        $resolvedBrandId = $this->detectBrandFromTitle->resolveOrCreate(
            $request->input('brand_id'),
            $request->input('brand_name')
        );
        if (empty($resolvedBrandId)) {
            $combinedTitle = ($request->input('name_en') ?: '').' '.($request->input('name_ar') ?: '');
            $resolvedBrandId = $this->detectBrandFromTitle->execute($combinedTitle);
        }

        $proposalPayload = [
            'primary_category_id' => (int) $primaryCategoryId,
            'brand_id' => $resolvedBrandId,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'model' => $request->input('model'),
            'colors' => $colors,
            'description_ar' => $request->input('description_ar'),
            'description_en' => $request->input('description_en'),
            'sku' => $request->input('seller_sku'),
            'gtin' => $normalizedGtin,
        ];
        if ($request->has('attributes')) {
            if ($targetCategory) {
                $this->specificationService
                    ->validateAttributesForCategory($targetCategory, (array) $request->input('attributes', []), true);
            }
            $proposalPayload['attributes'] = (array) $request->input('attributes', []);
        }

        $proposedProduct = $proposeProductAction->execute($merchant, $request->user(), $proposalPayload);

        $variant = $proposedProduct->variants->first();

        // Handle uploaded images via centralized ImageUploadService
        $mediaKeys = [];
        if ($request->hasFile('images')) {
            $imageUpload = app(ImageUploadService::class);
            foreach ($request->file('images') as $imageFile) {
                $mediaKeys[] = $imageUpload->upload($imageFile, 'products', $proposedProduct->public_id);
            }
        }

        $colorStocks = [];
        if (! empty($colors)) {
            foreach ($proposedProduct->variants as $idx => $v) {
                $matchingColor = collect($colors)->first(fn ($c) => strtoupper($c['hex'] ?? '') === strtoupper($v->color_hex ?? ''));
                $vStock = $matchingColor ? (int) $matchingColor['stock'] : 0;
                $colorStocks[] = [
                    'variant_id' => $v->id,
                    'stock' => $vStock,
                    'seller_sku' => $request->input('seller_sku')
                        ? ($idx === 0 ? $request->input('seller_sku') : ($request->input('seller_sku').'-'.$v->id))
                        : null,
                ];
            }
        }

        $listingData = new CreateListingData(
            productVariantId: $variant->id,
            price: (float) $request->input('price'),
            compareAtPrice: $request->filled('compare_at_price') ? (float) $request->input('compare_at_price') : null,
            costPrice: $request->filled('cost_price') ? (float) $request->input('cost_price') : null,
            condition: ProductCondition::tryFrom($request->input('condition')) ?? ProductCondition::New,
            stockQuantity: $stockQuantity,
            sellerSku: $request->input('seller_sku'),
            warrantyType: $request->input('warranty_type', 'none'),
            warrantyMonths: $request->filled('warranty_months') ? (int) $request->input('warranty_months') : null,
            mediaKeys: $mediaKeys,
            submitForReview: true,
            colorStocks: $colorStocks,
        );

        $createListingAction->execute($activeStore, $request->user(), $listingData);

        return localized_redirect('merchant.products.index')
            ->with('success', __('تم إنشاء المنتج بنجاح وإرساله للمراجعة والاعتماد في الكتالوج!'));
    }

    /**
     * Method B: Claim an Existing Product from Shared Catalog
     */
    public function claim(Request $request, CreateListing $createListingAction): JsonResponse|RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        if (! $activeStore) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('يرجى تحديد أو إنشاء متجر أولاً.')], 403);
            }

            return localized_redirect('merchant.stores.index')
                ->with('error', __('يرجى تحديد أو إنشاء متجر أولاً.'));
        }

        $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'price' => ['nullable', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'condition' => ['nullable', 'string', 'in:new,used,refurbished,open_box'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'warranty_type' => ['nullable', 'string', 'in:none,seller,manufacturer,platform'],
            'warranty_months' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        $variantId = (int) $request->input('product_variant_id');
        $variant = ProductVariant::with('product')->find($variantId);

        if (! $variant) {
            $msg = __('المنتج المطلوب غير موجود.');
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }

            return redirect()->back()->with('error', $msg);
        }

        if (! $activeStore->isCategoryAllowed($variant->product?->primary_category_id)) {
            $msg = __('نوع متجرك لا يسمح بإدراج هذا المنتج أو عرض أسعار له.');
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->with('error', $msg);
        }

        // Check if listing for this variant already exists in active store
        $exists = Listing::where('store_id', $activeStore->id)
            ->where('product_variant_id', $variantId)
            ->exists();

        if ($exists) {
            $msg = __('هذا المنتج معروض بالفعل في متجرك الحالي. يمكنك تعديل سعره أو كميته من قائمة المنتجات.');
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->with('error', $msg);
        }

        $price = $request->filled('price') ? (float) $request->input('price') : 100.00;
        $stock = $request->filled('stock_quantity') ? (int) $request->input('stock_quantity') : 1;
        $condition = ProductCondition::tryFrom((string) $request->input('condition')) ?? ProductCondition::New;

        $listingData = new CreateListingData(
            productVariantId: $variantId,
            price: $price,
            compareAtPrice: $request->filled('compare_at_price') ? (float) $request->input('compare_at_price') : null,
            costPrice: $request->filled('cost_price') ? (float) $request->input('cost_price') : null,
            condition: $condition,
            stockQuantity: $stock,
            sellerSku: $request->input('seller_sku'),
            warrantyType: $request->input('warranty_type', 'none'),
            warrantyMonths: $request->filled('warranty_months') ? (int) $request->input('warranty_months') : null,
            submitForReview: true,
        );

        $listing = $createListingAction->execute($activeStore, $request->user(), $listingData);
        $successMsg = __('تمت إضافة عرضك الخاص بالمنتج بنجاح إلى متجر :store!', ['store' => $activeStore->name]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'listing_id' => $listing->id,
                'edit_url' => localized_route('merchant.products.edit', $listing),
            ]);
        }

        return localized_redirect('merchant.products.index')
            ->with('success', $successMsg);
    }

    /**
     * AJAX Barcode Lookup in Shared Platform Catalog
     */
    public function barcodeLookup(Request $request, BarcodeLookupService $barcodeLookup): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
            'report_conflict' => ['nullable', 'boolean'],
            'attempted_product_name' => ['nullable', 'string', 'max:255'],
        ]);

        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $result = $barcodeLookup->lookup((string) $validated['barcode'], $activeStore);

        if (! empty($validated['report_conflict']) && $result['scenario'] === 'found' && $merchant) {
            $conflict = $barcodeLookup->recordConflict(
                merchant: $merchant,
                rawGtin: (string) $validated['barcode'],
                existingVariant: null,
                store: $activeStore,
                actor: $request->user(),
                attemptedProductName: $validated['attempted_product_name'] ?? null,
                source: 'manual',
            );
            $result['scenario'] = 'conflict';
            $result['conflict_id'] = $conflict->public_id;
            $result['message'] = __('تم تسجيل تعارض الباركود للمراجعة من قِبل الإدارة.');
        }

        return response()->json($result);
    }

    /**
     * AJAX Search on Shared Platform Catalog
     */
    public function searchCatalog(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['products' => []]);
        }

        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $allowedCatIds = $activeStore ? $activeStore->getAllowedCategoryIds() : [];

        $productsQuery = Product::query()
            ->where('catalog_status', CatalogStatus::Active);

        if (! empty($allowedCatIds)) {
            $productsQuery->whereIn('primary_category_id', $allowedCatIds);
        }

        $products = $productsQuery
            ->where(function ($query) use ($q): void {
                $query->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('variants', function ($vq) use ($q): void {
                        $vq->where('gtin', 'like', "%{$q}%")
                            ->orWhere('canonical_sku', 'like', "%{$q}%");
                    });
            })
            ->with(['brand', 'primaryCategory', 'variants.listings', 'attributeValues.attribute'])
            ->take(12)
            ->get();

        $hierarchyService = app(CategoryHierarchyService::class);

        return response()->json([
            'products' => $products->map(function (Product $p) use ($activeStore, $hierarchyService) {
                $firstVariant = $p->variants->first();
                $isClaimed = $activeStore && $firstVariant
                    ? $firstVariant->listings()->where('store_id', $activeStore->id)->exists()
                    : false;

                $breadcrumbs = $p->primaryCategory ? $hierarchyService->getBreadcrumbs($p->primaryCategory) : [];
                $breadcrumbText = ! empty($breadcrumbs) ? implode(' > ', array_column($breadcrumbs, 'name')) : ($p->primaryCategory?->name ?? '');

                return [
                    'id' => $p->id,
                    'public_id' => $p->public_id,
                    'name_ar' => $p->name_ar,
                    'name_en' => $p->name_en,
                    'name' => $p->name ?? ($p->name_ar ?: $p->name_en),
                    'model' => $p->model,
                    'brand' => $p->brand?->name,
                    'brand_id' => $p->brand_id,
                    'category' => $p->primaryCategory?->name,
                    'primary_category_id' => $p->primary_category_id,
                    'breadcrumbs' => $breadcrumbs,
                    'breadcrumb_text' => $breadcrumbText,
                    'colors' => $p->colors ?? [],
                    'is_claimed' => $isClaimed,
                    'first_variant_id' => $firstVariant?->id,
                    'gtin' => $firstVariant?->gtin,
                    'variants' => $p->variants->map(fn ($v) => [
                        'id' => $v->id,
                        'gtin' => $v->gtin,
                        'signature' => $v->option_signature,
                        'sku' => $v->canonical_sku,
                        'color_name' => $v->color_name_ar ?: $v->color_name_en,
                        'color_hex' => $v->color_hex,
                    ]),
                    'attributes' => $p->attributeValues->map(fn ($av) => [
                        'id' => $av->category_attribute_id,
                        'name' => $av->attribute?->name,
                        'value' => $av->display_value,
                    ]),
                ];
            }),
        ]);
    }

    /**
     * AJAX Get Subcategories for Category
     */
    public function subcategories(Request $request, Category $category): JsonResponse
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $allowedCatIds = $activeStore ? $activeStore->getAllowedCategoryIds() : [];

        $hierarchyService = app(CategoryHierarchyService::class);
        $descendantIds = $hierarchyService->getDescendantCategoryIds($category->id, false);

        $childrenQuery = Category::whereIn('id', $descendantIds)->where('is_active', true);
        if (! empty($allowedCatIds)) {
            $childrenQuery->whereIn('id', $allowedCatIds);
        }
        $children = $childrenQuery->orderBy('sort_order')->get();

        return response()->json([
            'subcategories' => $children->map(fn ($sub) => [
                'id' => $sub->id,
                'name' => $sub->name,
                'name_ar' => $sub->name_ar,
                'name_en' => $sub->name_en,
                'slug' => $sub->slug,
                'is_assignable' => (bool) $sub->is_assignable,
                'has_children' => $sub->children()->where('is_active', true)->exists(),
            ]),
        ]);
    }

    /**
     * AJAX Get Dynamic Attributes for Category (including parent inherited)
     */
    public function categoryAttributes(Category $category): JsonResponse
    {
        $attributes = app(CategorySpecificationService::class)
            ->getGroupedEffectiveAttributes($category)
            ->flatten(1);

        return response()->json([
            'attributes' => $attributes->map(fn ($attr) => [
                'id' => $attr->id,
                'code' => $attr->code,
                'name_ar' => $attr->name_ar,
                'name_en' => $attr->name_en,
                'name' => $attr->name,
                'spec_group' => $attr->spec_group,
                'spec_group_en' => $attr->spec_group_en,
                'spec_group_ar' => $attr->spec_group_ar,
                'spec_group_order' => (int) ($attr->spec_group_order ?? 0),
                'type' => $attr->type->value,
                'unit' => $attr->unit,
                'is_required' => $attr->is_required,
                'requirement_level' => $attr->effective_requirement_level,
                'is_merchant_editable' => (bool) $attr->is_merchant_editable,
                'help_text' => $attr->help_text,
                'validation_rules' => $attr->validation_rules,
                'default_value' => $attr->default_value,
                'options' => $attr->options_json,
                'is_inherited' => $attr->category_id !== $category->id,
                'category_id' => $attr->category_id,
            ])->values(),
        ]);
    }

    public function edit(Request $request, Listing $listing): View
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $listing->merchant_id !== $merchant->id || $listing->status === ListingStatus::Rejected) {
            abort(404, 'Product listing not found.');
        }

        $listing->load([
            'variant.product.brand',
            'variant.product.primaryCategory',
            'variant.product.attributeValues.attribute',
            'store',
            'media',
            'warranty',
        ]);

        $product = $listing->variant?->product;
        $variant = $listing->variant;
        $stores = $merchant ? $merchant->stores : collect();
        $conditions = ProductCondition::cases();
        $brands = Brand::orderBy('name')->get();

        // Retrieve allowed categories for the active store
        $activeStore = $this->getActiveStore($request, $merchant);
        $allowedCatIds = $activeStore ? $activeStore->getAllowedCategoryIds() : [];

        $categoriesQuery = Category::where('is_active', true)->whereNull('parent_id');
        if (! empty($allowedCatIds)) {
            $categoriesQuery->where(function ($q) use ($allowedCatIds): void {
                $q->whereIn('id', $allowedCatIds)
                    ->orWhereHas('children', fn ($cq) => $cq->whereIn('id', $allowedCatIds));
            });
        }
        $categories = $categoriesQuery->orderBy('sort_order')->get();

        $categoriesTree = $this->hierarchyService->getAllowedCategoryTree($allowedCatIds);
        $selectorCategories = $this->hierarchyService->flattenTreeForSelector($categoriesTree);

        $primaryCategory = $product?->primaryCategory;
        $categoryAttributes = $primaryCategory ? $primaryCategory->effectiveAttributes() : collect();

        // Subcategories for current primary category
        $subcategories = collect();
        if ($primaryCategory && $primaryCategory->parent_id) {
            $subcategories = Category::where('parent_id', $primaryCategory->parent_id)->where('is_active', true)->orderBy('sort_order')->get();
        } elseif ($primaryCategory) {
            $subcategories = $primaryCategory->children()->where('is_active', true)->orderBy('sort_order')->get();
        }

        $isShared = $product ? $product->isSharedAcrossStores($listing->store_id) : false;
        $presetColors = $this->colorEngineService->getPresets();

        // Saved dynamic attribute values mapped by attribute id
        $savedAttributes = $product ? $this->duplicateListing->mapSavedAttributes($product) : [];

        // Product Colors: load with independent stock quantities for current store
        $colors = $product?->colors ?? [];
        if (empty($colors) && ($variant?->color_hex || $variant?->color_name_ar || $variant?->color_name_en)) {
            $colors = [[
                'name' => $variant->color_name_ar ?: ($variant->color_name_en ?: 'Standard Color'),
                'hex' => $variant->color_hex ?: '#1E293B',
                'stock' => (int) $listing->stock_quantity,
            ]];
        }

        $storeListings = Listing::where('store_id', $listing->store_id)
            ->whereIn('product_variant_id', $product ? $product->variants->pluck('id') : [])
            ->get()
            ->keyBy('product_variant_id');

        $variantByHex = $product ? $product->variants->keyBy(fn ($v) => strtoupper($v->color_hex ?? '')) : collect();

        $colorsWithStock = [];
        if (! empty($colors) && is_array($colors)) {
            foreach ($colors as $c) {
                $hex = strtoupper($c['hex'] ?? '');
                $v = $variantByHex->get($hex);
                $l = $v ? $storeListings->get($v->id) : null;
                $stock = $l ? $l->stock_quantity : ($c['stock'] ?? $listing->stock_quantity);
                $colorsWithStock[] = [
                    'name' => $c['name'] ?? 'Color',
                    'name_ar' => $c['name_ar'] ?? ($c['name'] ?? null),
                    'name_en' => $c['name_en'] ?? ($c['name'] ?? null),
                    'hex' => $c['hex'] ?? '#1E293B',
                    'stock' => (int) $stock,
                ];
            }
        } elseif ($product && $product->variants->whereNotNull('color_hex')->isNotEmpty()) {
            foreach ($product->variants->whereNotNull('color_hex') as $v) {
                $l = $storeListings->get($v->id);
                $stock = $l ? $l->stock_quantity : 0;
                $colorsWithStock[] = [
                    'name' => $v->color_name ?? 'Color',
                    'name_ar' => $v->color_name_ar,
                    'name_en' => $v->color_name_en,
                    'hex' => $v->color_hex,
                    'stock' => (int) $stock,
                ];
            }
        }

        $colors = $colorsWithStock;
        $colorVariantState = $product?->color_variant_state ?? 'none';
        if ($colorVariantState === 'none' && count($colors) > 1 && ($product?->variants->count() ?? 0) <= 1) {
            $colorVariantState = 'partial';
        }

        return view('merchant.products.edit', compact(
            'listing',
            'product',
            'variant',
            'merchant',
            'activeStore',
            'stores',
            'conditions',
            'brands',
            'categories',
            'subcategories',
            'categoryAttributes',
            'savedAttributes',
            'colors',
            'colorVariantState',
            'isShared',
            'presetColors',
            'categoriesTree',
            'selectorCategories'
        ));
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $listing->merchant_id !== $merchant->id || $listing->status === ListingStatus::Rejected) {
            abort(404, 'Product listing not found.');
        }

        $validated = $request->validate([
            // Listing fields
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'in:new,open_box,refurbished,used'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'string',
                in_array($listing->status, [ListingStatus::Active, ListingStatus::Paused], true)
                    ? 'in:draft,active,paused'
                    : 'in:draft,paused',
            ],

            // Product fields
            'primary_category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name_ar' => ['nullable', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable'],
            'brand_name' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],

            // Colors array / JSON
            'colors' => ['nullable'],
            'color_name_ar' => ['nullable', 'string', 'max:100'],
            'color_name_en' => ['nullable', 'string', 'max:100'],
            'color_hex' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'gtin' => [
                'nullable',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($listing): void {
                    if (empty($value)) {
                        return;
                    }
                    $currentVariant = $listing->variant;
                    if ($currentVariant && $value === $currentVariant->gtin) {
                        return;
                    }
                    if (ProductVariant::where('gtin', $value)->exists()) {
                        $fail(__('هذا الباركود الدولي (GTIN) مسجل بالفعل لمنتج آخر في الكتالوج.'));
                    }
                },
            ],

            // Dynamic attributes
            'attributes' => ['nullable', 'array'],
        ]);

        // Parse colors with independent stock quantities
        [$parsedColors, $totalColorStock] = $this->parseColorPayload($request->input('colors'), true);
        if (empty($parsedColors) && ! empty($validated['color_hex'])) {
            $stock = isset($validated['stock_quantity']) ? max(0, (int) $validated['stock_quantity']) : 0;
            $totalColorStock += $stock;
            $rawName = ! empty($validated['color_name_en']) ? $validated['color_name_en'] : (! empty($validated['color_name_ar']) ? $validated['color_name_ar'] : 'Standard');
            $englishName = ColorEngineService::normalizeColorName($rawName, $validated['color_hex']);
            $parsedColors[] = [
                'name' => $englishName,
                'name_ar' => ! empty($validated['color_name_ar']) ? $validated['color_name_ar'] : $englishName,
                'name_en' => $englishName,
                'hex' => strtoupper($validated['color_hex']),
                'stock' => $stock,
            ];
        }
        $validated['parsed_colors'] = $parsedColors;

        $finalStock = ! empty($parsedColors) ? $totalColorStock : (int) ($validated['stock_quantity'] ?? 0);

        if ($request->filled('brand_name') || $request->has('brand_id')) {
            $validated['brand_id'] = $this->detectBrandFromTitle->resolveOrCreate(
                $request->input('brand_id'),
                $request->input('brand_name')
            );
        }

        $targetStore = $merchant->stores()->where('id', $validated['store_id'])->first();
        if (! $targetStore) {
            return redirect()->back()->with('error', __('الفرع المحدد غير تابع لحسابك.'));
        }

        $currentVariant = $listing->variant;
        $currentProduct = $currentVariant?->product;

        if (! $currentProduct || ! $currentVariant) {
            abort(404, 'Product not found.');
        }

        $checkCategoryId = ! empty($validated['primary_category_id'])
            ? (int) $validated['primary_category_id']
            : (int) $currentProduct->primary_category_id;

        if (! $targetStore->isCategoryAllowed($checkCategoryId)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['store_id' => __('نوع المتجر المحدد لا يسمح بمنتجات هذا القسم أو التصنيف.')]);
        }

        if (! empty($validated['primary_category_id'])) {
            $cat = Category::find($validated['primary_category_id']);
            if ($cat && ! $cat->is_assignable) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['primary_category_id' => __('هذا القسم رئيسي/تجميعي ولا يمكن إضافة منتجات داخله مباشرة. يرجى اختيار تصنيف فرعي محدد.')]);
            }
        }

        if ($request->has('attributes')) {
            $specCategory = Category::find($checkCategoryId);
            if ($specCategory) {
                $this->specificationService
                    ->validateAttributesForCategory($specCategory, (array) $request->input('attributes', []), true);
            }
        }

        $this->updateMerchantListing->execute(
            $listing,
            $targetStore,
            $merchant,
            $currentProduct,
            $currentVariant,
            $validated,
            $finalStock,
            $request->user()->id
        );

        return localized_redirect('merchant.products.index')
            ->with('success', __('تم تحديث تفاصيل المنتج وعرض السعر بنجاح دون أي تعارض مع المتاجر الأخرى.'));
    }

    /**
     * Single-click toggle to pause or activate a listing offer with store status validation.
     */
    public function toggleStatus(Request $request, Listing $listing): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $listing->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized product access.');
        }

        // If listing is currently active, pause it
        if ($listing->status === ListingStatus::Active) {
            $listing->update([
                'status' => ListingStatus::Paused,
                'visibility' => ListingVisibility::Hidden,
            ]);

            $message = app()->getLocale() === 'ar'
                ? 'تم إيقاف عرض المنتج مؤقتاً وحجبه عن العملاء بنجاح.'
                : 'Product offer paused and hidden from customers successfully.';

            return redirect()->back()->with('success', $message);
        }

        // Only allow reactivating a Paused listing (never bypass Draft, PendingReview, or Rejected moderation)
        if ($listing->status !== ListingStatus::Paused) {
            $errorMessage = app()->getLocale() === 'ar'
                ? 'لا يمكن تفعيل هذا العرض لأن حالته الحالية لا تسمح بالتنشيط المباشر (بانتظار المراجعة أو مرفوض).'
                : 'Cannot activate this offer because its current status requires admin review or is not paused.';

            return redirect()->back()->with('error', $errorMessage);
        }

        // Verify parent store is active before activating
        $store = $listing->store;
        if (! $store || $store->status !== StoreStatus::Active) {
            $errorMessage = app()->getLocale() === 'ar'
                ? 'لا يمكن تفعيل المنتج لأن المتجر التابع له معطل حالياً. يرجى تنشيط المتجر أولاً.'
                : 'Cannot activate product offer because its associated store is currently deactivated. Please reactivate the store first.';

            return redirect()->back()->with('error', $errorMessage);
        }

        $listing->update([
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $message = app()->getLocale() === 'ar'
            ? 'تم تفعيل عرض المنتج بنجاح وأصبح متاحاً للشراء في الشارع التجاري.'
            : 'Product offer activated successfully and is now available to customers.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Parse JSON/array colors payload with normalized English names and summed stock.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    private function parseColorPayload(mixed $rawColors, bool $preserveArabicName = false): array
    {
        if (is_string($rawColors)) {
            $decoded = json_decode($rawColors, true);
            $rawColors = is_array($decoded) ? $decoded : [];
        }

        $colors = [];
        $totalStock = 0;

        if (! is_array($rawColors)) {
            return [$colors, $totalStock];
        }

        foreach ($rawColors as $c) {
            if (! is_array($c) || empty($c['name']) || empty($c['hex'])) {
                continue;
            }

            $hex = strtoupper(trim((string) $c['hex']));
            if (! preg_match('/^#([A-F0-9]{6}|[A-F0-9]{3})$/', $hex)) {
                continue;
            }

            $stock = isset($c['stock']) ? max(0, (int) $c['stock']) : 0;
            $totalStock += $stock;
            $englishName = ColorEngineService::normalizeColorName($c['name_en'] ?? $c['name'], $hex);

            if ($preserveArabicName) {
                $arabicName = ! empty($c['name_ar'])
                    ? $c['name_ar']
                    : (preg_match('/[\x{0600}-\x{06FF}]/u', (string) $c['name']) ? $c['name'] : $englishName);
                $colors[] = [
                    'name' => $c['name'] ?? $englishName,
                    'name_ar' => $arabicName,
                    'name_en' => $englishName,
                    'hex' => $hex,
                    'stock' => $stock,
                ];
            } else {
                $colors[] = [
                    'name' => $englishName,
                    'name_ar' => $englishName,
                    'name_en' => $englishName,
                    'hex' => $hex,
                    'stock' => $stock,
                ];
            }
        }

        return [$colors, $totalStock];
    }

    /**
     * Soft-delete a merchant product listing from the web workspace.
     */
    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $listing->merchant_id !== $merchant->id) {
            abort(403, 'Unauthorized product access.');
        }

        DB::transaction(function () use ($listing): void {
            $listing->update([
                'status' => ListingStatus::Paused,
                'visibility' => ListingVisibility::Hidden,
            ]);
            $listing->discounts()->detach();
            $listing->delete();
        });

        $message = app()->getLocale() === 'ar'
            ? 'تم حذف المنتج من المتجر بنجاح.'
            : 'Product listing deleted successfully.';

        return redirect()->back()->with('success', $message);
    }
}
