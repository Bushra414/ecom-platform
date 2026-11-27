<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Database\Seeder;

class TaxonomyEnhancementReconciliationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure root & group categories are non-assignable
        Category::whereNull('parent_id')
            ->whereHas('children')
            ->update(['is_assignable' => false]);

        // 2. Ensure canonical leaf categories are active, assignable, and visible
        Category::whereIn('slug', [
            'smartphones',
            'accessories',
            'audio-headphones',
            'laptops-computers',
            'gaming-consoles',
            'televisions',
            'washing-machines',
            'refrigerators',
            'air-conditioners',
            'kitchen-appliances',
            'mens-clothing',
            'womens-clothing',
        ])->update([
            'is_active' => true,
            'is_assignable' => true,
            'is_nav_visible' => true,
        ]);

        // 3. Deactivate redundant/pointless intermediate and duplicate categories
        Category::whereIn('slug', [
            'televisions-video',
            'smart-tvs',
            'major-appliances',
            'large-appliances',
            'computers-computing',
            'gaming',
        ])->update([
            'is_active' => false,
            'is_assignable' => false,
            'is_nav_visible' => false,
        ]);

        // Ensure home-appliances direct parentage for the 5 subcategories
        $homeAppliances = Category::where('slug', 'home-appliances')->first();
        if ($homeAppliances) {
            Category::whereIn('slug', [
                'televisions',
                'refrigerators',
                'washing-machines',
                'air-conditioners',
                'kitchen-appliances',
            ])->update(['parent_id' => $homeAppliances->id]);
        }

        // Ensure electronics direct parentage for laptops and gaming
        $electronics = Category::where('slug', 'electronics')->first();
        if ($electronics) {
            Category::whereIn('slug', [
                'laptops-computers',
                'gaming-consoles',
            ])->update(['parent_id' => $electronics->id]);
        }

        // 4. Reconcile products from redundant TV categories to 'televisions'
        $televisions = Category::where('slug', 'televisions')->first();
        $smartTvs = Category::where('slug', 'smart-tvs')->first();
        $tvVideo = Category::where('slug', 'televisions-video')->first();

        if ($televisions) {
            if ($smartTvs) {
                Product::where('primary_category_id', $smartTvs->id)
                    ->update(['primary_category_id' => $televisions->id]);
            }
            if ($tvVideo) {
                Product::where('primary_category_id', $tvVideo->id)
                    ->update(['primary_category_id' => $televisions->id]);
            }
        }

        // 5. Reconcile products from 'large-appliances' and 'major-appliances' to specific leaf categories
        $washers = Category::where('slug', 'washing-machines')->first();
        $fridges = Category::where('slug', 'refrigerators')->first();
        $acs = Category::where('slug', 'air-conditioners')->first();
        $kitchen = Category::where('slug', 'kitchen-appliances')->first();

        $redundantApplianceCategoryIds = Category::whereIn('slug', ['large-appliances', 'major-appliances'])
            ->pluck('id')
            ->toArray();

        if (! empty($redundantApplianceCategoryIds)) {
            $applProducts = Product::whereIn('primary_category_id', $redundantApplianceCategoryIds)->get();
            foreach ($applProducts as $prod) {
                $name = strtolower($prod->name_en.' '.$prod->name_ar);
                if (str_contains($name, 'wash') || str_contains($name, 'غسال') || str_contains($name, 'dryer')) {
                    $prod->update(['primary_category_id' => $washers?->id ?? $homeAppliances?->id]);
                } elseif (str_contains($name, 'refrigerator') || str_contains($name, 'fridge') || str_contains($name, 'ثلاج') || str_contains($name, 'freezer')) {
                    $prod->update(['primary_category_id' => $fridges?->id ?? $homeAppliances?->id]);
                } elseif (str_contains($name, 'air conditioner') || str_contains($name, 'تكييف') || str_contains($name, 'conditioner')) {
                    $prod->update(['primary_category_id' => $acs?->id ?? $homeAppliances?->id]);
                } elseif (str_contains($name, 'microwave') || str_contains($name, 'ميكروويف') || str_contains($name, 'fryer') || str_contains($name, 'coffee') || str_contains($name, 'blender')) {
                    $prod->update(['primary_category_id' => $kitchen?->id ?? $homeAppliances?->id]);
                } else {
                    $prod->update(['primary_category_id' => $kitchen?->id ?? $homeAppliances?->id]);
                }
            }
        }

        // 6. Reconcile any products assigned to parent group 'mobile-phones' to 'smartphones'
        $mobileGroup = Category::where('slug', 'mobile-phones')->first();
        $smartphones = Category::where('slug', 'smartphones')->first();

        if ($mobileGroup && $smartphones) {
            Product::where('primary_category_id', $mobileGroup->id)
                ->update(['primary_category_id' => $smartphones->id]);
        }

        // 4. Ensure all stores have explicit category_scope
        Store::whereNull('category_scope')
            ->orWhere('category_scope', '')
            ->update(['category_scope' => 'preset']);

        // 5. Ensure all store type category pivots have include_descendants = true
        $storeTypes = StoreType::with('categories')->get();
        foreach ($storeTypes as $st) {
            foreach ($st->categories as $cat) {
                if ($cat->pivot->include_descendants === null) {
                    $st->categories()->updateExistingPivot($cat->id, ['include_descendants' => true]);
                }
            }
        }

        // 6. Ensure canonical products have baseline specifications
        $storageAttr = CategoryAttribute::where('code', 'storage')->first();
        $ramAttr = CategoryAttribute::where('code', 'ram')->first();
        $osAttr = CategoryAttribute::where('code', 'operating_system')->first();

        if ($smartphones) {
            $smartphoneProducts = Product::where('primary_category_id', $smartphones->id)->get();
            foreach ($smartphoneProducts as $sp) {
                if ($storageAttr && ! ProductAttributeValue::where('product_id', $sp->id)->where('category_attribute_id', $storageAttr->id)->exists()) {
                    ProductAttributeValue::create([
                        'product_id' => $sp->id,
                        'category_attribute_id' => $storageAttr->id,
                        'value_text_en' => '256GB',
                        'value_text_ar' => '256 جيجابايت',
                    ]);
                }
                if ($ramAttr && ! ProductAttributeValue::where('product_id', $sp->id)->where('category_attribute_id', $ramAttr->id)->exists()) {
                    ProductAttributeValue::create([
                        'product_id' => $sp->id,
                        'category_attribute_id' => $ramAttr->id,
                        'value_text_en' => '8GB',
                        'value_text_ar' => '8 جيجابايت',
                    ]);
                }
                if ($osAttr && ! ProductAttributeValue::where('product_id', $sp->id)->where('category_attribute_id', $osAttr->id)->exists()) {
                    ProductAttributeValue::create([
                        'product_id' => $sp->id,
                        'category_attribute_id' => $osAttr->id,
                        'value_text_en' => str_contains(strtolower($sp->name_en), 'iphone') ? 'iOS' : 'Android',
                        'value_text_ar' => str_contains(strtolower($sp->name_en), 'iphone') ? 'iOS' : 'أندرويد',
                    ]);
                }
            }
        }
    }
}
