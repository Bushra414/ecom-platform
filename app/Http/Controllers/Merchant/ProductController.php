<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    use HasActiveStore;

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $status = $request->query('status', 'all');
        $search = $request->query('search');

        $query = Listing::query()
            ->when($merchant, fn ($q) => $q->where('merchant_id', $merchant->id))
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

        $counts = [
            'all' => Listing::when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))->where('status', '!=', ListingStatus::Rejected)->count(),
            'active' => Listing::when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))->where('status', ListingStatus::Active)->count(),
            'pending' => Listing::when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))->where('status', ListingStatus::PendingReview)->count(),
            'draft' => Listing::when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))->where('status', ListingStatus::Draft)->count(),
        ];

        return view('merchant.products.index', compact('listings', 'merchant', 'activeStore', 'status', 'search', 'counts'));
    }

    public function create(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $search = $request->query('q');

        // Filter categories according to active store's Store Type if configured
        $categoriesQuery = Category::where('is_active', true)->whereNull('parent_id');
        if ($activeStore && $activeStore->storeType) {
            $allowedCatIds = $activeStore->storeType->categories()->pluck('categories.id')->toArray();
            if (! empty($allowedCatIds)) {
                $categoriesQuery->where(function ($q) use ($allowedCatIds): void {
                    $q->whereIn('id', $allowedCatIds)
                        ->orWhereHas('children', fn ($cq) => $cq->whereIn('id', $allowedCatIds));
                });
            }
        }
        $categories = $categoriesQuery->orderBy('sort_order')->get();

        $brands = Brand::orderBy('name')->get();
        $conditions = ProductCondition::cases();
        $stores = $merchant ? $merchant->stores : collect();

        // Only query catalog products when user explicitly searched
        $catalogProducts = ! empty($search)
            ? Product::query()
                ->where('catalog_status', CatalogStatus::Active)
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

        // Duplicate Offer Support
        $duplicateId = $request->query('duplicate');
        $duplicateListing = null;
        $duplicateProduct = null;
        $duplicateVariant = null;
        $duplicateRootCategoryId = null;
        $duplicateSubcategoryId = null;
        $initialSubcategories = collect();
        $initialCategoryAttrs = collect();
        $savedAttributes = [];
        $duplicateColors = [];

        if (! empty($duplicateId) && $merchant) {
            $duplicateListing = Listing::where('public_id', $duplicateId)
                ->where('merchant_id', $merchant->id)
                ->with([
                    'variant.product.brand',
                    'variant.product.primaryCategory.parent',
                    'variant.product.attributeValues.attribute',
                    'warranty',
                ])
                ->first();

            if ($duplicateListing) {
                $duplicateProduct = $duplicateListing->variant?->product;
                $duplicateVariant = $duplicateListing->variant;

                if ($duplicateProduct) {
                    $primaryCat = $duplicateProduct->primaryCategory;
                    if ($primaryCat) {
                        if ($primaryCat->parent_id) {
                            $duplicateRootCategoryId = $primaryCat->parent_id;
                            $duplicateSubcategoryId = $primaryCat->id;
                            $initialSubcategories = Category::where('parent_id', $primaryCat->parent_id)
                                ->where('is_active', true)
                                ->orderBy('sort_order')
                                ->get();
                        } else {
                            $duplicateRootCategoryId = $primaryCat->id;
                            $duplicateSubcategoryId = null;
                            $initialSubcategories = $primaryCat->children()
                                ->where('is_active', true)
                                ->orderBy('sort_order')
                                ->get();
                        }

                        $initialCategoryAttrs = $primaryCat->allCustomAttributes()->map(fn ($attr) => [
                            'id' => $attr->id,
                            'name' => $attr->name,
                            'type' => $attr->type->value,
                            'unit' => $attr->unit,
                            'is_required' => $attr->is_required,
                            'default_value' => $attr->default_value,
                            'options' => $attr->options_json,
                        ]);
                    }

                    // Map saved attribute values
                    foreach ($duplicateProduct->attributeValues as $val) {
                        $attr = $val->attribute;
                        if (! $attr) {
                            continue;
                        }
                        if ($attr->type->value === 'boolean') {
                            $savedAttributes[$attr->id] = $val->value_boolean !== null ? (int) $val->value_boolean : null;
                        } elseif ($attr->type->value === 'multi_select') {
                            $savedAttributes[$attr->id] = is_array($val->value_json) ? $val->value_json : [];
                        } elseif ($attr->type->value === 'range') {
                            $savedAttributes[$attr->id] = is_array($val->value_json) ? $val->value_json : ['min' => '', 'max' => ''];
                        } elseif ($attr->type->value === 'measurement' || $attr->type->value === 'number') {
                            $savedAttributes[$attr->id] = $val->value_number !== null ? (float) $val->value_number : ($val->value_text_en ?: '');
                        } elseif ($attr->type->value === 'date') {
                            $savedAttributes[$attr->id] = $val->value_date ? $val->value_date->format('Y-m-d') : ($val->value_text_en ?: '');
                        } else {
                            $savedAttributes[$attr->id] = $val->value_text_ar ?: ($val->value_text_en ?: '');
                        }
                    }

                    // Duplicate colors
                    $duplicateColors = $duplicateProduct->colors ?? [];
                    if (empty($duplicateColors) && ($duplicateVariant?->color_hex || $duplicateVariant?->color_name_ar || $duplicateVariant?->color_name_en)) {
                        $duplicateColors = [[
                            'name' => $duplicateVariant->color_name_ar ?: ($duplicateVariant->color_name_en ?: 'Standard Color'),
                            'hex' => $duplicateVariant->color_hex ?: '#1E293B',
                        ]];
                    }
                }
            }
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
            'initialSubcategories',
            'initialCategoryAttrs',
            'savedAttributes',
            'duplicateColors'
        ));
    }

    /**
     * Duplicate an existing listing into the create form.
     */
    public function duplicate(Request $request, Listing $listing): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $listing->merchant_id !== $merchant->id || $listing->status === ListingStatus::Rejected) {
            abort(404, 'Product listing not found.');
        }

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'merchant.products.create', ['duplicate' => $listing->public_id]);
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
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if (! $activeStore) {
            return redirect()->route($lp.'merchant.stores.index')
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
            'primary_category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'model' => ['nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'in:new,used,refurbished,open_box'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'gtin' => ['nullable', 'string', 'max:20', 'unique:product_variants,gtin'],
            'warranty_type' => ['nullable', 'string', 'in:none,seller,manufacturer,platform'],
            'warranty_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'colors' => ['nullable'],
            'attributes' => ['nullable', 'array'],
            'images.*' => ['nullable', 'image', 'max:5120'],
        ], [
            'gtin.unique' => __('هذا الباركود الدولي (GTIN) مسجل بالفعل لمنتج موجود في الكتالوج. يرجى البحث عنه وربطه بمتجرك مباشرة.'),
        ]);

        // Parse and validate colors array
        $rawColors = $request->input('colors');
        if (is_string($rawColors)) {
            $decoded = json_decode($rawColors, true);
            $rawColors = is_array($decoded) ? $decoded : [];
        }
        $colors = [];
        if (is_array($rawColors)) {
            foreach ($rawColors as $c) {
                if (is_array($c) && ! empty($c['name']) && ! empty($c['hex'])) {
                    $hex = strtoupper(trim((string) $c['hex']));
                    if (preg_match('/^#([A-F0-9]{6}|[A-F0-9]{3})$/', $hex)) {
                        $colors[] = [
                            'name' => trim((string) $c['name']),
                            'hex' => $hex,
                        ];
                    }
                }
            }
        }

        $proposedProduct = $proposeProductAction->execute($merchant, $request->user(), [
            'primary_category_id' => (int) $request->input('primary_category_id'),
            'brand_id' => $request->filled('brand_id') ? (int) $request->input('brand_id') : null,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'model' => $request->input('model'),
            'colors' => $colors,
            'description_ar' => $request->input('description_ar'),
            'description_en' => $request->input('description_en'),
            'sku' => $request->input('seller_sku'),
            'gtin' => $request->input('gtin'),
            'attributes' => (array) $request->input('attributes', []),
        ]);

        $variant = $proposedProduct->variants->first();

        // Handle uploaded images for listing media
        $mediaKeys = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $imageFile) {
                $key = $imageFile->storeAs("listings/{$merchant->public_id}", Str::random(12).'.'.$imageFile->getClientOriginalExtension(), 'local');
                $mediaKeys[] = $key;
            }
        }

        $listingData = new CreateListingData(
            productVariantId: $variant->id,
            price: (float) $request->input('price'),
            compareAtPrice: $request->filled('compare_at_price') ? (float) $request->input('compare_at_price') : null,
            condition: ProductCondition::tryFrom($request->input('condition')) ?? ProductCondition::New,
            stockQuantity: (int) $request->input('stock_quantity', 0),
            sellerSku: $request->input('seller_sku'),
            warrantyType: $request->input('warranty_type', 'none'),
            warrantyMonths: $request->filled('warranty_months') ? (int) $request->input('warranty_months') : null,
            mediaKeys: $mediaKeys,
            submitForReview: true,
        );

        $createListingAction->execute($activeStore, $request->user(), $listingData);

        return redirect()->route($lp.'merchant.products.index')
            ->with('success', __('تم إنشاء المنتج بنجاح وإرساله للمراجعة والاعتماد في الكتالوج!'));
    }

    /**
     * Method B: Claim an Existing Product from Shared Catalog
     */
    public function claim(Request $request, CreateListing $createListingAction): JsonResponse|RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if (! $activeStore) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('يرجى تحديد أو إنشاء متجر أولاً.')], 403);
            }

            return redirect()->route($lp.'merchant.stores.index')
                ->with('error', __('يرجى تحديد أو إنشاء متجر أولاً.'));
        }

        $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'price' => ['nullable', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'condition' => ['nullable', 'string', 'in:new,used,refurbished,open_box'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'warranty_type' => ['nullable', 'string', 'in:none,seller,manufacturer,platform'],
            'warranty_months' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        $variantId = (int) $request->input('product_variant_id');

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
                'edit_url' => route($lp.'merchant.products.edit', $listing),
            ]);
        }

        return redirect()->route($lp.'merchant.products.index')
            ->with('success', $successMsg);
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

        $products = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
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

        return response()->json([
            'products' => $products->map(function (Product $p) use ($activeStore) {
                $firstVariant = $p->variants->first();
                $isClaimed = $activeStore && $firstVariant
                    ? $firstVariant->listings()->where('store_id', $activeStore->id)->exists()
                    : false;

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
    public function subcategories(Category $category): JsonResponse
    {
        $children = $category->children()->where('is_active', true)->orderBy('sort_order')->get();

        return response()->json([
            'subcategories' => $children->map(fn ($sub) => [
                'id' => $sub->id,
                'name' => $sub->name,
                'name_ar' => $sub->name_ar,
                'name_en' => $sub->name_en,
                'slug' => $sub->slug,
            ]),
        ]);
    }

    /**
     * AJAX Get Dynamic Attributes for Category (including parent inherited)
     */
    public function categoryAttributes(Category $category): JsonResponse
    {
        $attributes = $category->allCustomAttributes();

        return response()->json([
            'attributes' => $attributes->map(fn ($attr) => [
                'id' => $attr->id,
                'code' => $attr->code,
                'name_ar' => $attr->name_ar,
                'name_en' => $attr->name_en,
                'name' => $attr->name,
                'type' => $attr->type->value,
                'unit' => $attr->unit,
                'is_required' => $attr->is_required,
                'default_value' => $attr->default_value,
                'options' => $attr->options_json,
            ]),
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
        $categoriesQuery = Category::where('is_active', true)->whereNull('parent_id');
        if ($activeStore && $activeStore->storeType) {
            $allowedCatIds = $activeStore->storeType->categories()->pluck('categories.id')->toArray();
            if (! empty($allowedCatIds)) {
                $categoriesQuery->where(function ($q) use ($allowedCatIds): void {
                    $q->whereIn('id', $allowedCatIds)
                        ->orWhereHas('children', fn ($cq) => $cq->whereIn('id', $allowedCatIds));
                });
            }
        }
        $categories = $categoriesQuery->orderBy('sort_order')->get();

        $primaryCategory = $product?->primaryCategory;
        $categoryAttributes = $primaryCategory ? $primaryCategory->allCustomAttributes() : collect();

        // Subcategories for current primary category
        $subcategories = collect();
        if ($primaryCategory && $primaryCategory->parent_id) {
            $subcategories = Category::where('parent_id', $primaryCategory->parent_id)->where('is_active', true)->orderBy('sort_order')->get();
        } elseif ($primaryCategory) {
            $subcategories = $primaryCategory->children()->where('is_active', true)->orderBy('sort_order')->get();
        }

        $isShared = $product ? $product->isSharedAcrossStores($listing->store_id) : false;
        $presetColors = $this->getColorPresets();

        // Saved dynamic attribute values mapped by attribute id
        $savedAttributes = [];
        if ($product) {
            foreach ($product->attributeValues as $val) {
                $attr = $val->attribute;
                if (! $attr) {
                    continue;
                }
                if ($attr->type->value === 'boolean') {
                    $savedAttributes[$attr->id] = $val->value_boolean !== null ? (int) $val->value_boolean : null;
                } elseif ($attr->type->value === 'multi_select') {
                    $savedAttributes[$attr->id] = is_array($val->value_json) ? $val->value_json : [];
                } elseif ($attr->type->value === 'range') {
                    $savedAttributes[$attr->id] = is_array($val->value_json) ? $val->value_json : ['min' => '', 'max' => ''];
                } elseif ($attr->type->value === 'measurement' || $attr->type->value === 'number') {
                    $savedAttributes[$attr->id] = $val->value_number !== null ? (float) $val->value_number : ($val->value_text_en ?: '');
                } elseif ($attr->type->value === 'date') {
                    $savedAttributes[$attr->id] = $val->value_date ? $val->value_date->format('Y-m-d') : ($val->value_text_en ?: '');
                } else {
                    $savedAttributes[$attr->id] = $val->value_text_ar ?: ($val->value_text_en ?: '');
                }
            }
        }

        // Product Colors: load JSON array from products table or fallback to variant
        $colors = $product?->colors ?? [];
        if (empty($colors) && ($variant?->color_hex || $variant?->color_name_ar || $variant?->color_name_en)) {
            $colors = [[
                'name' => $variant->color_name_ar ?: ($variant->color_name_en ?: 'Standard Color'),
                'hex' => $variant->color_hex ?: '#1E293B',
            ]];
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
            'isShared',
            'presetColors'
        ));
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if (! $merchant || $listing->merchant_id !== $merchant->id || $listing->status === ListingStatus::Rejected) {
            abort(404, 'Product listing not found.');
        }

        $validated = $request->validate([
            // Listing fields
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'in:new,open_box,refurbished,used'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:draft,active,paused'],

            // Product fields
            'primary_category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name_ar' => ['nullable', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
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

        // Parse colors
        $rawColors = $request->input('colors');
        if (is_string($rawColors)) {
            $decoded = json_decode($rawColors, true);
            $rawColors = is_array($decoded) ? $decoded : [];
        }
        $parsedColors = [];
        if (is_array($rawColors)) {
            foreach ($rawColors as $c) {
                if (is_array($c) && ! empty($c['name']) && ! empty($c['hex'])) {
                    $hex = strtoupper(trim((string) $c['hex']));
                    if (preg_match('/^#([A-F0-9]{6}|[A-F0-9]{3})$/', $hex)) {
                        $parsedColors[] = [
                            'name' => trim((string) $c['name']),
                            'hex' => $hex,
                        ];
                    }
                }
            }
        }
        if (empty($parsedColors) && ! empty($validated['color_hex'])) {
            $parsedColors[] = [
                'name' => $validated['color_name_ar'] ?: ($validated['color_name_en'] ?: 'Standard'),
                'hex' => strtoupper($validated['color_hex']),
            ];
        }
        $validated['parsed_colors'] = $parsedColors;

        $targetStore = $merchant->stores()->where('id', $validated['store_id'])->first();
        if (! $targetStore) {
            return redirect()->back()->with('error', __('الفرع المحدد غير تابع لحسابك.'));
        }

        $currentVariant = $listing->variant;
        $currentProduct = $currentVariant?->product;

        if (! $currentProduct || ! $currentVariant) {
            abort(404, 'Product not found.');
        }

        DB::transaction(function () use ($validated, $listing, $targetStore, $currentProduct, $currentVariant, $request): void {
            $hasProductChanges = $this->hasProductChanges($currentProduct, $validated);
            $primaryColor = ! empty($validated['parsed_colors']) ? $validated['parsed_colors'][0] : null;
            $hasColorChanges = ! empty($validated['parsed_colors']) && (
                json_encode($validated['parsed_colors']) !== json_encode($currentProduct->colors ?? [])
                || ($primaryColor && $primaryColor['hex'] !== $currentVariant->color_hex)
            );

            $isShared = $currentProduct->isSharedAcrossStores($listing->store_id);

            // If product details or colors changed on a shared product, perform Copy-on-Write fork
            if (($hasProductChanges || $hasColorChanges) && $isShared) {
                $targetProduct = $currentProduct->duplicateForMerchant($request->user()->id);
                $this->applyProductDetails($targetProduct, $validated);
                $this->saveCategoryAttributes($targetProduct, (array) ($validated['attributes'] ?? []));

                $optionSig = $primaryColor
                    ? Str::slug($primaryColor['name'].'-'.$primaryColor['hex'])
                    : ($currentVariant->option_signature ?? 'standard');

                // If the GTIN was not changed from the original canonical variant, the forked variant
                // cannot reuse it due to the unique GTIN constraint. Set to null unless a unique new GTIN is provided.
                $forkedGtin = null;
                if (! empty($validated['gtin']) && $validated['gtin'] !== $currentVariant->gtin) {
                    if (! ProductVariant::where('gtin', $validated['gtin'])->exists()) {
                        $forkedGtin = $validated['gtin'];
                    }
                }

                $newVariant = ProductVariant::create([
                    'product_id' => $targetProduct->id,
                    'color_name_ar' => $primaryColor['name'] ?? null,
                    'color_name_en' => $primaryColor['name'] ?? null,
                    'color_hex' => $primaryColor['hex'] ?? null,
                    'option_signature' => $optionSig,
                    'canonical_sku' => $validated['seller_sku'] ?? $currentVariant->canonical_sku,
                    'gtin' => $forkedGtin,
                    'status' => 'active',
                ]);

                $listing->product_variant_id = $newVariant->id;
            } elseif ($hasProductChanges || $hasColorChanges) {
                // Exclusive product - update in place
                $this->applyProductDetails($currentProduct, $validated);

                if (! empty($validated['attributes'])) {
                    $this->saveCategoryAttributes($currentProduct, (array) $validated['attributes']);
                }

                $variantData = [
                    'gtin' => ! empty($validated['gtin']) ? $validated['gtin'] : null,
                ];
                if ($primaryColor) {
                    $variantData['color_name_ar'] = $primaryColor['name'];
                    $variantData['color_name_en'] = $primaryColor['name'];
                    $variantData['color_hex'] = $primaryColor['hex'];
                }
                $currentVariant->update($variantData);
            }

            // Update Listing Commercial Offer
            $listing->update([
                'store_id' => $targetStore->id,
                'price' => $validated['price'],
                'compare_at_price' => $validated['compare_at_price'] ?? null,
                'stock_quantity' => (int) $validated['stock_quantity'],
                'condition' => $validated['condition'],
                'seller_sku' => $validated['seller_sku'] ?? $listing->seller_sku,
                'status' => $validated['status'] ?? $listing->status,
            ]);
        });

        return redirect()->route($lp.'merchant.products.index')
            ->with('success', __('تم تحديث تفاصيل المنتج وعرض السعر بنجاح دون أي تعارض مع المتاجر الأخرى.'));
    }

    /**
     * Determine if product-level attributes differ from current values.
     *
     * @param  array<string, mixed>  $validated
     */
    private function hasProductChanges(Product $product, array $validated): bool
    {
        if (! empty($validated['name_ar']) && $validated['name_ar'] !== $product->name_ar) {
            return true;
        }
        if (isset($validated['name_en']) && $validated['name_en'] !== $product->name_en) {
            return true;
        }
        if (isset($validated['brand_id']) && (int) $validated['brand_id'] !== (int) $product->brand_id) {
            return true;
        }
        if (isset($validated['model']) && $validated['model'] !== $product->model) {
            return true;
        }
        if (isset($validated['primary_category_id']) && (int) $validated['primary_category_id'] !== (int) $product->primary_category_id) {
            return true;
        }
        if (isset($validated['description_ar']) && $validated['description_ar'] !== $product->description_ar) {
            return true;
        }
        if (isset($validated['parsed_colors']) && json_encode($validated['parsed_colors']) !== json_encode($product->colors ?? [])) {
            return true;
        }

        return ! empty($validated['attributes']);
    }

    /**
     * Apply validated product data to the model.
     *
     * @param  array<string, mixed>  $validated
     */
    private function applyProductDetails(Product $product, array $validated): void
    {
        if (! empty($validated['name_ar'])) {
            $product->name_ar = trim($validated['name_ar']);
        }
        if (array_key_exists('name_en', $validated)) {
            $product->name_en = ! empty($validated['name_en']) ? trim($validated['name_en']) : null;
        }
        if (array_key_exists('brand_id', $validated)) {
            $product->brand_id = ! empty($validated['brand_id']) ? (int) $validated['brand_id'] : null;
        }
        if (array_key_exists('primary_category_id', $validated) && ! empty($validated['primary_category_id'])) {
            $catId = (int) $validated['primary_category_id'];
            $product->primary_category_id = $catId;
            $product->categories()->sync([$catId]);
        }
        if (array_key_exists('model', $validated)) {
            $product->model = ! empty($validated['model']) ? trim($validated['model']) : null;
        }
        if (isset($validated['parsed_colors'])) {
            $product->colors = $validated['parsed_colors'];
        }
        if (array_key_exists('description_ar', $validated)) {
            $product->description_ar = $validated['description_ar'];
        }
        if (array_key_exists('description_en', $validated)) {
            $product->description_en = $validated['description_en'];
        }
        $product->save();
    }

    /**
     * Helper to save dynamic category attributes.
     *
     * @param  array<int, mixed>  $attributes
     */
    private function saveCategoryAttributes(Product $product, array $attributes): void
    {
        foreach ($attributes as $attrId => $attrValue) {
            if ($attrValue === null || $attrValue === '') {
                continue;
            }

            $attr = CategoryAttribute::find($attrId);
            if (! $attr) {
                continue;
            }

            $attrPayload = array_merge(
                [
                    'product_id' => $product->id,
                    'category_attribute_id' => $attr->id,
                ],
                $attr->formatValuePayload($attrValue)
            );

            ProductAttributeValue::updateOrCreate(
                ['product_id' => $product->id, 'category_attribute_id' => $attr->id],
                $attrPayload
            );
        }
    }

    /**
     * Get common retail color presets.
     *
     * @return array<int, array{name_ar: string, name_en: string, hex: string}>
     */
    private function getColorPresets(): array
    {
        return [
            ['name_ar' => 'أسود فانتوم', 'name_en' => 'Phantom Black', 'hex' => '#1E293B'],
            ['name_ar' => 'أبيض لؤلؤي', 'name_en' => 'Pearl White', 'hex' => '#F8FAFC'],
            ['name_ar' => 'فضي تيتانيوم', 'name_en' => 'Titanium Silver', 'hex' => '#CBD5E1'],
            ['name_ar' => 'رمادي داكن', 'name_en' => 'Space Gray', 'hex' => '#475569'],
            ['name_ar' => 'أزرق كحلي', 'name_en' => 'Navy Blue', 'hex' => '#0F172A'],
            ['name_ar' => 'سماوي ثلجي', 'name_en' => 'Ice Blue', 'hex' => '#A0C4E2'],
            ['name_ar' => 'وردي ناعم', 'name_en' => 'Soft Pink', 'hex' => '#F472B6'],
            ['name_ar' => 'وردي فاقع', 'name_en' => 'Vibrant Pink', 'hex' => '#EC4899'],
            ['name_ar' => 'وردي ذهبي', 'name_en' => 'Rose Gold', 'hex' => '#B76E79'],
            ['name_ar' => 'ذهبي كلاسيكي', 'name_en' => 'Classic Gold', 'hex' => '#E89725'],
            ['name_ar' => 'بنفسجي لافندر', 'name_en' => 'Lavender Purple', 'hex' => '#A855F7'],
            ['name_ar' => 'أخضر زمردي', 'name_en' => 'Emerald Green', 'hex' => '#10B981'],
            ['name_ar' => 'أحمر قرمزي', 'name_en' => 'Crimson Red', 'hex' => '#EF4444'],
            ['name_ar' => 'أصفر ليموني', 'name_en' => 'Lemon Yellow', 'hex' => '#FACC15'],
        ];
    }
}
