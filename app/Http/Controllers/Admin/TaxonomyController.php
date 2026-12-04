<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Catalog\Services\CategorySpecificationService;
use App\Modules\Stores\Models\StoreType;
use App\Services\Images\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TaxonomyController extends Controller
{
    /**
     * Overview & Dashboard of Platform Taxonomy.
     */
    public function index(): View
    {
        $storeTypesCount = StoreType::count();
        $rootCategoriesCount = Category::whereNull('parent_id')->count();
        $subcategoriesCount = Category::whereNotNull('parent_id')->count();
        $attributesCount = CategoryAttribute::count();
        $filterAttributesCount = CategoryAttribute::where('is_filter', true)->count();

        $recentStoreTypes = StoreType::withCount('categories', 'stores')->orderBy('sort_order')->take(5)->get();
        $recentCategories = Category::with(['parent', 'children', 'storeTypes'])->orderBy('sort_order')->take(8)->get();

        return view('admin.taxonomy.index', compact(
            'storeTypesCount',
            'rootCategoriesCount',
            'subcategoriesCount',
            'attributesCount',
            'filterAttributesCount',
            'recentStoreTypes',
            'recentCategories'
        ));
    }

    // ==========================================
    // STORE TYPES MANAGEMENT
    // ==========================================

    public function storeTypesIndex(): View
    {
        $storeTypes = StoreType::with(['categories'])
            ->withCount('stores', 'categories')
            ->orderBy('sort_order')
            ->get();

        return view('admin.taxonomy.store-types.index', compact('storeTypes'));
    }

    public function storeTypesCreate(): View
    {
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('sort_order')->get();

        return view('admin.taxonomy.store-types.create', compact('categories'));
    }

    public function storeTypesStore(Request $request): RedirectResponse
    {
        $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:store_types,slug'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $slug = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : Str::slug($request->input('name_en') ?: $request->input('name_ar'));

        $storeType = StoreType::create([
            'public_id' => (string) Str::ulid(),
            'slug' => $slug,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'description_ar' => $request->input('description_ar'),
            'description_en' => $request->input('description_en'),
            'icon' => $request->input('icon', 'store'),
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->has('category_ids')) {
            $catIds = (array) $request->input('category_ids', []);
            $includeDescendantsIds = (array) $request->input('include_descendants_ids', []);
            $syncData = [];
            foreach ($catIds as $catId) {
                $syncData[$catId] = [
                    'include_descendants' => in_array($catId, $includeDescendantsIds, false) || in_array((string) $catId, $includeDescendantsIds, true),
                ];
            }
            $storeType->categories()->sync($syncData);
        }

        return localized_redirect('admin.taxonomy.store_types.index')
            ->with('success', __('تم إنشاء نوع المتجر بنجاح وتعيين التصنيفات التابعة له.'));
    }

    public function storeTypesEdit(StoreType $storeType): View
    {
        $categories = Category::whereNull('parent_id')->with('children.children')->orderBy('sort_order')->get();
        $selectedCategories = $storeType->categories()->withPivot('include_descendants')->get();
        $selectedCategoryIds = $selectedCategories->pluck('id')->toArray();
        $includeDescendantsMap = $selectedCategories->pluck('pivot.include_descendants', 'id')->toArray();

        return view('admin.taxonomy.store-types.edit', compact('storeType', 'categories', 'selectedCategoryIds', 'includeDescendantsMap'));
    }

    public function storeTypesUpdate(Request $request, StoreType $storeType): RedirectResponse
    {
        $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:store_types,slug,'.$storeType->id],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'include_descendants_ids' => ['nullable', 'array'],
        ]);

        $slug = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : $storeType->slug;

        $storeType->update([
            'slug' => $slug,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'description_ar' => $request->input('description_ar'),
            'description_en' => $request->input('description_en'),
            'icon' => $request->input('icon', 'store'),
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $catIds = (array) $request->input('category_ids', []);
        $includeDescendantsIds = (array) $request->input('include_descendants_ids', []);
        $syncData = [];
        foreach ($catIds as $catId) {
            $syncData[$catId] = [
                'include_descendants' => in_array($catId, $includeDescendantsIds, false) || in_array((string) $catId, $includeDescendantsIds, true),
            ];
        }
        $storeType->categories()->sync($syncData);

        return localized_redirect('admin.taxonomy.store_types.index')
            ->with('success', __('تم تحديث بيانات نوع المتجر والتصنيفات المسموح بها بنجاح.'));
    }

    public function storeTypesDestroy(StoreType $storeType): RedirectResponse
    {
        if ($storeType->stores()->exists()) {
            return redirect()->back()
                ->with('error', __('لا يمكن حذف نوع المتجر لوجود متاجر مسجلة مرتبطة به.'));
        }

        $storeType->categories()->detach();
        $storeType->delete();

        return localized_redirect('admin.taxonomy.store_types.index')
            ->with('success', __('تم حذف نوع المتجر بنجاح.'));
    }

    // ==========================================
    // CATEGORIES & SUBCATEGORIES MANAGEMENT
    // ==========================================

    public function categoriesIndex(Request $request): View
    {
        $parentId = $request->query('parent_id');

        $query = Category::with(['parent', 'children', 'storeTypes', 'customAttributes'])
            ->withCount(['children', 'products', 'customAttributes']);

        if ($parentId === 'root') {
            $query->whereNull('parent_id');
        } elseif ($parentId !== null && is_numeric($parentId)) {
            $query->where('parent_id', (int) $parentId);
        }

        $categories = $query->orderBy('sort_order')->paginate(20)->withQueryString();
        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->get();

        return view('admin.taxonomy.categories.index', compact('categories', 'rootCategories', 'parentId'));
    }

    public function categoriesCreate(): View
    {
        $selectorCategories = app(CategoryHierarchyService::class)->flattenTreeForSelector();
        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.taxonomy.categories.create', compact('selectorCategories', 'storeTypes'));
    }

    public function categoriesStore(Request $request): RedirectResponse
    {
        $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:categories,slug'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_assignable' => ['nullable', 'boolean'],
            'is_nav_visible' => ['nullable', 'boolean'],
            'icon' => ['nullable', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'max:8192'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'store_type_ids' => ['nullable', 'array'],
            'store_type_ids.*' => ['integer', 'exists:store_types,id'],
        ]);

        $slug = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : Str::slug($request->input('name_en') ?: $request->input('name_ar'));

        $imageKey = null;
        if ($request->hasFile('image')) {
            $imageKey = app(ImageUploadService::class)->upload(
                $request->file('image'),
                'categories',
                $slug ?: 'new'
            )['object_key'];
        }

        $category = Category::create([
            'parent_id' => $request->filled('parent_id') ? (int) $request->input('parent_id') : null,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'slug' => $slug,
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
            'is_assignable' => $request->boolean('is_assignable', true),
            'is_nav_visible' => $request->boolean('is_nav_visible', true),
            'icon' => $request->input('icon'),
            'image_key' => $imageKey,
            'description_ar' => $request->input('description_ar'),
            'description_en' => $request->input('description_en'),
        ]);

        if ($request->has('store_type_ids')) {
            $category->storeTypes()->sync((array) $request->input('store_type_ids'));
        }

        return localized_redirect('admin.taxonomy.categories.index')
            ->with('success', __('تم إنشاء التصنيف بنجاح.'));
    }

    public function categoriesEdit(Category $category): View
    {
        $selectorCategories = app(CategoryHierarchyService::class)->flattenTreeForSelector();
        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();
        $selectedStoreTypeIds = $category->storeTypes()->pluck('store_types.id')->toArray();

        return view('admin.taxonomy.categories.edit', compact('category', 'selectorCategories', 'storeTypes', 'selectedStoreTypeIds'));
    }

    public function categoriesUpdate(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', 'not_in:'.$category->id],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:categories,slug,'.$category->id],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_assignable' => ['nullable', 'boolean'],
            'is_nav_visible' => ['nullable', 'boolean'],
            'icon' => ['nullable', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'max:8192'],
            'remove_image' => ['nullable', 'boolean'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'store_type_ids' => ['nullable', 'array'],
            'store_type_ids.*' => ['integer', 'exists:store_types,id'],
        ]);

        $newParentId = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;
        if ($newParentId !== null && ! app(CategoryHierarchyService::class)->validateNoCycle($category->id, $newParentId)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['parent_id' => __('لا يمكن تعيين هذا التصنيف كأب لأنه يؤدي إلى حلقة تكرارية غير صالحة.')]);
        }

        $slug = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : $category->slug;

        $imageUpload = app(ImageUploadService::class);
        $imageKey = $category->image_key;

        if ($request->boolean('remove_image') && ! $request->hasFile('image')) {
            if (! empty($category->image_key)) {
                $imageUpload->delete($category->image_key, 'public');
            }
            $imageKey = null;
        }

        if ($request->hasFile('image')) {
            $imageKey = $imageUpload->replace(
                $request->file('image'),
                $category->image_key,
                'categories',
                $category->id
            )['object_key'];
        }

        $category->update([
            'parent_id' => $newParentId,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'slug' => $slug,
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
            'is_assignable' => $request->boolean('is_assignable', true),
            'is_nav_visible' => $request->boolean('is_nav_visible', true),
            'icon' => $request->input('icon'),
            'image_key' => $imageKey,
            'description_ar' => $request->input('description_ar'),
            'description_en' => $request->input('description_en'),
        ]);

        $category->storeTypes()->sync((array) $request->input('store_type_ids', []));

        return localized_redirect('admin.taxonomy.categories.index')
            ->with('success', __('تم تحديث بيانات التصنيف بنجاح.'));
    }

    public function categoriesDestroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()->back()
                ->with('error', __('لا يمكن حذف التصنيف لوجود منتجات مسجلة تابعة له.'));
        }

        if (! empty($category->image_key)) {
            app(ImageUploadService::class)->delete($category->image_key, 'public');
        }

        $category->children()->update(['parent_id' => null]);
        $category->storeTypes()->detach();
        $category->customAttributes()->delete();
        $category->delete();

        return localized_redirect('admin.taxonomy.categories.index')
            ->with('success', __('تم حذف التصنيف بنجاح.'));
    }

    // ==========================================
    // ATTRIBUTES & CUSTOMER FILTERS MANAGEMENT
    // ==========================================

    public function attributesIndex(Request $request): View
    {
        $categoryId = $request->query('category_id');
        $type = $request->query('type');
        $isFilter = $request->query('is_filter');

        $query = CategoryAttribute::with('category')->withCount('values');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($type) {
            $query->where('type', $type);
        }
        if ($isFilter !== null && $isFilter !== '') {
            $query->where('is_filter', (bool) $isFilter);
        }

        $attributes = $query->orderBy('sort_order')->paginate(20)->withQueryString();
        $categories = Category::orderBy('name_ar')->get();
        $types = AttributeInputType::cases();

        $selectedCategory = $categoryId ? Category::find($categoryId) : null;
        $effectiveAttributes = $selectedCategory ? $selectedCategory->effectiveAttributes() : null;

        return view('admin.taxonomy.attributes.index', compact('attributes', 'categories', 'types', 'categoryId', 'type', 'isFilter', 'selectedCategory', 'effectiveAttributes'));
    }

    public function attributesCreate(): View
    {
        $categories = Category::orderBy('name_ar')->get();
        $types = AttributeInputType::cases();

        return view('admin.taxonomy.attributes.create', compact('categories', 'types'));
    }

    public function attributesStore(Request $request): RedirectResponse
    {
        $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'spec_group_en' => ['nullable', 'string', 'max:100'],
            'spec_group_ar' => ['nullable', 'string', 'max:100'],
            'spec_group_order' => ['nullable', 'integer', 'min:0'],
            'type' => ['required', 'string', 'in:text,number,select,multi_select,boolean,range,measurement,date'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_required' => ['nullable', 'boolean'],
            'requirement_level' => ['nullable', 'string', 'in:required,recommended,optional'],
            'help_text_en' => ['nullable', 'string', 'max:255'],
            'help_text_ar' => ['nullable', 'string', 'max:255'],
            'is_variant_option' => ['nullable', 'boolean'],
            'is_filter' => ['nullable', 'boolean'],
            'filter_type' => ['nullable', 'string', 'in:checkbox,radio,range_slider,boolean_pill'],
            'filter_order' => ['nullable', 'integer', 'min:0'],
            'is_searchable' => ['nullable', 'boolean'],
            'is_displayable' => ['nullable', 'boolean'],
            'is_merchant_editable' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'validation_rules' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'options_raw' => ['nullable', 'string'],
        ]);

        $options = null;
        if ($request->filled('options_raw')) {
            $raw = trim($request->input('options_raw'));
            // Support JSON array or line-by-line: value|label_ar|label_en
            if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
                $options = json_decode($raw, true);
            } else {
                $lines = array_filter(array_map('trim', explode("\n", $raw)));
                $options = [];
                foreach ($lines as $line) {
                    $parts = array_map('trim', explode('|', $line));
                    $val = $parts[0] ?? '';
                    $ar = $parts[1] ?? $val;
                    $en = $parts[2] ?? $val;
                    $options[] = [
                        'value' => $val,
                        'label_ar' => $ar,
                        'label_en' => $en,
                    ];
                }
            }
        }

        $requirementLevel = $request->input('requirement_level', $request->boolean('is_required') ? 'required' : 'optional');

        CategoryAttribute::create([
            'category_id' => (int) $request->input('category_id'),
            'code' => $request->input('code'),
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'spec_group_en' => $request->input('spec_group_en'),
            'spec_group_ar' => $request->input('spec_group_ar'),
            'spec_group_order' => (int) $request->input('spec_group_order', 0),
            'type' => AttributeInputType::from($request->input('type')),
            'unit' => $request->input('unit'),
            'is_required' => $requirementLevel === 'required' || $request->boolean('is_required'),
            'requirement_level' => $request->boolean('is_required') ? 'required' : $requirementLevel,
            'help_text_en' => $request->input('help_text_en'),
            'help_text_ar' => $request->input('help_text_ar'),
            'is_variant_option' => $request->boolean('is_variant_option'),
            'is_filter' => $request->boolean('is_filter', true),
            'filter_type' => $request->input('filter_type', 'checkbox'),
            'filter_order' => (int) $request->input('filter_order', 0),
            'is_searchable' => $request->boolean('is_searchable', true),
            'is_displayable' => $request->boolean('is_displayable', true),
            'is_merchant_editable' => $request->boolean('is_merchant_editable', true),
            'is_active' => $request->boolean('is_active', true),
            'default_value' => $request->input('default_value'),
            'validation_rules' => $request->input('validation_rules'),
            'options_json' => $options,
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return localized_redirect('admin.taxonomy.attributes.index')
            ->with('success', __('تم إنشاء الخاصية بنجاح وإضافتها للتصنيف.'));
    }

    public function attributesEdit(CategoryAttribute $attribute): View
    {
        $categories = Category::orderBy('name_ar')->get();
        $types = AttributeInputType::cases();

        return view('admin.taxonomy.attributes.edit', compact('attribute', 'categories', 'types'));
    }

    public function attributesUpdate(Request $request, CategoryAttribute $attribute): RedirectResponse
    {
        $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'spec_group_en' => ['nullable', 'string', 'max:100'],
            'spec_group_ar' => ['nullable', 'string', 'max:100'],
            'spec_group_order' => ['nullable', 'integer', 'min:0'],
            'type' => ['required', 'string', 'in:text,number,select,multi_select,boolean,range,measurement,date'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_required' => ['nullable', 'boolean'],
            'requirement_level' => ['nullable', 'string', 'in:required,recommended,optional'],
            'help_text_en' => ['nullable', 'string', 'max:255'],
            'help_text_ar' => ['nullable', 'string', 'max:255'],
            'is_variant_option' => ['nullable', 'boolean'],
            'is_filter' => ['nullable', 'boolean'],
            'filter_type' => ['nullable', 'string', 'in:checkbox,radio,range_slider,boolean_pill'],
            'filter_order' => ['nullable', 'integer', 'min:0'],
            'is_searchable' => ['nullable', 'boolean'],
            'is_displayable' => ['nullable', 'boolean'],
            'is_merchant_editable' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'validation_rules' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'options_raw' => ['nullable', 'string'],
        ]);

        $options = null;
        if ($request->filled('options_raw')) {
            $raw = trim($request->input('options_raw'));
            if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
                $options = json_decode($raw, true);
            } else {
                $lines = array_filter(array_map('trim', explode("\n", $raw)));
                $options = [];
                foreach ($lines as $line) {
                    $parts = array_map('trim', explode('|', $line));
                    $val = $parts[0] ?? '';
                    $ar = $parts[1] ?? $val;
                    $en = $parts[2] ?? $val;
                    $options[] = [
                        'value' => $val,
                        'label_ar' => $ar,
                        'label_en' => $en,
                    ];
                }
            }
        }

        $requirementLevel = $request->input('requirement_level', $request->boolean('is_required') ? 'required' : 'optional');

        $attribute->update([
            'category_id' => (int) $request->input('category_id'),
            'code' => $request->input('code'),
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'spec_group_en' => $request->input('spec_group_en'),
            'spec_group_ar' => $request->input('spec_group_ar'),
            'spec_group_order' => (int) $request->input('spec_group_order', 0),
            'type' => AttributeInputType::from($request->input('type')),
            'unit' => $request->input('unit'),
            'is_required' => $requirementLevel === 'required' || $request->boolean('is_required'),
            'requirement_level' => $request->boolean('is_required') ? 'required' : $requirementLevel,
            'help_text_en' => $request->input('help_text_en'),
            'help_text_ar' => $request->input('help_text_ar'),
            'is_variant_option' => $request->boolean('is_variant_option'),
            'is_filter' => $request->boolean('is_filter'),
            'filter_type' => $request->input('filter_type', 'checkbox'),
            'filter_order' => (int) $request->input('filter_order', 0),
            'is_searchable' => $request->boolean('is_searchable'),
            'is_displayable' => $request->boolean('is_displayable'),
            'is_merchant_editable' => $request->boolean('is_merchant_editable'),
            'is_active' => $request->boolean('is_active', true),
            'default_value' => $request->input('default_value'),
            'validation_rules' => $request->input('validation_rules'),
            'options_json' => $options,
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return localized_redirect('admin.taxonomy.attributes.index')
            ->with('success', __('تم تحديث بيانات الخاصية بنجاح.'));
    }

    public function attributesDestroy(CategoryAttribute $attribute): RedirectResponse
    {
        $attribute->values()->delete();
        $attribute->delete();

        return localized_redirect('admin.taxonomy.attributes.index')
            ->with('success', __('تم حذف الخاصية وقيمها بنجاح.'));
    }

    /**
     * Clone specification template attributes from one category to another.
     */
    public function attributesCloneTemplate(Request $request): RedirectResponse
    {
        $request->validate([
            'source_category_id' => ['required', 'integer', 'exists:categories,id'],
            'target_category_id' => ['required', 'integer', 'exists:categories,id', 'different:source_category_id'],
        ]);

        $source = Category::findOrFail((int) $request->input('source_category_id'));
        $target = Category::findOrFail((int) $request->input('target_category_id'));

        $cloned = app(CategorySpecificationService::class)
            ->cloneTemplate($source, $target);

        return localized_redirect('admin.taxonomy.attributes.index', ['category_id' => $target->id])
            ->with('success', app()->getLocale() === 'ar'
                ? "تم نسخ {$cloned} مواصفة بنجاح من {$source->name} إلى {$target->name}."
                : "Cloned {$cloned} specification attributes from {$source->name} to {$target->name}.");
    }

    /**
     * Audit products for missing or incomplete category specifications.
     */
    public function specificationAudit(Request $request): View
    {
        $categoryId = $request->query('category_id');
        $categories = Category::orderBy('name_ar')->get();

        $products = Product::query()
            ->with(['brand', 'primaryCategory', 'attributeValues'])
            ->when($categoryId, fn ($q) => $q->where('primary_category_id', (int) $categoryId))
            ->latest('id')
            ->take(100)
            ->get();

        $specService = app(CategorySpecificationService::class);
        $auditRows = $products->map(function ($product) use ($specService): array {
            return [
                'product' => $product,
                'completeness' => $specService->calculateCompleteness($product),
            ];
        })->sortBy(fn (array $row): int => $row['completeness']['score'])->values();

        return view('admin.taxonomy.attributes.audit', compact('auditRows', 'categories', 'categoryId'));
    }
}
