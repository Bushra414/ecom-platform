<?php

namespace Database\Seeders;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Orders\Models\PlatformCommissionConfig;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StoreTypeAndCategoryAttributeSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Global Commission Config (5%)
        PlatformCommissionConfig::firstOrCreate(
            ['scope_type' => 'global', 'scope_id' => null],
            [
                'percentage_rate' => 5.00,
                'fixed_fee' => 0.00,
                'is_active' => true,
            ]
        );

        // 2. Store Types (Non-Grocery Retail)
        $appliancesType = StoreType::firstOrCreate(
            ['slug' => 'appliances-electronics'],
            [
                'public_id' => (string) Str::ulid(),
                'name_ar' => 'أجهزة منزلية وإلكترونيات',
                'name_en' => 'Home Appliances & Electronics',
                'description_ar' => 'الشاشات، الغسالات، الثلاجات، أجهزة التكييف، والأجهزة المنزلية الكبيرة والصغيرة.',
                'description_en' => 'Televisions, washing machines, refrigerators, air conditioners, and major home appliances.',
                'icon' => 'tv',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $mobilesType = StoreType::firstOrCreate(
            ['slug' => 'mobiles-computers'],
            [
                'public_id' => (string) Str::ulid(),
                'name_ar' => 'موبايلات وحواسيب',
                'name_en' => 'Mobiles & Computers',
                'description_ar' => 'الهواتف الذكية، أجهزة الكمبيوتر، التابلت، اللابتوب، والإكسسوارات التقنية.',
                'description_en' => 'Smartphones, laptops, desktop computers, tablets, and mobile gadgets.',
                'icon' => 'device-phone-mobile',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        $clothingType = StoreType::firstOrCreate(
            ['slug' => 'fashion-boutique'],
            [
                'public_id' => (string) Str::ulid(),
                'name_ar' => 'أزياء وملابس وأحذية',
                'name_en' => 'Clothing, Fashion & Shoes',
                'description_ar' => 'الملابس، الأحذية، الحقائب، والموضة الرجالية والنسائية.',
                'description_en' => 'Apparel, shoes, bags, menswear, womenswear, and fashion accessories.',
                'icon' => 'sparkles',
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        $homeType = StoreType::firstOrCreate(
            ['slug' => 'home-furniture'],
            [
                'public_id' => (string) Str::ulid(),
                'name_ar' => 'أثاث وديكور منزلي',
                'name_en' => 'Home Living & Furniture',
                'description_ar' => 'المفروشات، الأثاث، الديكورات، ومستلزمات المطبخ والمعيشة.',
                'description_en' => 'Living room furniture, bedroom sets, kitchenware, and modern home decor.',
                'icon' => 'home',
                'is_active' => true,
                'sort_order' => 4,
            ]
        );

        $beautyType = StoreType::firstOrCreate(
            ['slug' => 'beauty-fragrance'],
            [
                'public_id' => (string) Str::ulid(),
                'name_ar' => 'عطور ومستحضرات تجميل',
                'name_en' => 'Beauty & Fragrances',
                'description_ar' => 'العطور الأصلية، منتجات العناية بالبشرة، وأدوات التجميل والعناية الشخصية.',
                'description_en' => 'Authentic perfumes, skincare products, cosmetics, and personal grooming.',
                'icon' => 'heart',
                'is_active' => true,
                'sort_order' => 5,
            ]
        );

        // 3. Root Categories & Subcategories
        // Home Appliances (Root)
        $appliancesCat = Category::firstOrCreate(
            ['slug' => 'home-appliances'],
            [
                'parent_id' => null,
                'name_ar' => 'الأجهزة المنزلية',
                'name_en' => 'Home Appliances',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $tvSubcat = Category::firstOrCreate(
            ['slug' => 'televisions'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'شاشات وتلفزيونات',
                'name_en' => 'Televisions & Home Theaters',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $washersSubcat = Category::firstOrCreate(
            ['slug' => 'washing-machines'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'غسالات ملابس',
                'name_en' => 'Washing Machines',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        $refrigeratorsSubcat = Category::firstOrCreate(
            ['slug' => 'refrigerators'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'ثلاجات وديب فريزر',
                'name_en' => 'Refrigerators & Freezers',
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        $airConditionersSubcat = Category::firstOrCreate(
            ['slug' => 'air-conditioners'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'تكييفات وأجهزة تبريد',
                'name_en' => 'Air Conditioners',
                'is_active' => true,
                'sort_order' => 4,
            ]
        );

        // Electronics & Mobiles (Root)
        $electronicsCat = Category::firstOrCreate(
            ['slug' => 'electronics'],
            [
                'parent_id' => null,
                'name_ar' => 'إلكترونيات وحواسيب',
                'name_en' => 'Electronics & Computers',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        $smartphonesSubcat = Category::firstOrCreate(
            ['slug' => 'smartphones'],
            [
                'parent_id' => $electronicsCat->id,
                'name_ar' => 'هواتف ذكية',
                'name_en' => 'Smartphones',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $laptopsSubcat = Category::firstOrCreate(
            ['slug' => 'laptops-computers'],
            [
                'parent_id' => $electronicsCat->id,
                'name_ar' => 'لابتوب وحواسيب',
                'name_en' => 'Laptops & Computers',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        // Fashion (Root)
        $fashionCat = Category::firstOrCreate(
            ['slug' => 'fashion-clothing'],
            [
                'parent_id' => null,
                'name_ar' => 'أزياء وملابس',
                'name_en' => 'Fashion & Apparel',
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        // 4. Associate Permitted Categories to Store Types (Many-to-Many)
        $appliancesType->categories()->syncWithoutDetaching([$appliancesCat->id, $tvSubcat->id, $washersSubcat->id, $refrigeratorsSubcat->id, $airConditionersSubcat->id]);
        $mobilesType->categories()->syncWithoutDetaching([$electronicsCat->id, $smartphonesSubcat->id, $laptopsSubcat->id]);
        $clothingType->categories()->syncWithoutDetaching([$fashionCat->id]);

        // 5. Rich Attributes for Televisions
        CategoryAttribute::firstOrCreate(
            ['category_id' => $tvSubcat->id, 'code' => 'screen_size'],
            [
                'name_ar' => 'حجم الشاشة (بوصة)',
                'name_en' => 'Screen Size',
                'type' => AttributeInputType::Measurement,
                'unit' => 'inch',
                'is_required' => true,
                'is_variant_option' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 1,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => '32', 'label_ar' => '32 بوصة', 'label_en' => '32 Inch'],
                    ['value' => '43', 'label_ar' => '43 بوصة', 'label_en' => '43 Inch'],
                    ['value' => '50', 'label_ar' => '50 بوصة', 'label_en' => '50 Inch'],
                    ['value' => '55', 'label_ar' => '55 بوصة', 'label_en' => '55 Inch'],
                    ['value' => '65', 'label_ar' => '65 بوصة', 'label_en' => '65 Inch'],
                    ['value' => '75', 'label_ar' => '75 بوصة', 'label_en' => '75 Inch'],
                    ['value' => '85', 'label_ar' => '85 بوصة فما فوق', 'label_en' => '85 Inch & Up'],
                ],
                'sort_order' => 1,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $tvSubcat->id, 'code' => 'resolution'],
            [
                'name_ar' => 'دقة الشاشة (Resolution)',
                'name_en' => 'Resolution',
                'type' => AttributeInputType::Select,
                'is_required' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 2,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => 'HD', 'label_ar' => 'HD (720p)', 'label_en' => 'HD'],
                    ['value' => 'FHD', 'label_ar' => 'Full HD (1080p)', 'label_en' => 'Full HD'],
                    ['value' => '4K UHD', 'label_ar' => '4K Ultra HD', 'label_en' => '4K Ultra HD'],
                    ['value' => '8K UHD', 'label_ar' => '8K Ultra HD', 'label_en' => '8K Ultra HD'],
                ],
                'sort_order' => 2,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $tvSubcat->id, 'code' => 'display_tech'],
            [
                'name_ar' => 'تكنولوجيا الشاشة',
                'name_en' => 'Display Technology',
                'type' => AttributeInputType::Select,
                'is_required' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 3,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => 'LED', 'label_ar' => 'LED', 'label_en' => 'LED'],
                    ['value' => 'QLED', 'label_ar' => 'QLED', 'label_en' => 'QLED'],
                    ['value' => 'OLED', 'label_ar' => 'OLED', 'label_en' => 'OLED'],
                    ['value' => 'Neo QLED', 'label_ar' => 'Neo QLED', 'label_en' => 'Neo QLED'],
                ],
                'sort_order' => 3,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $tvSubcat->id, 'code' => 'smart_tv'],
            [
                'name_ar' => 'شاشة ذكية (Smart TV)',
                'name_en' => 'Smart TV',
                'type' => AttributeInputType::Boolean,
                'is_required' => true,
                'is_filter' => true,
                'filter_type' => 'boolean_pill',
                'filter_order' => 4,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'default_value' => '1',
                'sort_order' => 4,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $tvSubcat->id, 'code' => 'refresh_rate'],
            [
                'name_ar' => 'معدل التحديث',
                'name_en' => 'Refresh Rate',
                'type' => AttributeInputType::Measurement,
                'unit' => 'Hz',
                'is_required' => false,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 5,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => '60', 'label_ar' => '60 هرتز', 'label_en' => '60Hz'],
                    ['value' => '120', 'label_ar' => '120 هرتز', 'label_en' => '120Hz'],
                    ['value' => '144', 'label_ar' => '144 هرتز', 'label_en' => '144Hz'],
                ],
                'sort_order' => 5,
            ]
        );

        // 6. Rich Attributes for Washing Machines
        CategoryAttribute::firstOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'capacity'],
            [
                'name_ar' => 'سعة الغسيل (كجم)',
                'name_en' => 'Washing Capacity',
                'type' => AttributeInputType::Measurement,
                'unit' => 'kg',
                'is_required' => true,
                'is_variant_option' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 1,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => '7', 'label_ar' => '7 كجم', 'label_en' => '7 kg'],
                    ['value' => '8', 'label_ar' => '8 كجم', 'label_en' => '8 kg'],
                    ['value' => '9', 'label_ar' => '9 كجم', 'label_en' => '9 kg'],
                    ['value' => '10', 'label_ar' => '10 كجم', 'label_en' => '10 kg'],
                    ['value' => '12', 'label_ar' => '12 كجم فما فوق', 'label_en' => '12 kg & Up'],
                ],
                'sort_order' => 1,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'loading_type'],
            [
                'name_ar' => 'نوع التحميل',
                'name_en' => 'Loading Type',
                'type' => AttributeInputType::Select,
                'is_required' => true,
                'is_filter' => true,
                'filter_type' => 'radio',
                'filter_order' => 2,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => 'front_load', 'label_ar' => 'تحميل أمامي (Front Load)', 'label_en' => 'Front Load'],
                    ['value' => 'top_load', 'label_ar' => 'تحميل علوي (Top Load)', 'label_en' => 'Top Load'],
                ],
                'sort_order' => 2,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'spin_speed'],
            [
                'name_ar' => 'سرعة الدوران (لفة/دقيقة)',
                'name_en' => 'Spin Speed',
                'type' => AttributeInputType::Measurement,
                'unit' => 'RPM',
                'is_required' => false,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 3,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => '800', 'label_ar' => '800 لفة/دقيقة', 'label_en' => '800 RPM'],
                    ['value' => '1000', 'label_ar' => '1000 لفة/دقيقة', 'label_en' => '1000 RPM'],
                    ['value' => '1200', 'label_ar' => '1200 لفة/دقيقة', 'label_en' => '1200 RPM'],
                    ['value' => '1400', 'label_ar' => '1400 لفة/دقيقة', 'label_en' => '1400 RPM'],
                ],
                'sort_order' => 3,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'inverter_tech'],
            [
                'name_ar' => 'موتور إنفرتر موفر للطاقة',
                'name_en' => 'Inverter Motor',
                'type' => AttributeInputType::Boolean,
                'is_required' => false,
                'is_filter' => true,
                'filter_type' => 'boolean_pill',
                'filter_order' => 4,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'sort_order' => 4,
            ]
        );

        // 7. Rich Attributes for Refrigerators
        CategoryAttribute::firstOrCreate(
            ['category_id' => $refrigeratorsSubcat->id, 'code' => 'total_capacity'],
            [
                'name_ar' => 'السعة باللتر',
                'name_en' => 'Total Capacity (Liters)',
                'type' => AttributeInputType::Measurement,
                'unit' => 'Liters',
                'is_required' => true,
                'is_filter' => true,
                'filter_type' => 'range_slider',
                'filter_order' => 1,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'sort_order' => 1,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $refrigeratorsSubcat->id, 'code' => 'refrigerator_type'],
            [
                'name_ar' => 'شكل وتصميم الثلاجة',
                'name_en' => 'Refrigerator Style',
                'type' => AttributeInputType::Select,
                'is_required' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 2,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => 'top_mount', 'label_ar' => 'فريزر علوي (Top Freezer)', 'label_en' => 'Top Mount Freezer'],
                    ['value' => 'bottom_mount', 'label_ar' => 'فريزر سفلي (Bottom Freezer)', 'label_en' => 'Bottom Mount Freezer'],
                    ['value' => 'side_by_side', 'label_ar' => 'دولابي (Side-by-Side)', 'label_en' => 'Side-by-Side'],
                    ['value' => 'french_door', 'label_ar' => 'باب فرنسي (French Door)', 'label_en' => 'French Door'],
                ],
                'sort_order' => 2,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $refrigeratorsSubcat->id, 'code' => 'inverter_tech'],
            [
                'name_ar' => 'تكنولوجيا الديجيتال إنفرتر',
                'name_en' => 'Digital Inverter',
                'type' => AttributeInputType::Boolean,
                'is_required' => false,
                'is_filter' => true,
                'filter_type' => 'boolean_pill',
                'filter_order' => 3,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'sort_order' => 3,
            ]
        );

        // 8. Dynamic Attributes for Smartphones
        CategoryAttribute::firstOrCreate(
            ['category_id' => $smartphonesSubcat->id, 'code' => 'storage'],
            [
                'name_ar' => 'سعة التخزين الداخلي',
                'name_en' => 'Storage Capacity',
                'type' => AttributeInputType::Select,
                'is_required' => true,
                'is_variant_option' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 1,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => '128GB', 'label_ar' => '128 جيجابايت', 'label_en' => '128GB'],
                    ['value' => '256GB', 'label_ar' => '256 جيجابايت', 'label_en' => '256GB'],
                    ['value' => '512GB', 'label_ar' => '512 جيجابايت', 'label_en' => '512GB'],
                    ['value' => '1TB', 'label_ar' => '1 تيرابايت', 'label_en' => '1TB'],
                ],
                'sort_order' => 1,
            ]
        );

        CategoryAttribute::firstOrCreate(
            ['category_id' => $smartphonesSubcat->id, 'code' => 'ram'],
            [
                'name_ar' => 'الذاكرة العشوائية (RAM)',
                'name_en' => 'RAM',
                'type' => AttributeInputType::Select,
                'is_required' => false,
                'is_variant_option' => true,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 2,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => '6GB', 'label_ar' => '6 جيجا', 'label_en' => '6GB'],
                    ['value' => '8GB', 'label_ar' => '8 جيجا', 'label_en' => '8GB'],
                    ['value' => '12GB', 'label_ar' => '12 جيجا', 'label_en' => '12GB'],
                    ['value' => '16GB', 'label_ar' => '16 جيجا', 'label_en' => '16GB'],
                ],
                'sort_order' => 2,
            ]
        );
    }
}
