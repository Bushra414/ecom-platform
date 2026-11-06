<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Stores\Models\StoreType;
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
            $storeType->categories()->sync((array) $request->input('category_ids'));
        }

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.taxonomy.store_types.index')
            ->with('success', __('تم إنشاء نوع المتجر بنجاح وتعيين التصنيفات التابعة له.'));
    }

    public function storeTypesEdit(StoreType $storeType): View
    {
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('sort_order')->get();
        $selectedCategoryIds = $storeType->categories()->pluck('categories.id')->toArray();

        return view('admin.taxonomy.store-types.edit', compact('storeType', 'categories', 'selectedCategoryIds'));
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

        $storeType->categories()->sync((array) $request->input('category_ids', []));

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.taxonomy.store_types.index')
            ->with('success', __('تم تحديث بيانات نوع المتجر والتصنيفات المسموح بها بنجاح.'));
    }

    public function storeTypesDestroy(StoreType $storeType): RedirectResponse
    {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if ($storeType->stores()->exists()) {
            return redirect()->back()
                ->with('error', __('لا يمكن حذف نوع المتجر لوجود متاجر مسجلة مرتبطة به.'));
        }

        $storeType->categories()->detach();
        $storeType->delete();

        return redirect()->route($lp.'admin.taxonomy.store_types.index')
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
        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->get();
        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.taxonomy.categories.create', compact('rootCategories', 'storeTypes'));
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
            'store_type_ids' => ['nullable', 'array'],
            'store_type_ids.*' => ['integer', 'exists:store_types,id'],
        ]);

        $slug = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : Str::slug($request->input('name_en') ?: $request->input('name_ar'));

        $category = Category::create([
            'parent_id' => $request->filled('parent_id') ? (int) $request->input('parent_id') : null,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'slug' => $slug,
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->has('store_type_ids')) {
            $category->storeTypes()->sync((array) $request->input('store_type_ids'));
        }

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.taxonomy.categories.index')
            ->with('success', __('تم إنشاء التصنيف بنجاح.'));
    }

    public function categoriesEdit(Category $category): View
    {
        $rootCategories = Category::whereNull('parent_id')->where('id', '!=', $category->id)->orderBy('sort_order')->get();
        $storeTypes = StoreType::where('is_active', true)->orderBy('sort_order')->get();
        $selectedStoreTypeIds = $category->storeTypes()->pluck('store_types.id')->toArray();

        return view('admin.taxonomy.categories.edit', compact('category', 'rootCategories', 'storeTypes', 'selectedStoreTypeIds'));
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
            'store_type_ids' => ['nullable', 'array'],
            'store_type_ids.*' => ['integer', 'exists:store_types,id'],
        ]);

        $slug = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : $category->slug;

        $category->update([
            'parent_id' => $request->filled('parent_id') ? (int) $request->input('parent_id') : null,
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'slug' => $slug,
            'sort_order' => (int) $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $category->storeTypes()->sync((array) $request->input('store_type_ids', []));

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.taxonomy.categories.index')
            ->with('success', __('تم تحديث بيانات التصنيف بنجاح.'));
    }

    public function categoriesDestroy(Category $category): RedirectResponse
    {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        if ($category->products()->exists()) {
            return redirect()->back()
                ->with('error', __('لا يمكن حذف التصنيف لوجود منتجات مسجلة تابعة له.'));
        }

        $category->children()->update(['parent_id' => null]);
        $category->storeTypes()->detach();
        $category->customAttributes()->delete();
        $category->delete();

        return redirect()->route($lp.'admin.taxonomy.categories.index')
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

        return view('admin.taxonomy.attributes.index', compact('attributes', 'categories', 'types', 'categoryId', 'type', 'isFilter'));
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
            'type' => ['required', 'string', 'in:text,number,select,multi_select,boolean,range,measurement,date'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_required' => ['nullable', 'boolean'],
            'is_variant_option' => ['nullable', 'boolean'],
            'is_filter' => ['nullable', 'boolean'],
            'filter_type' => ['nullable', 'string', 'in:checkbox,radio,range_slider,boolean_pill'],
            'filter_order' => ['nullable', 'integer', 'min:0'],
            'is_searchable' => ['nullable', 'boolean'],
            'is_displayable' => ['nullable', 'boolean'],
            'is_merchant_editable' => ['nullable', 'boolean'],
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

        CategoryAttribute::create([
            'category_id' => (int) $request->input('category_id'),
            'code' => $request->input('code'),
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'type' => AttributeInputType::from($request->input('type')),
            'unit' => $request->input('unit'),
            'is_required' => $request->boolean('is_required'),
            'is_variant_option' => $request->boolean('is_variant_option'),
            'is_filter' => $request->boolean('is_filter', true),
            'filter_type' => $request->input('filter_type', 'checkbox'),
            'filter_order' => (int) $request->input('filter_order', 0),
            'is_searchable' => $request->boolean('is_searchable', true),
            'is_displayable' => $request->boolean('is_displayable', true),
            'is_merchant_editable' => $request->boolean('is_merchant_editable', true),
            'default_value' => $request->input('default_value'),
            'validation_rules' => $request->input('validation_rules'),
            'options_json' => $options,
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.taxonomy.attributes.index')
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
            'type' => ['required', 'string', 'in:text,number,select,multi_select,boolean,range,measurement,date'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_required' => ['nullable', 'boolean'],
            'is_variant_option' => ['nullable', 'boolean'],
            'is_filter' => ['nullable', 'boolean'],
            'filter_type' => ['nullable', 'string', 'in:checkbox,radio,range_slider,boolean_pill'],
            'filter_order' => ['nullable', 'integer', 'min:0'],
            'is_searchable' => ['nullable', 'boolean'],
            'is_displayable' => ['nullable', 'boolean'],
            'is_merchant_editable' => ['nullable', 'boolean'],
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

        $attribute->update([
            'category_id' => (int) $request->input('category_id'),
            'code' => $request->input('code'),
            'name_ar' => $request->input('name_ar'),
            'name_en' => $request->input('name_en'),
            'type' => AttributeInputType::from($request->input('type')),
            'unit' => $request->input('unit'),
            'is_required' => $request->boolean('is_required'),
            'is_variant_option' => $request->boolean('is_variant_option'),
            'is_filter' => $request->boolean('is_filter'),
            'filter_type' => $request->input('filter_type', 'checkbox'),
            'filter_order' => (int) $request->input('filter_order', 0),
            'is_searchable' => $request->boolean('is_searchable'),
            'is_displayable' => $request->boolean('is_displayable'),
            'is_merchant_editable' => $request->boolean('is_merchant_editable'),
            'default_value' => $request->input('default_value'),
            'validation_rules' => $request->input('validation_rules'),
            'options_json' => $options,
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.taxonomy.attributes.index')
            ->with('success', __('تم تحديث بيانات الخاصية بنجاح.'));
    }

    public function attributesDestroy(CategoryAttribute $attribute): RedirectResponse
    {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        $attribute->values()->delete();
        $attribute->delete();

        return redirect()->route($lp.'admin.taxonomy.attributes.index')
            ->with('success', __('تم حذف الخاصية وقيمها بنجاح.'));
    }
}
