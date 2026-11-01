<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryAndBrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Categories
        $electronicsId = DB::table('categories')->insertGetId([
            'parent_id' => null,
            'slug' => 'electronics',
            'name_ar' => 'الإلكترونيات والأجهزة الذكية',
            'name_en' => 'Electronics & Smart Devices',
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $phonesId = DB::table('categories')->insertGetId([
            'parent_id' => $electronicsId,
            'slug' => 'mobile-phones',
            'name_ar' => 'الهواتف المحمولة',
            'name_en' => 'Mobile Phones',
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $appliancesId = DB::table('categories')->insertGetId([
            'parent_id' => null,
            'slug' => 'home-appliances',
            'name_ar' => 'الأجهزة المنزلية والكهربائية',
            'name_en' => 'Home Appliances',
            'is_active' => true,
            'sort_order' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $accessoriesId = DB::table('categories')->insertGetId([
            'parent_id' => $electronicsId,
            'slug' => 'accessories',
            'name_ar' => 'إكسسوارات وشواحن',
            'name_en' => 'Accessories & Chargers',
            'is_active' => true,
            'sort_order' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Brands
        $samsungId = DB::table('brands')->insertGetId([
            'slug' => 'samsung',
            'name' => 'Samsung',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $appleId = DB::table('brands')->insertGetId([
            'slug' => 'apple',
            'name' => 'Apple',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $xiaomiId = DB::table('brands')->insertGetId([
            'slug' => 'xiaomi',
            'name' => 'Xiaomi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ankerId = DB::table('brands')->insertGetId([
            'slug' => 'anker',
            'name' => 'Anker',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Canonical Products
        // Samsung Galaxy A55 5G
        $galaxyProductId = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $samsungId,
            'primary_category_id' => $phonesId,
            'name_ar' => 'سامسونج جالاكسي A55 5G سعة 256 جيجابايت',
            'name_en' => 'Samsung Galaxy A55 5G 256GB',
            'model' => 'SM-A556E',
            'description_ar' => 'شاشة Super AMOLED مقاس 6.6 بوصة، معالج Exynos 1480، كاميرا ثلاثية بدقة 50 ميجابكسل، بطارية 5000 مللي أمبير.',
            'description_en' => '6.6-inch Super AMOLED 120Hz, Exynos 1480, 50MP triple camera, 5000mAh battery.',
            'catalog_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_categories')->insert([
            'product_id' => $galaxyProductId,
            'category_id' => $phonesId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_variants')->insert([
            'public_id' => (string) Str::ulid(),
            'product_id' => $galaxyProductId,
            'gtin' => '8806095384123',
            'option_signature' => 'color:awesome_navy|storage:256gb|ram:8gb',
            'canonical_sku' => 'SAM-A55-256-NVY',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // iPhone 15 Pro
        $iphoneProductId = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $appleId,
            'primary_category_id' => $phonesId,
            'name_ar' => 'آبل آيفون 15 برو سعة 128 جيجابايت تيتانيوم طبيعي',
            'name_en' => 'Apple iPhone 15 Pro 128GB Natural Titanium',
            'model' => 'A3102',
            'description_ar' => 'شريحة A17 Pro، تصميم من التيتانيوم الخفيف والقوي، زر الإجراءات الجديد، نظام كاميرات احترافي بدقة 48 ميجابكسل.',
            'description_en' => 'A17 Pro chip, lightweight titanium design, Action button, 48MP Pro camera system.',
            'catalog_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_categories')->insert([
            'product_id' => $iphoneProductId,
            'category_id' => $phonesId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_variants')->insert([
            'public_id' => (string) Str::ulid(),
            'product_id' => $iphoneProductId,
            'gtin' => '195949038291',
            'option_signature' => 'color:natural_titanium|storage:128gb',
            'canonical_sku' => 'APL-IP15P-128-NTI',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Anker Charger
        $ankerProductId = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $ankerId,
            'primary_category_id' => $accessoriesId,
            'name_ar' => 'شاحن أنكر 65W GaNPrime سريع 3 منافذ',
            'name_en' => 'Anker 735 Charger (GaNPrime 65W) 3 Ports',
            'model' => 'A2668',
            'description_ar' => 'شاحن جداري فائق السرعة بتقنية GaNPrime يدعم شحن ثلاثة أجهزة معاً بقوة إجمالية 65 واط.',
            'description_en' => 'High-speed wall charger powering 3 devices simultaneously with 65W max output.',
            'catalog_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_categories')->insert([
            'product_id' => $ankerProductId,
            'category_id' => $accessoriesId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_variants')->insert([
            'public_id' => (string) Str::ulid(),
            'product_id' => $ankerProductId,
            'gtin' => '194644098765',
            'option_signature' => 'color:black|ports:3',
            'canonical_sku' => 'ANK-735-65W-BLK',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
