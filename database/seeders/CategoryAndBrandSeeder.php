<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategoryAndBrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Categories
        $electronics = Category::firstOrCreate(
            ['slug' => 'electronics'],
            [
                'parent_id' => null,
                'name_ar' => 'الإلكترونيات والأجهزة الذكية',
                'name_en' => 'Electronics & Smart Devices',
                'icon' => 'devices',
                'is_active' => true,
                'is_assignable' => false,
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $mobileGroup = Category::firstOrCreate(
            ['slug' => 'mobile-phones'],
            [
                'parent_id' => $electronics->id,
                'name_ar' => 'الهواتف المحمولة وملحقاتها',
                'name_en' => 'Mobile Phones & Accessories',
                'icon' => 'smartphone',
                'is_active' => true,
                'is_assignable' => false,
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $smartphones = Category::firstOrCreate(
            ['slug' => 'smartphones'],
            [
                'parent_id' => $mobileGroup->id,
                'name_ar' => 'هواتف ذكية',
                'name_en' => 'Smartphones',
                'icon' => 'smartphone',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $appliances = Category::firstOrCreate(
            ['slug' => 'home-appliances'],
            [
                'parent_id' => null,
                'name_ar' => 'الأجهزة المنزلية والكهربائية',
                'name_en' => 'Home Appliances',
                'icon' => 'tv',
                'is_active' => true,
                'is_assignable' => false,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        $accessories = Category::firstOrCreate(
            ['slug' => 'accessories'],
            [
                'parent_id' => $mobileGroup->id,
                'name_ar' => 'إكسسوارات وشواحن',
                'name_en' => 'Accessories & Chargers',
                'icon' => 'cable',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        $fashion = Category::firstOrCreate(
            ['slug' => 'fashion-clothing'],
            [
                'parent_id' => null,
                'name_ar' => 'أزياء وملابس وأحذية',
                'name_en' => 'Fashion & Apparel',
                'icon' => 'apparel',
                'is_active' => true,
                'is_assignable' => false,
                'is_nav_visible' => true,
                'sort_order' => 3,
            ]
        );

        Category::firstOrCreate(
            ['slug' => 'mens-clothing'],
            [
                'parent_id' => $fashion->id,
                'name_ar' => 'ملابس وأزياء رجالية',
                'name_en' => "Men's Clothing",
                'icon' => 'checkroom',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        Category::firstOrCreate(
            ['slug' => 'womens-clothing'],
            [
                'parent_id' => $fashion->id,
                'name_ar' => 'ملابس وأزياء نسائية',
                'name_en' => "Women's Clothing",
                'icon' => 'styler',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        Category::firstOrCreate(
            ['slug' => 'kids-clothing'],
            [
                'parent_id' => $fashion->id,
                'name_ar' => 'ملابس الأطفال',
                'name_en' => 'Kids Clothing',
                'icon' => 'child_care',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 3,
            ]
        );

        // Additional Marketplace Specialties & Root Categories
        $extraRootCategories = [
            ['slug' => 'computers-computing', 'name_ar' => 'الكمبيوتر واللابتوب', 'name_en' => 'Computers & Laptops', 'icon' => 'laptop_mac', 'sort_order' => 4],
            ['slug' => 'furniture-home-decor', 'name_ar' => 'الأثاث والديكور المنزلي', 'name_en' => 'Furniture & Home Decor', 'icon' => 'chair', 'sort_order' => 5],
            ['slug' => 'textiles-fabrics', 'name_ar' => 'الأقمشة والمنسوجات والمفروشات', 'name_en' => 'Textiles & Fabrics', 'icon' => 'texture', 'sort_order' => 6],
            ['slug' => 'automotive-parts', 'name_ar' => 'قطع غيار السيارات والإكسسوارات', 'name_en' => 'Automotive Parts & Accessories', 'icon' => 'directions_car', 'sort_order' => 7],
            ['slug' => 'books-literature', 'name_ar' => 'الكتب والمراجع الثقافية', 'name_en' => 'Books & Literature', 'icon' => 'menu_book', 'sort_order' => 8],
            ['slug' => 'stationery-office', 'name_ar' => 'الأدوات المكتبية والمدرسية', 'name_en' => 'Stationery & Office Supplies', 'icon' => 'edit_note', 'sort_order' => 9],
            ['slug' => 'crafts-jewelry-gifts', 'name_ar' => 'الحرف اليدوية والمجوهرات والهدايا', 'name_en' => 'Crafts, Jewelry & Gifts', 'icon' => 'diamond', 'sort_order' => 10],
            ['slug' => 'footwear-leather', 'name_ar' => 'الأحذية والمنتجات الجلدية', 'name_en' => 'Footwear & Leather Goods', 'icon' => 'hiking', 'sort_order' => 11],
            ['slug' => 'beauty-personal-care', 'name_ar' => 'التجميل والعطور والعناية الشخصية', 'name_en' => 'Beauty & Personal Care', 'icon' => 'spa', 'sort_order' => 12],
            ['slug' => 'tools-hardware', 'name_ar' => 'العدد والأدوات ومستلزمات الصيانة', 'name_en' => 'Tools & Hardware', 'icon' => 'construction', 'sort_order' => 13],
            ['slug' => 'sports-outdoors', 'name_ar' => 'الرياضة واللياقة والرحلات', 'name_en' => 'Sports & Outdoors', 'icon' => 'sports_soccer', 'sort_order' => 14],
            ['slug' => 'baby-toys', 'name_ar' => 'مستلزمات الأطفال والألعاب', 'name_en' => 'Baby Care & Toys', 'icon' => 'toys', 'sort_order' => 15],
        ];

        foreach ($extraRootCategories as $cat) {
            Category::firstOrCreate(
                ['slug' => $cat['slug']],
                [
                    'parent_id' => null,
                    'name_ar' => $cat['name_ar'],
                    'name_en' => $cat['name_en'],
                    'icon' => $cat['icon'],
                    'is_active' => true,
                    'is_assignable' => true,
                    'is_nav_visible' => true,
                    'sort_order' => $cat['sort_order'],
                ]
            );
        }

        // 2. Brands
        $samsung = Brand::firstOrCreate(['slug' => 'samsung'], ['name' => 'Samsung']);
        $apple = Brand::firstOrCreate(['slug' => 'apple'], ['name' => 'Apple']);
        $xiaomi = Brand::firstOrCreate(['slug' => 'xiaomi'], ['name' => 'Xiaomi']);
        $anker = Brand::firstOrCreate(['slug' => 'anker'], ['name' => 'Anker']);

        // 3. Canonical Products
        // Samsung Galaxy A55 5G
        $galaxyProduct = Product::firstOrCreate(
            ['model' => 'SM-A556E'],
            [
                'public_id' => (string) Str::ulid(),
                'brand_id' => $samsung->id,
                'primary_category_id' => $smartphones->id,
                'name_ar' => 'سامسونج جالاكسي A55 5G سعة 256 جيجابايت',
                'name_en' => 'Samsung Galaxy A55 5G 256GB',
                'description_ar' => 'شاشة Super AMOLED مقاس 6.6 بوصة، معالج Exynos 1480، كاميرا ثلاثية بدقة 50 ميجابكسل، بطارية 5000 مللي أمبير.',
                'description_en' => '6.6-inch Super AMOLED 120Hz, Exynos 1480, 50MP triple camera, 5000mAh battery.',
                'catalog_status' => 'active',
            ]
        );
        $galaxyProduct->categories()->syncWithoutDetaching([$smartphones->id]);

        ProductVariant::firstOrCreate(
            ['gtin' => '8806095384123'],
            [
                'public_id' => (string) Str::ulid(),
                'product_id' => $galaxyProduct->id,
                'option_signature' => 'color:awesome_navy|storage:256gb|ram:8gb',
                'canonical_sku' => 'SAM-A55-256-NVY',
                'status' => 'active',
            ]
        );

        // iPhone 15 Pro
        $iphoneProduct = Product::firstOrCreate(
            ['model' => 'A3102'],
            [
                'public_id' => (string) Str::ulid(),
                'brand_id' => $apple->id,
                'primary_category_id' => $smartphones->id,
                'name_ar' => 'آبل آيفون 15 برو سعة 128 جيجابايت تيتانيوم طبيعي',
                'name_en' => 'Apple iPhone 15 Pro 128GB Natural Titanium',
                'description_ar' => 'شريحة A17 Pro، تصميم من التيتانيوم الخفيف والقوي، زر الإجراءات الجديد، نظام كاميرات احترافي بدقة 48 ميجابكسل.',
                'description_en' => 'A17 Pro chip, lightweight titanium design, Action button, 48MP Pro camera system.',
                'catalog_status' => 'active',
            ]
        );
        $iphoneProduct->categories()->syncWithoutDetaching([$smartphones->id]);

        ProductVariant::firstOrCreate(
            ['gtin' => '195949038291'],
            [
                'public_id' => (string) Str::ulid(),
                'product_id' => $iphoneProduct->id,
                'option_signature' => 'color:natural_titanium|storage:128gb',
                'canonical_sku' => 'APL-IP15P-128-NTI',
                'status' => 'active',
            ]
        );

        // Anker Charger
        $ankerProduct = Product::firstOrCreate(
            ['model' => 'A2668'],
            [
                'public_id' => (string) Str::ulid(),
                'brand_id' => $anker->id,
                'primary_category_id' => $accessories->id,
                'name_ar' => 'شاحن أنكر 65W GaNPrime سريع 3 منافذ',
                'name_en' => 'Anker 735 Charger (GaNPrime 65W) 3 Ports',
                'description_ar' => 'شاحن جداري فائق السرعة بتقنية GaNPrime يدعم شحن ثلاثة أجهزة معاً بقوة إجمالية 65 واط.',
                'description_en' => 'High-speed wall charger powering 3 devices simultaneously with 65W max output.',
                'catalog_status' => 'active',
            ]
        );
        $ankerProduct->categories()->syncWithoutDetaching([$accessories->id]);

        ProductVariant::firstOrCreate(
            ['gtin' => '194644098765'],
            [
                'public_id' => (string) Str::ulid(),
                'product_id' => $ankerProduct->id,
                'option_signature' => 'color:black|ports:3',
                'canonical_sku' => 'ANK-735-65W-BLK',
                'status' => 'active',
            ]
        );
    }
}
