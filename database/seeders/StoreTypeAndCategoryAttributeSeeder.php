<?php

namespace Database\Seeders;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Orders\Models\PlatformCommissionConfig;
use App\Modules\Stores\Models\Store;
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
                'percentage_rate' => 10.00,
                'fixed_fee' => 0.00,
                'is_active' => true,
            ]
        );

        // 2. Commercial Store Types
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

        $gamingStoreType = StoreType::firstOrCreate(
            ['slug' => 'gaming-store'],
            [
                'public_id' => (string) Str::ulid(),
                'name_ar' => 'ألعاب وفيديو جيم',
                'name_en' => 'Gaming & Consoles',
                'description_ar' => 'أجهزة الألعاب، البلايستيشن، الإكس بوكس، أذرع التحكم، الألعاب، وإكسسوارات الجيمنج.',
                'description_en' => 'Gaming consoles, PlayStation, Xbox, controllers, games, and gaming gear.',
                'icon' => 'sports-esports',
                'is_active' => true,
                'sort_order' => 6,
            ]
        );

        // 3. Multi-Level Hierarchical Categories (Departments -> Groups -> Assignable Categories)

        // ==========================================
        // Department 1: Electronics & Smart Devices
        // ==========================================
        $electronicsCat = Category::updateOrCreate(
            ['slug' => 'electronics'],
            [
                'parent_id' => null,
                'name_ar' => 'الإلكترونيات والأجهزة الذكية',
                'name_en' => 'Electronics & Smart Devices',
                'description_ar' => 'عالم الإلكترونيات، الهواتف الذكية، أجهزة الكمبيوتر، الصوتيات وإكسسوارات التكنولوجيا.',
                'description_en' => 'Consumer electronics, smartphones, computing, audio, and gadgets.',
                'icon' => 'devices',
                'is_active' => true,
                'is_assignable' => false, // Broad department header
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        // Group: Mobiles & Accessories
        $mobilesGroup = Category::updateOrCreate(
            ['slug' => 'mobile-phones'],
            [
                'parent_id' => $electronicsCat->id,
                'name_ar' => 'الهواتف المحمولة وملحقاتها',
                'name_en' => 'Mobile Phones & Accessories',
                'description_ar' => 'أحدث الهواتف الذكية والشواحن والسماعات والإكسسوارات الأصلية.',
                'description_en' => 'Smartphones, phone cases, chargers, cables, and mobile accessories.',
                'icon' => 'smartphone',
                'is_active' => true,
                'is_assignable' => false, // Group category
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $smartphonesSubcat = Category::updateOrCreate(
            ['slug' => 'smartphones'],
            [
                'parent_id' => $mobilesGroup->id,
                'name_ar' => 'هواتف ذكية',
                'name_en' => 'Smartphones',
                'description_ar' => 'الهواتف الذكية الرائدة والمتوسطة من سامسونج، أبل، شاومي، وأوبو.',
                'description_en' => 'Flagship and mid-range smartphones from Apple, Samsung, Xiaomi, and more.',
                'icon' => 'smartphone',
                'is_active' => true,
                'is_assignable' => true, // Leaf product category
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $accessoriesSubcat = Category::updateOrCreate(
            ['slug' => 'accessories'],
            [
                'parent_id' => $mobilesGroup->id,
                'name_ar' => 'إكسسوارات وشواحن',
                'name_en' => 'Accessories & Chargers',
                'description_ar' => 'شواحن سريعة، كابلات، بنوك طاقة، وجرابات حماية لجميع الأجهزة.',
                'description_en' => 'Fast wall chargers, power banks, cables, adapters, and protective cases.',
                'icon' => 'cable',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        $audioSubcat = Category::updateOrCreate(
            ['slug' => 'audio-headphones'],
            [
                'parent_id' => $mobilesGroup->id,
                'name_ar' => 'صوتيات وسماعات',
                'name_en' => 'Audio & Headphones',
                'description_ar' => 'سماعات أذن لاسلكية، سماعات رأس محيطية، ومكبرات صوت محمولة.',
                'description_en' => 'Wireless earbuds, over-ear headphones, soundbars, and Bluetooth speakers.',
                'icon' => 'headphones',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 3,
            ]
        );

        $laptopsSubcat = Category::updateOrCreate(
            ['slug' => 'laptops-computers'],
            [
                'parent_id' => $electronicsCat->id,
                'name_ar' => 'لابتوب وحواسيب',
                'name_en' => 'Laptops & Computers',
                'description_ar' => 'أجهزة اللابتوب الدفترية والمكتبية ومحطات العمل المحمولة.',
                'description_en' => 'Notebooks, gaming laptops, ultrabooks, and workstations.',
                'icon' => 'laptop_mac',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        $gamingCat = Category::updateOrCreate(
            ['slug' => 'gaming-consoles'],
            [
                'parent_id' => $electronicsCat->id,
                'name_ar' => 'ألعاب وأجهزة تحكم',
                'name_en' => 'Gaming & Consoles',
                'description_ar' => 'بلايستيشن، إكس بوكس، نينتندو، وأذرع تحكم وسماعات الألعاب.',
                'description_en' => 'PlayStation, Xbox, Nintendo Switch, gaming controllers, and accessories.',
                'icon' => 'sports_esports',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 3,
            ]
        );

        // Deactivate redundant group categories
        Category::whereIn('slug', ['computers-computing', 'gaming'])->update([
            'is_active' => false,
            'is_assignable' => false,
            'is_nav_visible' => false,
        ]);

        // ==========================================
        // Department 2: Home Appliances
        // ==========================================
        $appliancesCat = Category::updateOrCreate(
            ['slug' => 'home-appliances'],
            [
                'parent_id' => null,
                'name_ar' => 'الأجهزة المنزلية والكهربائية',
                'name_en' => 'Home Appliances',
                'description_ar' => 'كل ما يلزم المنزل العصري من شاشات تلفزيون وغسالات وثلاجات وتكييفات وأجهزة مطبخ.',
                'description_en' => 'Modern household appliances, smart TVs, refrigerators, washers, and kitchen gear.',
                'icon' => 'tv',
                'is_active' => true,
                'is_assignable' => false, // Broad department header
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        // 5 Real, Distinct Customer-Facing Subcategories
        $tvSubcat = Category::updateOrCreate(
            ['slug' => 'televisions'],
            [
                'parent_id' => Category::where('slug', 'electronics')->value('id') ?? $appliancesCat->id,
                'name_ar' => 'شاشات وتلفزيونات ذكية',
                'name_en' => 'Televisions & Smart TVs',
                'description_ar' => 'شاشات 4K وOLED وQLED وتلفزيونات ذكية بجميع المقاسات من كبرى الشركات.',
                'description_en' => 'OLED, QLED, and 4K UHD smart televisions in all sizes.',
                'icon' => 'tv',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $refrigeratorsSubcat = Category::updateOrCreate(
            ['slug' => 'refrigerators'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'ثلاجات وديب فريزر',
                'name_en' => 'Refrigerators & Freezers',
                'description_ar' => 'ثلاجات نو فروست، دولابي، وديب فريزر رأسي وأفقي موفر للطاقة.',
                'description_en' => 'No-frost refrigerators, side-by-side, and upright deep freezers.',
                'icon' => 'kitchen',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        $washersSubcat = Category::updateOrCreate(
            ['slug' => 'washing-machines'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'غسالات ملابس ومجففات',
                'name_en' => 'Washing Machines & Dryers',
                'description_ar' => 'غسالات أوتوماتيك تحميل أمامي وعلوي ومجففات ملابس سريعة.',
                'description_en' => 'Front-load and top-load automatic washing machines and dryers.',
                'icon' => 'local_laundry_service',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 3,
            ]
        );

        $airConditionersSubcat = Category::updateOrCreate(
            ['slug' => 'air-conditioners'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'تكييفات وأجهزة تبريد',
                'name_en' => 'Air Conditioners',
                'description_ar' => 'أجهزة تكييف سبليت إنفرتر بارد وساخن بقدرات متعددة.',
                'description_en' => 'Split inverter air conditioners with smart cooling and heating.',
                'icon' => 'mode_fan',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 4,
            ]
        );

        $smallKitchenSubcat = Category::updateOrCreate(
            ['slug' => 'kitchen-appliances'],
            [
                'parent_id' => $appliancesCat->id,
                'name_ar' => 'أجهزة المطبخ',
                'name_en' => 'Kitchen Appliances',
                'description_ar' => 'قلايات هوائية، خلاطات، أجهزة ميكروويف، وماكينات صنع القهوة.',
                'description_en' => 'Air fryers, blenders, microwaves, and coffee makers.',
                'icon' => 'microwave',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 5,
            ]
        );

        // Deactivate & hide redundant intermediate groups and duplicate subcategories
        Category::whereIn('slug', [
            'televisions-video',
            'smart-tvs',
            'major-appliances',
            'large-appliances',
        ])->update([
            'is_active' => false,
            'is_nav_visible' => false,
            'is_assignable' => false,
        ]);

        // ==========================================
        // Department 3: Fashion & Apparel
        // ==========================================
        $fashionCat = Category::updateOrCreate(
            ['slug' => 'fashion-clothing'],
            [
                'parent_id' => null,
                'name_ar' => 'أزياء وملابس وأحذية',
                'name_en' => 'Fashion & Apparel',
                'description_ar' => 'أحدث خطوط الموضة والأزياء والملابس القطنية المصرية والأحذية والإكسسوارات.',
                'description_en' => 'Men and women apparel, Egyptian cotton collections, footwear, and accessories.',
                'icon' => 'checkroom',
                'is_active' => true,
                'is_assignable' => false, // Broad department header
                'is_nav_visible' => true,
                'sort_order' => 3,
            ]
        );

        $mensFashionSubcat = Category::updateOrCreate(
            ['slug' => 'mens-clothing'],
            [
                'parent_id' => $fashionCat->id,
                'name_ar' => 'ملابس وأزياء رجالية',
                'name_en' => "Men's Clothing",
                'description_ar' => 'قمصان، تيشرتات، بنطلونات، وبدل رجالية راقية.',
                'description_en' => "Men's shirts, polos, trousers, and tailored suits.",
                'icon' => 'man',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 1,
            ]
        );

        $womensFashionSubcat = Category::updateOrCreate(
            ['slug' => 'womens-clothing'],
            [
                'parent_id' => $fashionCat->id,
                'name_ar' => 'ملابس وأزياء نسائية',
                'name_en' => "Women's Clothing",
                'description_ar' => 'فساتين، بلوزات، أزياء محجبات، وعبايات عصرية.',
                'description_en' => "Women's dresses, blouses, abayas, and seasonal trends.",
                'icon' => 'woman',
                'is_active' => true,
                'is_assignable' => true,
                'is_nav_visible' => true,
                'sort_order' => 2,
            ]
        );

        // 4. Branch-Aware Store Type Presets
        // With branch awareness (include_descendants = true), permitting root/group permits all descendant leaves!
        $appliancesType->categories()->syncWithoutDetaching([
            $appliancesCat->id => ['include_descendants' => true],
        ]);

        $mobilesType->categories()->syncWithoutDetaching([
            $mobilesGroup->id => ['include_descendants' => true],
            $smartphonesSubcat->id => ['include_descendants' => false],
            $laptopsSubcat->id => ['include_descendants' => false],
        ]);

        $clothingType->categories()->syncWithoutDetaching([
            $fashionCat->id => ['include_descendants' => true],
        ]);

        $gamingStoreType->categories()->syncWithoutDetaching([
            $gamingCat->id => ['include_descendants' => false],
            $accessoriesSubcat->id => ['include_descendants' => false],
            $audioSubcat->id => ['include_descendants' => false],
        ]);

        // 5. Multi-Level Inherited Category Attributes

        // Root Level: Electronics & Smart Devices (Inherited by all electronic products)
        CategoryAttribute::updateOrCreate(
            ['category_id' => $electronicsCat->id, 'code' => 'warranty_duration'],
            [
                'name_ar' => 'مدة الضمان (بالشهور)',
                'name_en' => 'Warranty Duration (Months)',
                'type' => AttributeInputType::Number,
                'unit' => 'Months',
                'is_active' => true,
                'is_required' => false,
                'is_variant_option' => false,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 10,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'sort_order' => 50,
            ]
        );

        // Root Level: Home Appliances (Inherited by all home appliance products)
        CategoryAttribute::updateOrCreate(
            ['category_id' => $appliancesCat->id, 'code' => 'energy_class'],
            [
                'name_ar' => 'فئة كفاءة الطاقة',
                'name_en' => 'Energy Efficiency Class',
                'type' => AttributeInputType::Select,
                'is_active' => true,
                'is_required' => false,
                'is_variant_option' => false,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 9,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => 'A+++', 'label_ar' => 'A+++ (الأعلى كفاءة)', 'label_en' => 'A+++'],
                    ['value' => 'A++', 'label_ar' => 'A++', 'label_en' => 'A++'],
                    ['value' => 'A+', 'label_ar' => 'A+', 'label_en' => 'A+'],
                    ['value' => 'A', 'label_ar' => 'A', 'label_en' => 'A'],
                    ['value' => 'B', 'label_ar' => 'B', 'label_en' => 'B'],
                ],
                'sort_order' => 40,
            ]
        );

        // Group Level: Mobile Phones & Accessories
        CategoryAttribute::updateOrCreate(
            ['category_id' => $mobilesGroup->id, 'code' => 'operating_system'],
            [
                'name_ar' => 'نظام التشغيل',
                'name_en' => 'Operating System',
                'type' => AttributeInputType::Select,
                'is_active' => true,
                'is_required' => false,
                'is_variant_option' => false,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 3,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'options_json' => [
                    ['value' => 'iOS', 'label_ar' => 'Apple iOS', 'label_en' => 'iOS'],
                    ['value' => 'Android', 'label_ar' => 'Android', 'label_en' => 'Android'],
                ],
                'sort_order' => 15,
            ]
        );

        // Leaf Level: Smartphones
        CategoryAttribute::updateOrCreate(
            ['category_id' => $smartphonesSubcat->id, 'code' => 'storage'],
            [
                'name_ar' => 'سعة التخزين الداخلي',
                'name_en' => 'Storage Capacity',
                'type' => AttributeInputType::Select,
                'is_active' => true,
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

        CategoryAttribute::updateOrCreate(
            ['category_id' => $smartphonesSubcat->id, 'code' => 'ram'],
            [
                'name_ar' => 'الذاكرة العشوائية (RAM)',
                'name_en' => 'RAM',
                'type' => AttributeInputType::Select,
                'is_active' => true,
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

        CategoryAttribute::updateOrCreate(
            ['category_id' => $smartphonesSubcat->id, 'code' => 'screen_size'],
            [
                'name_ar' => 'حجم الشاشة (بوصة)',
                'name_en' => 'Screen Size (Inches)',
                'type' => AttributeInputType::Measurement,
                'unit' => 'inch',
                'is_active' => true,
                'is_required' => false,
                'is_variant_option' => false,
                'is_filter' => true,
                'filter_type' => 'checkbox',
                'filter_order' => 4,
                'is_searchable' => true,
                'is_displayable' => true,
                'is_merchant_editable' => true,
                'sort_order' => 3,
            ]
        );

        // Leaf Level: Televisions & Smart TVs
        foreach ([$tvSubcat] as $tvCategory) {
            CategoryAttribute::updateOrCreate(
                ['category_id' => $tvCategory->id, 'code' => 'screen_size'],
                [
                    'name_ar' => 'حجم الشاشة (بوصة)',
                    'name_en' => 'Screen Size',
                    'type' => AttributeInputType::Measurement,
                    'unit' => 'inch',
                    'is_active' => true,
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

            CategoryAttribute::updateOrCreate(
                ['category_id' => $tvCategory->id, 'code' => 'resolution'],
                [
                    'name_ar' => 'دقة الشاشة (Resolution)',
                    'name_en' => 'Resolution',
                    'type' => AttributeInputType::Select,
                    'is_active' => true,
                    'is_required' => false,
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

            CategoryAttribute::updateOrCreate(
                ['category_id' => $tvCategory->id, 'code' => 'display_tech'],
                [
                    'name_ar' => 'تكنولوجيا الشاشة',
                    'name_en' => 'Display Technology',
                    'type' => AttributeInputType::Select,
                    'is_active' => true,
                    'is_required' => false,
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

            CategoryAttribute::updateOrCreate(
                ['category_id' => $tvCategory->id, 'code' => 'smart_tv'],
                [
                    'name_ar' => 'شاشة ذكية (Smart TV)',
                    'name_en' => 'Smart TV',
                    'type' => AttributeInputType::Boolean,
                    'is_active' => true,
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

            CategoryAttribute::updateOrCreate(
                ['category_id' => $tvCategory->id, 'code' => 'refresh_rate'],
                [
                    'name_ar' => 'معدل التحديث',
                    'name_en' => 'Refresh Rate',
                    'type' => AttributeInputType::Measurement,
                    'unit' => 'Hz',
                    'is_active' => true,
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
        }

        // Leaf Level: Washing Machines
        CategoryAttribute::updateOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'capacity'],
            [
                'name_ar' => 'سعة الغسيل (كجم)',
                'name_en' => 'Washing Capacity',
                'type' => AttributeInputType::Measurement,
                'unit' => 'kg',
                'is_active' => true,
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

        CategoryAttribute::updateOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'loading_type'],
            [
                'name_ar' => 'نوع التحميل',
                'name_en' => 'Loading Type',
                'type' => AttributeInputType::Select,
                'is_active' => true,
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

        CategoryAttribute::updateOrCreate(
            ['category_id' => $washersSubcat->id, 'code' => 'inverter_tech'],
            [
                'name_ar' => 'موتور إنفرتر موفر للطاقة',
                'name_en' => 'Inverter Motor',
                'type' => AttributeInputType::Boolean,
                'is_active' => true,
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

        // Leaf Level: Refrigerators
        CategoryAttribute::updateOrCreate(
            ['category_id' => $refrigeratorsSubcat->id, 'code' => 'total_capacity'],
            [
                'name_ar' => 'السعة باللتر',
                'name_en' => 'Total Capacity (Liters)',
                'type' => AttributeInputType::Measurement,
                'unit' => 'Liters',
                'is_active' => true,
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

        CategoryAttribute::updateOrCreate(
            ['category_id' => $refrigeratorsSubcat->id, 'code' => 'refrigerator_type'],
            [
                'name_ar' => 'شكل وتصميم الثلاجة',
                'name_en' => 'Refrigerator Style',
                'type' => AttributeInputType::Select,
                'is_active' => true,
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

        // 6. Existing Stores Configuration Reconciliation
        // Ensure all existing stores default to 'preset' category scope so their inventory is preserved
        Store::whereNull('category_scope')->update(['category_scope' => 'preset']);
    }
}
