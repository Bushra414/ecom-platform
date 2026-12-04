<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingMedia;
use App\Modules\Listings\Models\ListingWarranty;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MarketplaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // =========================================================================
        // 1. GEOGRAPHY & MARKETS RESOLUTION
        // =========================================================================
        $cairo = Governorate::where('code', 'CAI')->first() ?? Governorate::first();
        $giza = Governorate::where('code', 'GIZ')->first() ?? $cairo;
        $alex = Governorate::where('code', 'ALX')->first() ?? $cairo;

        $cairoCity = City::where('governorate_id', $cairo?->id)->first() ?? City::first();
        $gizaCity = City::where('governorate_id', $giza?->id)->first() ?? $cairoCity;
        $alexCity = City::where('governorate_id', $alex?->id)->first() ?? $cairoCity;

        // Ensure iconic commercial districts / markets exist
        $abdelAzizMarket = Market::firstOrCreate(
            ['slug' => 'abdel-aziz-street'],
            [
                'public_id' => (string) Str::ulid(),
                'city_id' => $cairoCity?->id,
                'name_ar' => 'شارع عبد العزيز',
                'name_en' => 'Abdel Aziz Street',
                'description_ar' => 'المركز التجاري الأكبر في مصر لتجارة الأجهزة الكهربائية والإلكترونيات والهواتف المحمولة بالجملة والقطاعي في قلب القاهرة.',
                'description_en' => 'Egypt\'s premier specialized district for electronics, mobile devices, and home appliances in Downtown Cairo.',
                'status' => 'active',
                'latitude' => 30.0489,
                'longitude' => 31.2465,
                'opening_hours_note' => 'السبت - الخميس: 10:00 ص - 11:00 م',
            ]
        );

        $elBustanMarket = Market::firstOrCreate(
            ['slug' => 'el-bustan-mall'],
            [
                'public_id' => (string) Str::ulid(),
                'city_id' => $cairoCity?->id,
                'name_ar' => 'مول البستان للكمبيوتر',
                'name_en' => 'El Bustan Computer Mall',
                'description_ar' => 'سوق الإلكترونيات وأجهزة الكمبيوتر وقطع الغيار والتجميعات في ميدان التحرير ووسط البلد.',
                'description_en' => 'Specialized computer hardware, accessories, and electronics mall near Tahrir Square.',
                'status' => 'active',
                'latitude' => 30.0450,
                'longitude' => 31.2380,
                'opening_hours_note' => 'السبت - الخميس: 11:00 ص - 10:00 م',
            ]
        );

        $elMoskyMarket = Market::firstOrCreate(
            ['slug' => 'el-mosky-market'],
            [
                'public_id' => (string) Str::ulid(),
                'city_id' => $cairoCity?->id,
                'name_ar' => 'سوق الموسكي والعتبة التجاري',
                'name_en' => 'El Mosky Commercial District',
                'description_ar' => 'السوق التاريخي الأكبر لتجارة الأدوات المنزلية والأجهزة الذكية والإكسسوارات بأسعار الجملة المباشرة.',
                'description_en' => 'Historic wholesale and retail marketplace for home essentials, gadgets and trade goods.',
                'status' => 'active',
                'latitude' => 30.0515,
                'longitude' => 31.2550,
                'opening_hours_note' => 'يومياً: 09:00 ص - 10:00 م',
            ]
        );

        $elMansheyaMarket = Market::firstOrCreate(
            ['slug' => 'el-mansheya-market'],
            [
                'public_id' => (string) Str::ulid(),
                'city_id' => $alexCity?->id,
                'name_ar' => 'سوق المنشية ومحطة الرمل',
                'name_en' => 'El Mansheya Commercial District',
                'description_ar' => 'قلب الإسكندرية التجاري وأشهر تجمع لمعارض الأجهزة الكهربائية والإلكترونيات على الساحل.',
                'description_en' => 'Alexandria\'s primary commercial hub for electronics, home supplies and verified tech stores.',
                'status' => 'active',
                'latitude' => 31.1990,
                'longitude' => 29.8970,
                'opening_hours_note' => 'يومياً: 10:00 ص - 11:30 م',
            ]
        );

        // =========================================================================
        // 2. CATEGORIES & BRANDS RESOLUTION & EXTENSION
        // =========================================================================
        $electronics = Category::firstOrCreate(
            ['slug' => 'electronics'],
            ['name_ar' => 'الإلكترونيات والأجهزة الذكية', 'name_en' => 'Electronics & Smart Devices', 'is_active' => true, 'sort_order' => 1]
        );

        $mobiles = Category::where('slug', 'smartphones')->first() ?? Category::firstOrCreate(
            ['slug' => 'smartphones'],
            ['parent_id' => $electronics->id, 'name_ar' => 'هواتف ذكية', 'name_en' => 'Smartphones', 'is_active' => true, 'is_assignable' => true, 'sort_order' => 1]
        );

        $laptops = Category::firstOrCreate(
            ['slug' => 'laptops-computers'],
            ['parent_id' => $electronics->id, 'name_ar' => 'حواسيب وأجهزة كمبيوتر', 'name_en' => 'Laptops & Computers', 'is_active' => true, 'sort_order' => 2]
        );

        $audio = Category::firstOrCreate(
            ['slug' => 'audio-headphones'],
            ['parent_id' => $electronics->id, 'name_ar' => 'صوتيات وسماعات', 'name_en' => 'Audio & Headphones', 'is_active' => true, 'sort_order' => 3]
        );

        $gaming = Category::firstOrCreate(
            ['slug' => 'gaming-consoles'],
            ['parent_id' => $electronics->id, 'name_ar' => 'ألعاب وأجهزة تحكم', 'name_en' => 'Gaming & Consoles', 'is_active' => true, 'sort_order' => 4]
        );

        $accessories = Category::firstOrCreate(
            ['slug' => 'accessories'],
            ['parent_id' => $electronics->id, 'name_ar' => 'إكسسوارات وشواحن', 'name_en' => 'Accessories & Chargers', 'is_active' => true, 'sort_order' => 5]
        );

        $homeAppliances = Category::firstOrCreate(
            ['slug' => 'home-appliances'],
            ['name_ar' => 'الأجهزة المنزلية والكهربائية', 'name_en' => 'Home Appliances', 'is_active' => true, 'is_assignable' => false, 'is_nav_visible' => true, 'sort_order' => 2]
        );

        $televisions = Category::firstOrCreate(
            ['slug' => 'televisions'],
            ['parent_id' => $electronics->id, 'name_ar' => 'شاشات وتلفزيونات ذكية', 'name_en' => 'Televisions & Smart TVs', 'is_active' => true, 'is_assignable' => true, 'is_nav_visible' => true, 'sort_order' => 4]
        );

        $refrigerators = Category::firstOrCreate(
            ['slug' => 'refrigerators'],
            ['parent_id' => $homeAppliances->id, 'name_ar' => 'ثلاجات وديب فريزر', 'name_en' => 'Refrigerators & Freezers', 'is_active' => true, 'is_assignable' => true, 'is_nav_visible' => true, 'sort_order' => 2]
        );

        $washingMachines = Category::firstOrCreate(
            ['slug' => 'washing-machines'],
            ['parent_id' => $homeAppliances->id, 'name_ar' => 'غسالات ملابس ومجففات', 'name_en' => 'Washing Machines & Dryers', 'is_active' => true, 'is_assignable' => true, 'is_nav_visible' => true, 'sort_order' => 3]
        );

        $airConditioners = Category::firstOrCreate(
            ['slug' => 'air-conditioners'],
            ['parent_id' => $homeAppliances->id, 'name_ar' => 'تكييفات وأجهزة تبريد', 'name_en' => 'Air Conditioners', 'is_active' => true, 'is_assignable' => true, 'is_nav_visible' => true, 'sort_order' => 4]
        );

        $kitchenAppliances = Category::firstOrCreate(
            ['slug' => 'kitchen-appliances'],
            ['parent_id' => $homeAppliances->id, 'name_ar' => 'أجهزة المطبخ', 'name_en' => 'Kitchen Appliances', 'is_active' => true, 'is_assignable' => true, 'is_nav_visible' => true, 'sort_order' => 5]
        );

        $smartTvs = $televisions;
        $largeAppliances = $refrigerators;

        // Brands
        $brandsList = [
            'Samsung' => 'samsung',
            'Apple' => 'apple',
            'Xiaomi' => 'xiaomi',
            'Sony' => 'sony',
            'LG' => 'lg',
            'Lenovo' => 'lenovo',
            'Dell' => 'dell',
            'HP' => 'hp',
            'JBL' => 'jbl',
            'Bose' => 'bose',
            'Anker' => 'anker',
            'Tefal' => 'tefal',
            'Philips' => 'philips',
            'Hisense' => 'hisense',
        ];

        $brandModels = [];
        foreach ($brandsList as $name => $slug) {
            $brandModels[$slug] = Brand::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        // Store types
        $mobilesStoreType = StoreType::firstOrCreate(
            ['slug' => 'mobiles-computers'],
            ['public_id' => (string) Str::ulid(), 'name_ar' => 'موبايلات وحواسيب', 'name_en' => 'Mobiles & Computers', 'icon' => 'device-phone-mobile', 'is_active' => true, 'sort_order' => 1]
        );

        $appliancesStoreType = StoreType::firstOrCreate(
            ['slug' => 'appliances-electronics'],
            ['public_id' => (string) Str::ulid(), 'name_ar' => 'أجهزة منزلية وإلكترونيات', 'name_en' => 'Home Appliances & Electronics', 'icon' => 'tv', 'is_active' => true, 'sort_order' => 2]
        );

        $gamingStoreType = StoreType::firstOrCreate(
            ['slug' => 'gaming-store'],
            ['public_id' => (string) Str::ulid(), 'name_ar' => 'ألعاب وفيديو جيم', 'name_en' => 'Gaming & Consoles', 'icon' => 'sports-esports', 'is_active' => true, 'sort_order' => 3]
        );

        $smartphonesCat = Category::where('slug', 'smartphones')->first() ?? $mobiles;
        $mobilesStoreType->categories()->syncWithoutDetaching([$mobiles->id, $smartphonesCat->id, $laptops->id, $accessories->id]);
        $appliancesStoreType->categories()->syncWithoutDetaching([
            $homeAppliances->id => ['include_descendants' => true],
            $televisions->id => ['include_descendants' => false],
            $refrigerators->id => ['include_descendants' => false],
            $washingMachines->id => ['include_descendants' => false],
            $airConditioners->id => ['include_descendants' => false],
            $kitchenAppliances->id => ['include_descendants' => false],
        ]);
        $gamingStoreType->categories()->syncWithoutDetaching([$gaming->id, $accessories->id]);

        // =========================================================================
        // 3. 15 CUSTOMER ACCOUNTS WITH ADDRESSES
        // =========================================================================
        $customersData = [
            ['first_name' => 'Mohamed', 'last_name' => 'El-Sayed', 'email' => 'customer1@shoppingstreets.eg', 'phone' => '+201011112001', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '15 Tahrir St, Downtown'],
            ['first_name' => 'Ahmed', 'last_name' => 'Hassan', 'email' => 'customer2@shoppingstreets.eg', 'phone' => '+201011112002', 'gov' => $giza, 'city' => $gizaCity, 'street' => '24 Dokki St, Giza'],
            ['first_name' => 'Mahmoud', 'last_name' => 'Farouk', 'email' => 'customer3@shoppingstreets.eg', 'phone' => '+201011112003', 'gov' => $alex, 'city' => $alexCity, 'street' => '8 Saad Zaghloul St, Mansheya'],
            ['first_name' => 'Sara', 'last_name' => 'Abdelrahman', 'email' => 'customer4@shoppingstreets.eg', 'phone' => '+201011112004', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '42 Abbas El-Akkad, Nasr City'],
            ['first_name' => 'Nour El-Din', 'last_name' => 'Ibrahim', 'email' => 'customer5@shoppingstreets.eg', 'phone' => '+201011112005', 'gov' => $giza, 'city' => $gizaCity, 'street' => '12 Gameat El-Dowal, Mohandessin'],
            ['first_name' => 'Youssef', 'last_name' => 'Mansour', 'email' => 'customer6@shoppingstreets.eg', 'phone' => '+201011112006', 'gov' => $alex, 'city' => $alexCity, 'street' => '31 Fouad Street, Alexandria'],
            ['first_name' => 'Fatima', 'last_name' => 'El-Zahraa', 'email' => 'customer7@shoppingstreets.eg', 'phone' => '+201011112007', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '5 El-Mosky St, Attaba'],
            ['first_name' => 'Khaled', 'last_name' => 'Mostafa', 'email' => 'customer8@shoppingstreets.eg', 'phone' => '+201011112008', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '78 El-Merghany St, Heliopolis'],
            ['first_name' => 'Dina', 'last_name' => 'El-Shazly', 'email' => 'customer9@shoppingstreets.eg', 'phone' => '+201011112009', 'gov' => $giza, 'city' => $gizaCity, 'street' => '10 Shehab St, Mohandessin'],
            ['first_name' => 'Omar', 'last_name' => 'Abdelaziz', 'email' => 'customer10@shoppingstreets.eg', 'phone' => '+201011112010', 'gov' => $alex, 'city' => $alexCity, 'street' => '19 Corniche Road, Stanley'],
            ['first_name' => 'Mariam', 'last_name' => 'Taha', 'email' => 'customer11@shoppingstreets.eg', 'phone' => '+201011112011', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '88 Makram Ebeid, Nasr City'],
            ['first_name' => 'Hassan', 'last_name' => 'El-Ghamry', 'email' => 'customer12@shoppingstreets.eg', 'phone' => '+201011112012', 'gov' => $giza, 'city' => $gizaCity, 'street' => '5 Faisal Main St, Giza'],
            ['first_name' => 'Layla', 'last_name' => 'Radwan', 'email' => 'customer13@shoppingstreets.eg', 'phone' => '+201011112013', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '14 Road 9, Maadi'],
            ['first_name' => 'Ali', 'last_name' => 'El-Naggar', 'email' => 'customer14@shoppingstreets.eg', 'phone' => '+201011112014', 'gov' => $alex, 'city' => $alexCity, 'street' => '22 Sidi Bishr, Alexandria'],
            ['first_name' => 'Tarek', 'last_name' => 'Hegazy', 'email' => 'customer15@shoppingstreets.eg', 'phone' => '+201011112015', 'gov' => $cairo, 'city' => $cairoCity, 'street' => '60 El-Bustan St, Downtown'],
        ];

        foreach ($customersData as $c) {
            $user = User::firstOrCreate(
                ['email' => $c['email']],
                [
                    'public_id' => (string) Str::ulid(),
                    'first_name' => $c['first_name'],
                    'last_name' => $c['last_name'],
                    'phone' => $c['phone'],
                    'password_hash' => Hash::make('Customer123!'),
                    'locale' => 'ar',
                    'status' => 'active',
                ]
            );

            if (! $user->hasRole('customer')) {
                $user->assignRole('customer');
            }

            CustomerAddress::firstOrCreate(
                ['user_id' => $user->id, 'is_default' => true],
                [
                    'title' => 'عنوان التوصيل الرئيسي',
                    'recipient_name' => trim($c['first_name'].' '.$c['last_name']),
                    'phone' => $c['phone'],
                    'governorate_id' => $c['gov']?->id,
                    'city_id' => $c['city']?->id,
                    'street_address' => $c['street'],
                    'building_no' => '12',
                    'floor_no' => '3',
                    'apartment_no' => '5',
                    'landmark' => 'بجوار المعلم الرئيسي',
                ]
            );
        }

        // =========================================================================
        // 4. 10 MERCHANTS & 12 STORES (DIFFERENT STORE TYPES & DISTRICTS)
        // =========================================================================
        $merchantsConfig = [
            [
                'slug_key' => 'tech-hub-eg',
                'user_email' => 'merchant1@shoppingstreets.eg',
                'user_name' => 'م. طارق كمال (تك هب)',
                'display_name' => 'تك هب للإلكترونيات (Tech Hub Electronics)',
                'legal_name' => 'شركة تك هب لتجارة الأجهزة الذكية ش.م.م',
                'type' => BusinessType::Retail,
                'desc' => 'أكبر موزع معتمد للهواتف الذكية وأجهزة اللابتوب بشارع عبد العزيز.',
                'stores' => [
                    [
                        'name_ar' => 'تك هب - فرع شارع عبد العزيز الرئيسي',
                        'name_en' => 'Tech Hub - Abdel Aziz Main Store',
                        'slug' => 'tech-hub-abdel-aziz',
                        'market' => $abdelAzizMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'شارع عبد العزيز - وسط البلد',
                        'phone' => '+201020000001',
                    ],
                ],
            ],
            [
                'slug_key' => 'smart-zone-eg',
                'user_email' => 'merchant2@shoppingstreets.eg',
                'user_name' => 'أحمد رضوان (سمارت زون)',
                'display_name' => 'سمارت زون للاتصالات (Smart Zone Telecom)',
                'legal_name' => 'مؤسسة سمارت زون للتجارة والتوريدات',
                'type' => BusinessType::Both,
                'desc' => 'متخصصون في بيع الهواتف المحمولة والإكسسوارات الأصلية جملة وقطاعي.',
                'stores' => [
                    [
                        'name_ar' => 'سمارت زون - فرع مول البستان',
                        'name_en' => 'Smart Zone - El Bustan Mall',
                        'slug' => 'smart-zone-el-bustan',
                        'market' => $elBustanMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'ميدان التحرير ومول البستان',
                        'phone' => '+201020000002',
                    ],
                ],
            ],
            [
                'slug_key' => 'computer-house-eg',
                'user_email' => 'merchant3@shoppingstreets.eg',
                'user_name' => 'شريف المهدي (بيت الكمبيوتر)',
                'display_name' => 'بيت الكمبيوتر (Computer House)',
                'legal_name' => 'شركة بيت الكمبيوتر لتجارة تكنولوجيا المعلومات',
                'type' => BusinessType::Wholesale,
                'desc' => 'موزع جملة لأجهزة الكمبيوتر المحمولة، التجميعات الاحترافية، وقطع الغيار.',
                'stores' => [
                    [
                        'name_ar' => 'بيت الكمبيوتر - مركز الجملة بمول البستان',
                        'name_en' => 'Computer House - El Bustan Wholesale Hub',
                        'slug' => 'computer-house-wholesale',
                        'market' => $elBustanMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'مول البستان - الدور الثاني',
                        'phone' => '+201020000003',
                    ],
                ],
            ],
            [
                'slug_key' => 'galaxy-mobile-eg',
                'user_email' => 'merchant4@shoppingstreets.eg',
                'user_name' => 'سامح عبد المنعم (جلاكسي موبايل)',
                'display_name' => 'جلاكسي موبايل سنتر (Galaxy Mobile Center)',
                'legal_name' => 'معرض جلاكسي موبايل للتجارة',
                'type' => BusinessType::Retail,
                'desc' => 'موزع رسمي لهواتف وساعات وسماعات سامسونج الأصلية بالضمان المحلي.',
                'stores' => [
                    [
                        'name_ar' => 'جلاكسي موبايل - معرض شارع عبد العزيز',
                        'name_en' => 'Galaxy Mobile - Abdel Aziz Street',
                        'slug' => 'galaxy-mobile-store',
                        'market' => $abdelAzizMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'شارع عبد العزيز',
                        'phone' => '+201020000004',
                    ],
                ],
            ],
            [
                'slug_key' => 'authorized-agent-eg',
                'user_email' => 'merchant5@shoppingstreets.eg',
                'user_name' => 'إبراهيم الصاوي (الوكيل المعتمد)',
                'display_name' => 'الوكيل المعتمد للأجهزة الذكية (The Authorized Agent)',
                'legal_name' => 'المجموعة المصرية للتوزيع المعتمد ش.م.م',
                'type' => BusinessType::Retail,
                'desc' => 'موزع معتمد لمنتجات أبل وسوني والأجهزة الذكية الفاخرة.',
                'stores' => [
                    [
                        'name_ar' => 'الوكيل المعتمد - ستور مول البستان',
                        'name_en' => 'Authorized Agent - El Bustan Store',
                        'slug' => 'authorized-agent-store',
                        'market' => $elBustanMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'مول البستان - الطابق الأرضي',
                        'phone' => '+201020000005',
                    ],
                ],
            ],
            [
                'slug_key' => 'al-nour-appliances-eg',
                'user_email' => 'merchant6@shoppingstreets.eg',
                'user_name' => 'الحاج نور الدين (النور للأجهزة)',
                'display_name' => 'النور للأجهزة المنزلية (Al Nour Home Appliances)',
                'legal_name' => 'محلات النور لتجارة الأدوات المنزلية والكهربائية',
                'type' => BusinessType::Both,
                'desc' => 'صرح الأجهزة المنزلية، الثلاجات، الغسالات والشاشات بأسعار الجملة والتقسيط.',
                'stores' => [
                    [
                        'name_ar' => 'النور للأجهزة - صالة عرض شارع عبد العزيز',
                        'name_en' => 'Al Nour Appliances - Abdel Aziz Showroom',
                        'slug' => 'al-nour-abdel-aziz',
                        'market' => $abdelAzizMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $appliancesStoreType,
                        'district' => 'شارع عبد العزيز - تقاطع عابدين',
                        'phone' => '+201020000006',
                    ],
                    [
                        'name_ar' => 'النور للأجهزة - فرع المنشية بالإسكندرية',
                        'name_en' => 'Al Nour Appliances - El Mansheya Alex',
                        'slug' => 'al-nour-alexandria',
                        'market' => $elMansheyaMarket,
                        'gov' => $alex,
                        'city' => $alexCity,
                        'store_type' => $appliancesStoreType,
                        'district' => 'ميدان المنشية - الإسكندرية',
                        'phone' => '+201020000007',
                    ],
                ],
            ],
            [
                'slug_key' => 'sawy-tech-eg',
                'user_email' => 'merchant7@shoppingstreets.eg',
                'user_name' => 'محمد صاوي (صاوي تك)',
                'display_name' => 'صاوي تك للإلكترونيات (Sawy Tech)',
                'legal_name' => 'صاوي للتجارة والتوزيع',
                'type' => BusinessType::Retail,
                'desc' => 'أجهزة المطبخ الذكية والشاشات بأقوى العروض والتخفيضات.',
                'stores' => [
                    [
                        'name_ar' => 'صاوي تك - فرع الموسكي التجاري',
                        'name_en' => 'Sawy Tech - El Mosky Branch',
                        'slug' => 'sawy-tech-mosky',
                        'market' => $elMoskyMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $appliancesStoreType,
                        'district' => 'سوق الموسكي والعتبة',
                        'phone' => '+201020000008',
                    ],
                ],
            ],
            [
                'slug_key' => 'mega-store-eg',
                'user_email' => 'merchant8@shoppingstreets.eg',
                'user_name' => 'خالد مصطفى (ميجا ستور)',
                'display_name' => 'ميجا ستور مصر (Mega Store Egypt)',
                'legal_name' => 'شركة ميجا ستور مصر للتجارة العامة ش.ذ.م.م',
                'type' => BusinessType::Both,
                'desc' => 'سلسلة متاجر متكاملة لجميع الإلكترونيات والأجهزة المنزلية في القاهرة والإسكندرية.',
                'stores' => [
                    [
                        'name_ar' => 'ميجا ستور - الفرع الرئيسي بشارع عبد العزيز',
                        'name_en' => 'Mega Store - Abdel Aziz Main Flagship',
                        'slug' => 'mega-store-abdel-aziz',
                        'market' => $abdelAzizMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $appliancesStoreType,
                        'district' => 'شارع عبد العزيز',
                        'phone' => '+201020000009',
                    ],
                    [
                        'name_ar' => 'ميجا ستور - فرع المنشية بالإسكندرية',
                        'name_en' => 'Mega Store - El Mansheya Alex',
                        'slug' => 'mega-store-alexandria',
                        'market' => $elMansheyaMarket,
                        'gov' => $alex,
                        'city' => $alexCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'المنشية ومحطة الرمل',
                        'phone' => '+201020000010',
                    ],
                ],
            ],
            [
                'slug_key' => 'audio-world-eg',
                'user_email' => 'merchant9@shoppingstreets.eg',
                'user_name' => 'عادل فوزي (عالم الصوتيات)',
                'display_name' => 'عالم الصوتيات والإلكترونيات (Audio World)',
                'legal_name' => 'مؤسسة عالم الصوتيات للأنظمة الصوتية',
                'type' => BusinessType::Retail,
                'desc' => 'المتجر الرائد للسماعات الرأسية الاحترافية والأنظمة الصوتية من سوني وبوز وجي بي إل.',
                'stores' => [
                    [
                        'name_ar' => 'عالم الصوتيات - مركز الصوتيات بمول البستان',
                        'name_en' => 'Audio World - El Bustan Sound Lab',
                        'slug' => 'audio-world-bustan',
                        'market' => $elBustanMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $mobilesStoreType,
                        'district' => 'مول البستان - وسط البلد',
                        'phone' => '+201020000011',
                    ],
                ],
            ],
            [
                'slug_key' => 'gamers-paradise-eg',
                'user_email' => 'merchant10@shoppingstreets.eg',
                'user_name' => 'هشام مروان (جيمرز بارادايس)',
                'display_name' => 'جيمرز بارادايس (Gamers Paradise)',
                'legal_name' => 'جيمرز بارادايس لأنظمة الألعاب الإلكترونية',
                'type' => BusinessType::Retail,
                'desc' => 'المتجر التخصصي الأقوى لأجهزة البلايستيشن، الإكس بوكس، والنينتندو وملحقاتها.',
                'stores' => [
                    [
                        'name_ar' => 'جيمرز بارادايس - فرع شارع عبد العزيز للألعاب',
                        'name_en' => 'Gamers Paradise - Abdel Aziz Gaming Store',
                        'slug' => 'gamers-paradise-store',
                        'market' => $abdelAzizMarket,
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $gamingStoreType,
                        'district' => 'شارع عبد العزيز - وسط البلد',
                        'phone' => '+201020000012',
                    ],
                ],
            ],
        ];

        $storesMap = [];

        foreach ($merchantsConfig as $mConf) {
            $nameParts = preg_split('/\s+/', trim((string) $mConf['user_name']), 2) ?: [];
            $user = User::firstOrCreate(
                ['email' => $mConf['user_email']],
                [
                    'public_id' => (string) Str::ulid(),
                    'first_name' => $nameParts[0] ?? $mConf['user_name'],
                    'last_name' => $nameParts[1] ?? '',
                    'phone' => $mConf['stores'][0]['phone'],
                    'password_hash' => Hash::make('Merchant123!'),
                    'locale' => 'ar',
                    'status' => 'active',
                ]
            );

            if (! $user->hasRole('merchant')) {
                $user->assignRole('merchant');
            }

            $merchant = Merchant::firstOrCreate(
                ['display_name' => $mConf['display_name']],
                [
                    'public_id' => (string) Str::ulid(),
                    'legal_name' => $mConf['legal_name'],
                    'business_type' => $mConf['type'],
                    'description' => $mConf['desc'],
                    'verification_status' => VerificationStatus::Approved,
                    'status' => MerchantStatus::Active,
                ]
            );

            // Connect in merchant_members
            DB::table('merchant_members')->updateOrInsert(
                ['merchant_id' => $merchant->id, 'user_id' => $user->id],
                ['role' => 'owner', 'status' => 'active', 'updated_at' => now(), 'created_at' => now()]
            );

            foreach ($mConf['stores'] as $sConf) {
                $store = Store::firstOrCreate(
                    ['slug' => $sConf['slug']],
                    [
                        'public_id' => (string) Str::ulid(),
                        'merchant_id' => $merchant->id,
                        'market_id' => $sConf['market']->id,
                        'store_type_id' => $sConf['store_type']?->id,
                        'governorate_id' => $sConf['gov']?->id,
                        'city_id' => $sConf['city']?->id,
                        'district' => $sConf['district'],
                        'name_ar' => $sConf['name_ar'],
                        'name_en' => $sConf['name_en'],
                        'description' => $mConf['desc'],
                        'contact_phone' => $sConf['phone'],
                        'status' => StoreStatus::Active,
                        'verification_status' => StoreVerificationStatus::Verified,
                        'visibility' => StoreVisibility::Public,
                    ]
                );

                $store->update(['store_type_id' => $sConf['store_type']?->id]);

                $storesMap[$sConf['slug']] = [
                    'store' => $store,
                    'merchant' => $merchant,
                ];

                // Add store location
                DB::table('store_locations')->updateOrInsert(
                    ['store_id' => $store->id],
                    [
                        'address_text' => $sConf['district'].' - '.$sConf['name_ar'],
                        'latitude' => $sConf['market']->latitude,
                        'longitude' => $sConf['market']->longitude,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                // Add store hours for all 7 days
                for ($d = 0; $d <= 6; $d++) {
                    DB::table('store_hours')->updateOrInsert(
                        ['store_id' => $store->id, 'weekday' => $d],
                        [
                            'opens_at' => '10:00:00',
                            'closes_at' => '22:30:00',
                            'is_closed' => ($d === 5), // Friday half day or closed
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        }

        // =========================================================================
        // 5. 55+ PRODUCTS DEFINITION WITH REALISTIC EGYPTIAN PRICING & VARIANTS
        // =========================================================================
        $productsCatalog = [
            // --- SMARTPHONES & TABLETS ---
            [
                'brand' => 'samsung',
                'category' => $mobiles,
                'name_ar' => 'سامسونج جالاكسي S24 ألترا 5G سعة 256 جيجابايت مع قلم S Pen',
                'name_en' => 'Samsung Galaxy S24 Ultra 5G 256GB with S Pen Titanium Gray',
                'model' => 'SM-S928B',
                'desc_ar' => 'معالج Snapdragon 8 Gen 3، شاشة Dynamic AMOLED 2X مقاس 6.8 بوصة، كاميرا بدقة 200 ميجابكسل، إطار من التيتانيوم القوي.',
                'desc_en' => 'Snapdragon 8 Gen 3 for Galaxy, 6.8" 120Hz Dynamic AMOLED, 200MP Quad Camera, AI Live Translate, Titanium Armor.',
                'image' => 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=800&auto=format&fit=crop&q=80',
                'base_price' => 54999,
                'compare_price' => 59999,
                'stores' => ['tech-hub-abdel-aziz', 'galaxy-mobile-store', 'mega-store-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'رمادي تيتانيوم', 'color_en' => 'Titanium Gray', 'hex' => '#7A7A78', 'sig' => 'color:gray|storage:256gb', 'sku' => 'SAM-S24U-256-GRY'],
                    ['color_ar' => 'أسود تيتانيوم', 'color_en' => 'Titanium Black', 'hex' => '#2B2B2B', 'sig' => 'color:black|storage:256gb', 'sku' => 'SAM-S24U-256-BLK'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $mobiles,
                'name_ar' => 'سامسونج جالاكسي S24 بلس 5G سعة 256 جيجابايت',
                'name_en' => 'Samsung Galaxy S24+ 5G 256GB Onyx Black',
                'model' => 'SM-S926B',
                'desc_ar' => 'شاشة QHD+ بحجم 6.7 بوصة، بطارية 4900 مللي أمبير، ذاكرة رام 12 جيجابايت، كاميرات ثلاثية احترافية.',
                'desc_en' => 'Galaxy AI features, 6.7" QHD+ Display, 12GB RAM, 4900mAh battery with fast 45W charging.',
                'image' => 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&auto=format&fit=crop&q=80',
                'base_price' => 43500,
                'compare_price' => 47000,
                'stores' => ['galaxy-mobile-store', 'mega-store-alexandria'],
                'variants' => [
                    ['color_ar' => 'أسود عقيقي', 'color_en' => 'Onyx Black', 'hex' => '#1F1F1F', 'sig' => 'color:black|storage:256gb', 'sku' => 'SAM-S24P-256-BLK'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $mobiles,
                'name_ar' => 'سامسونج جالاكسي A35 5G سعة 128 جيجابايت وذاكرة 8 جيجابايت رام',
                'name_en' => 'Samsung Galaxy A35 5G 128GB 8GB RAM Awesome Iceblue',
                'model' => 'SM-A356E',
                'desc_ar' => 'شاشة Super AMOLED فائقة الوضوح 120 هرتز، كاميرا 50 ميجابكسل مع مثبت بصري، مقاوم للماء والغبار IP67.',
                'desc_en' => '6.6" FHD+ Super AMOLED 120Hz display, 50MP OIS camera, 5000mAh battery, IP67 rating.',
                'image' => 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=800&auto=format&fit=crop&q=80',
                'base_price' => 13499,
                'compare_price' => 15200,
                'stores' => ['tech-hub-abdel-aziz', 'galaxy-mobile-store', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'أزرق ثلجي', 'color_en' => 'Awesome Iceblue', 'hex' => '#BFE6F7', 'sig' => 'color:blue|storage:128gb', 'sku' => 'SAM-A35-128-BLU'],
                ],
            ],
            [
                'brand' => 'apple',
                'category' => $mobiles,
                'name_ar' => 'أبل آيفون 16 برو ماكس سعة 256 جيجابايت تيتانيوم صحراوي',
                'name_en' => 'Apple iPhone 16 Pro Max 256GB Desert Titanium',
                'model' => 'A3296',
                'desc_ar' => 'شريحة A18 Pro الرائدة، زر التحكم في الكاميرا، شاشة Super Retina XDR مقاس 6.9 بوصة، تصميم تيتانيوم من الدرجة الخامسة.',
                'desc_en' => 'A18 Pro chip, Camera Control, 6.9" Super Retina XDR with ProMotion, 48MP Fusion camera system.',
                'image' => 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&auto=format&fit=crop&q=80',
                'base_price' => 74999,
                'compare_price' => 79000,
                'stores' => ['authorized-agent-store', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'تيتانيوم صحراوي', 'color_en' => 'Desert Titanium', 'hex' => '#C4B4A2', 'sig' => 'color:desert|storage:256gb', 'sku' => 'APL-IP16PM-256-DST'],
                    ['color_ar' => 'تيتانيوم أسود', 'color_en' => 'Black Titanium', 'hex' => '#232323', 'sig' => 'color:black|storage:256gb', 'sku' => 'APL-IP16PM-256-BLK'],
                ],
            ],
            [
                'brand' => 'apple',
                'category' => $mobiles,
                'name_ar' => 'أبل آيفون 16 سعة 128 جيجابايت باللون الوردي والأزرق المخضر',
                'name_en' => 'Apple iPhone 16 128GB Teal with Dynamic Island',
                'model' => 'A3287',
                'desc_ar' => 'شريحة A18 فائقة السرعة، زر الإجراءات الجديد، نظام كاميرا مزدوج متقدم 48 ميجابكسل، منفذ USB-C.',
                'desc_en' => 'A18 Bionic chip, Camera Control, Action Button, 48MP 2x Telephoto camera, ceramic shield.',
                'image' => 'https://images.unsplash.com/photo-1591337676887-a217a6970a8a?w=800&auto=format&fit=crop&q=80',
                'base_price' => 45999,
                'compare_price' => 49500,
                'stores' => ['authorized-agent-store', 'smart-zone-el-bustan', 'mega-store-alexandria'],
                'variants' => [
                    ['color_ar' => 'أزرق مخضر', 'color_en' => 'Teal', 'hex' => '#3E7D7A', 'sig' => 'color:teal|storage:128gb', 'sku' => 'APL-IP16-128-TEA'],
                ],
            ],
            [
                'brand' => 'xiaomi',
                'category' => $mobiles,
                'name_ar' => 'شاومي 14 ألترا سعة 512 جيجابايت مع كاميرات لايكا الاحترافية',
                'name_en' => 'Xiaomi 14 Ultra 512GB 16GB RAM Leica Quad Camera',
                'model' => '24030PN60G',
                'desc_ar' => 'عدسات Leica Summilux الثورية، مستشعر 1 بوصة LYT-900، شاشة AMOLED بدقة WQHD+ 120Hz، شحن فائق السرعة 90W.',
                'desc_en' => 'Leica Optical system with 1-inch sensor, Snapdragon 8 Gen 3, 5000mAh battery with 90W HyperCharge.',
                'image' => 'https://images.unsplash.com/photo-1580910051074-3eb694886505?w=800&auto=format&fit=crop&q=80',
                'base_price' => 48999,
                'compare_price' => 52000,
                'stores' => ['tech-hub-abdel-aziz', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'أسود جلد نباتي', 'color_en' => 'Black Vegan Leather', 'hex' => '#1C1C1C', 'sig' => 'color:black|storage:512gb', 'sku' => 'XIA-14U-512-BLK'],
                ],
            ],
            [
                'brand' => 'xiaomi',
                'category' => $mobiles,
                'name_ar' => 'شاومي ريدمي نوت 13 برو 5G سعة 256 جيجابايت مع كاميرا 200MP',
                'name_en' => 'Xiaomi Redmi Note 13 Pro 5G 256GB 8GB RAM 200MP OIS',
                'model' => '2312DRA50G',
                'desc_ar' => 'كاميرا خارقة بدقة 200 ميجابكسل، شاشة AMOLED بدقة 1.5K بتردد 120 هرتز، شحن توربو بقدرة 67 واط.',
                'desc_en' => '200MP ultra-clear camera with OIS, 1.5K 120Hz AMOLED display, Snapdragon 7s Gen 2, 67W turbo charging.',
                'image' => 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=800&auto=format&fit=crop&q=80',
                'base_price' => 14799,
                'compare_price' => 16500,
                'stores' => ['smart-zone-el-bustan', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أزرق سماوي', 'color_en' => 'Ocean Teal', 'hex' => '#4FA3A5', 'sig' => 'color:teal|storage:256gb', 'sku' => 'XIA-RN13P-256-TEA'],
                ],
            ],
            [
                'brand' => 'xiaomi',
                'category' => $mobiles,
                'name_ar' => 'شاومي ريدمي 13C سعة 128 جيجابايت بشاشة 90Hz ناعمة',
                'name_en' => 'Xiaomi Redmi 13C 128GB 4GB RAM Clover Green',
                'model' => '23100RN82L',
                'desc_ar' => 'هاتف اقتصادي متميز ببطارية ضخمة 5000 مللي أمبير، شاشة 6.74 بوصة، كاميرا 50 ميجابكسل تعمل بالذكاء الاصطناعي.',
                'desc_en' => '6.74" 90Hz smooth display, 50MP AI triple camera, octa-core processor, 5000mAh battery.',
                'image' => 'https://images.unsplash.com/photo-1565849904461-04a58ad377e0?w=800&auto=format&fit=crop&q=80',
                'base_price' => 5899,
                'compare_price' => 6400,
                'stores' => ['sawy-tech-mosky', 'mega-store-alexandria'],
                'variants' => [
                    ['color_ar' => 'أخضر عشبي', 'color_en' => 'Clover Green', 'hex' => '#7BB38E', 'sig' => 'color:green|storage:128gb', 'sku' => 'XIA-R13C-128-GRN'],
                ],
            ],
            [
                'brand' => 'apple',
                'category' => $mobiles,
                'name_ar' => 'أبل آيباد إير 11 بوصة بشريحة M2 وسعة 128 جيجابايت واي فاي',
                'name_en' => 'Apple iPad Air 11-inch M2 Chip 128GB Wi-Fi Space Gray',
                'model' => 'MU9D3AB/A',
                'desc_ar' => 'قوة شريحة أبل M2، شاشة Liquid Retina مذهلة، كاميرا أمامية أفقية 12MP، دعم قلم Apple Pencil Pro.',
                'desc_en' => 'Apple M2 chip, 11-inch Liquid Retina display with True Tone, 12MP front & back cameras, USB-C.',
                'image' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=800&auto=format&fit=crop&q=80',
                'base_price' => 34500,
                'compare_price' => 37000,
                'stores' => ['authorized-agent-store', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'رمادي فلكي', 'color_en' => 'Space Gray', 'hex' => '#5C5D61', 'sig' => 'color:space_gray|storage:128gb', 'sku' => 'APL-IPADAIR-M2-128'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $mobiles,
                'name_ar' => 'سامسونج جالاكسي تاب S9 FE شاشة 10.9 بوصة مع قلم S Pen مدمج',
                'name_en' => 'Samsung Galaxy Tab S9 FE 128GB 6GB RAM Wi-Fi Gray',
                'model' => 'SM-X510',
                'desc_ar' => 'شاشة مشرقة وسريعة 90 هرتز، قلم S Pen مشمول في العلبة، مقاوم للماء والغبار بمعيار IP68، بطارية 8000 مللي أمبير.',
                'desc_en' => '10.9" 90Hz display, bundled S Pen, IP68 water resistance, stereo speakers tuned by AKG.',
                'image' => 'https://images.unsplash.com/photo-1589739900243-4b52cd9b104e?w=800&auto=format&fit=crop&q=80',
                'base_price' => 19999,
                'compare_price' => 22500,
                'stores' => ['galaxy-mobile-store', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'رمادي كلاسيكي', 'color_en' => 'Gray', 'hex' => '#6A6B70', 'sig' => 'color:gray|storage:128gb', 'sku' => 'SAM-TABS9FE-128-GRY'],
                ],
            ],

            // --- LAPTOPS & COMPUTERS ---
            [
                'brand' => 'apple',
                'category' => $laptops,
                'name_ar' => 'أبل ماك بوك إير 13.6 بوصة بشريحة M3 وذاكرة 16GB وSSD 512GB',
                'name_en' => 'Apple MacBook Air 13.6-inch M3 Chip 16GB Unified RAM 512GB SSD',
                'model' => 'MXCU3AB/A',
                'desc_ar' => 'معالج M3 فائق السرعة، عمر بطارية حتى 18 ساعة، هيكل ألومنيوم نحيف وفائق الخفة، شاشة Liquid Retina ساطعة.',
                'desc_en' => 'M3 chip with 8-core CPU and 10-core GPU, 16GB unified memory, 512GB SSD, MagSafe 3, 1080p FaceTime HD camera.',
                'image' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=800&auto=format&fit=crop&q=80',
                'base_price' => 64999,
                'compare_price' => 69999,
                'stores' => ['authorized-agent-store', 'computer-house-wholesale'],
                'variants' => [
                    ['color_ar' => 'سماوي منتصف الليل', 'color_en' => 'Midnight', 'hex' => '#1B2430', 'sig' => 'color:midnight|storage:512gb', 'sku' => 'APL-MBA-M3-16-512-MID'],
                ],
            ],
            [
                'brand' => 'apple',
                'category' => $laptops,
                'name_ar' => 'أبل ماك بوك برو 14 بوصة بشريحة M3 برو وذاكرة 18GB وSSD 512GB',
                'name_en' => 'Apple MacBook Pro 14-inch M3 Pro 18GB 512GB Space Black',
                'model' => 'MRX33AB/A',
                'desc_ar' => 'أقوى أداء للمحترفين والمبرمجين، شاشة Liquid Retina XDR بتردد 120Hz، صوت استوديو بستة مكبرات صوت.',
                'desc_en' => 'Liquid Retina XDR display, up to 22 hours battery life, HDMI, SDXC slot, Thunderbolt 4, Space Black finish.',
                'image' => 'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=800&auto=format&fit=crop&q=80',
                'base_price' => 98500,
                'compare_price' => 105000,
                'stores' => ['authorized-agent-store'],
                'variants' => [
                    ['color_ar' => 'أسود فضائي', 'color_en' => 'Space Black', 'hex' => '#212124', 'sig' => 'color:space_black|storage:512gb', 'sku' => 'APL-MBP14-M3PRO-512'],
                ],
            ],
            [
                'brand' => 'lenovo',
                'category' => $laptops,
                'name_ar' => 'لينوفو ليجن برو 5 للألعاب معالج كور i7 وكارت RTX 4070 وذاكرة 32GB',
                'name_en' => 'Lenovo Legion Pro 5 16" WQXGA 240Hz Intel Core i7-14700HX RTX 4070 32GB 1TB SSD',
                'model' => '16IRX9',
                'desc_ar' => 'وحش الألعاب وصناعة المحتوى، شاشة 240 هرتز فائقة السرعة، تبريد Legion Coldfront 5.0 المتطور، كيبورد عربي RGB.',
                'desc_en' => 'Intel Core i7-14700HX, NVIDIA GeForce RTX 4070 8GB GDDR6, 16" 240Hz 500 nits display, 32GB DDR5, 1TB NVMe.',
                'image' => 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=800&auto=format&fit=crop&q=80',
                'base_price' => 84000,
                'compare_price' => 89900,
                'stores' => ['computer-house-wholesale', 'gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'رمادي معدني', 'color_en' => 'Onyx Grey', 'hex' => '#3D4148', 'sig' => 'color:grey|storage:1tb', 'sku' => 'LEN-LEGION-PRO5-4070'],
                ],
            ],
            [
                'brand' => 'lenovo',
                'category' => $laptops,
                'name_ar' => 'لينوفو آيديا باد 3 شاشة 15.6 بوصة معالج Core i5 وذاكرة 8GB وSSD 512GB',
                'name_en' => 'Lenovo IdeaPad 3 15.6" FHD Intel Core i5-1235U 8GB RAM 512GB SSD Arctic Grey',
                'model' => '15IAU7',
                'desc_ar' => 'الخيار الأمثل للعمل المكتبي والدراسة الجامعية، بطارية طويلة وتصميم نحيف وخفيف الوزن.',
                'desc_en' => '12th Gen Intel Core i5, 15.6" Anti-glare FHD screen, Dolby Audio stereo speakers, rapid charge support.',
                'image' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=800&auto=format&fit=crop&q=80',
                'base_price' => 19499,
                'compare_price' => 22000,
                'stores' => ['computer-house-wholesale', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'رمادي قطبي', 'color_en' => 'Arctic Grey', 'hex' => '#9E9FA5', 'sig' => 'color:grey|storage:512gb', 'sku' => 'LEN-IP3-I5-512'],
                ],
            ],
            [
                'brand' => 'dell',
                'category' => $laptops,
                'name_ar' => 'ديل G15 5530 جيمينج معالج Core i7-13650HX وكارت RTX 4060 وذاكرة 16GB',
                'name_en' => 'Dell G15 5530 Gaming Laptop 15.6" 165Hz Intel Core i7 RTX 4060 16GB 1TB',
                'model' => 'G15-5530',
                'desc_ar' => 'لابتوب جيمنج قوي بنظام تبريد مستوحى من Alienware، شاشة 165 هرتز سلسة وكارت رسوميات RTX 4060 بقوة جبارة.',
                'desc_en' => '13th Gen Intel Core i7-13650HX, NVIDIA RTX 4060 8GB, 15.6" FHD 165Hz sRGB 100%, 16GB RAM, 1TB SSD.',
                'image' => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=800&auto=format&fit=crop&q=80',
                'base_price' => 49999,
                'compare_price' => 54000,
                'stores' => ['computer-house-wholesale', 'gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'رمادي داكن كوانتوم', 'color_en' => 'Dark Shadow Gray', 'hex' => '#323438', 'sig' => 'color:gray|storage:1tb', 'sku' => 'DEL-G15-4060-1TB'],
                ],
            ],
            [
                'brand' => 'dell',
                'category' => $laptops,
                'name_ar' => 'ديل انسبايرون 15 3520 معالج Core i5 الجيل الثاني عشر وذاكرة 8GB وSSD 512GB',
                'name_en' => 'Dell Inspiron 15 3520 15.6" FHD 120Hz Intel Core i5 8GB RAM 512GB SSD Carbon Black',
                'model' => 'INS-3520',
                'desc_ar' => 'أداء سلس لمهامك اليومية مع شاشة 120 هرتز ناعمة، ومفصلة لرفع اللابتوب لراحة الكتابة وتبريد أفضل.',
                'desc_en' => 'Intel Core i5-1235U, 15.6" 120Hz WVA display, ExpressCharge battery, full numeric keypad.',
                'image' => 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&auto=format&fit=crop&q=80',
                'base_price' => 18999,
                'compare_price' => 20500,
                'stores' => ['computer-house-wholesale', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أسود كربوني', 'color_en' => 'Carbon Black', 'hex' => '#1A1A1A', 'sig' => 'color:black|storage:512gb', 'sku' => 'DEL-INS3520-I5'],
                ],
            ],
            [
                'brand' => 'hp',
                'category' => $laptops,
                'name_ar' => 'إتش بي فيكتوس 15 للألعاب معالج Core i5 وكارت RTX 3050 وذاكرة 16GB وSSD 512GB',
                'name_en' => 'HP Victus 15 Gaming 15.6" 144Hz Intel Core i5-13420H RTX 3050 16GB 512GB',
                'model' => '15-fa1093dx',
                'desc_ar' => 'أفضل قيمة مقابل سعر لألعاب الكمبيوتر، شاشة 144 هرتز وصوت B&O الاحترافي ولوحة مفاتيح بإضاءة خلفية.',
                'desc_en' => 'Core i5 13th Gen, NVIDIA RTX 3050 6GB GDDR6, 144Hz FHD IPS display, dual speaker audio by B&O.',
                'image' => 'https://images.unsplash.com/photo-1525547719571-a2d4ac8945e2?w=800&auto=format&fit=crop&q=80',
                'base_price' => 31500,
                'compare_price' => 34999,
                'stores' => ['computer-house-wholesale', 'gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'فضي ميكا', 'color_en' => 'Mica Silver', 'hex' => '#424549', 'sig' => 'color:silver|storage:512gb', 'sku' => 'HP-VICTUS15-3050'],
                ],
            ],
            [
                'brand' => 'hp',
                'category' => $laptops,
                'name_ar' => 'إتش بي بافيليون 14 خفيف ونحيف معالج Core i7 وذاكرة 16GB وSSD 1TB',
                'name_en' => 'HP Pavilion 14 x360 FHD Touchscreen Core i7 16GB RAM 1TB SSD Natural Silver',
                'model' => '14-dv2052tu',
                'desc_ar' => 'لابتوب تنفيذي أنيق بهيكل معدني كامل، شاشة لمس مريحة للعين، بطارية تدوم حتى 9 ساعات وشحن سريع.',
                'desc_en' => 'Intel Core i7 12th Gen, 14" IPS micro-edge display, Audio by Bang & Olufsen, fingerprint reader.',
                'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=800&auto=format&fit=crop&q=80',
                'base_price' => 35500,
                'compare_price' => 38000,
                'stores' => ['computer-house-wholesale'],
                'variants' => [
                    ['color_ar' => 'فضي طبيعي', 'color_en' => 'Natural Silver', 'hex' => '#C8C9CE', 'sig' => 'color:silver|storage:1tb', 'sku' => 'HP-PAV14-I7-1TB'],
                ],
            ],

            // --- AUDIO & HEADPHONES ---
            [
                'brand' => 'sony',
                'category' => $audio,
                'name_ar' => 'سوني WH-1000XM5 سماعة رأس لاسلكية بخاصية إلغاء الضوضاء الفائقة',
                'name_en' => 'Sony WH-1000XM5 Wireless Industry Leading Noise Canceling Headphones Black',
                'model' => 'WH-1000XM5/B',
                'desc_ar' => 'الرائدة عالمياً في عزل الضوضاء بمعالجين V1 وQN1، بطارية 30 ساعة، ميكروفونات ذكية لمكالمات فائقة النقاء.',
                'desc_en' => 'Industry-leading noise canceling with Auto NC Optimizer, 30-hour battery, crystal clear hands-free calls.',
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&auto=format&fit=crop&q=80',
                'base_price' => 14200,
                'compare_price' => 17999,
                'stores' => ['audio-world-bustan', 'authorized-agent-store', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أسود كربوني', 'color_en' => 'Black', 'hex' => '#1A1A1A', 'sig' => 'color:black', 'sku' => 'SNY-WH1000XM5-BLK'],
                    ['color_ar' => 'فضي بلاتيني', 'color_en' => 'Silver', 'hex' => '#DCDCDC', 'sig' => 'color:silver', 'sku' => 'SNY-WH1000XM5-SLV'],
                ],
            ],
            [
                'brand' => 'sony',
                'category' => $audio,
                'name_ar' => 'سوني WF-1000XM5 سماعة أذن لاسلكية بميزة إلغاء الضوضاء وصوت Hi-Res',
                'name_en' => 'Sony WF-1000XM5 True Wireless Noise Canceling Earbuds Hi-Res Audio',
                'model' => 'WF-1000XM5',
                'desc_ar' => 'تصميم صغير ومريح للغاية، جودة صوت عالية الدقة بدون أسلاك، مقاومة لرذاذ الماء بمعيار IPX4.',
                'desc_en' => 'Best noise cancellation earbuds, Dynamic Driver X for rich vocals, multipoint connection, 24h battery.',
                'image' => 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=800&auto=format&fit=crop&q=80',
                'base_price' => 11999,
                'compare_price' => 13500,
                'stores' => ['audio-world-bustan', 'authorized-agent-store'],
                'variants' => [
                    ['color_ar' => 'أسود لامع', 'color_en' => 'Black', 'hex' => '#111111', 'sig' => 'color:black', 'sku' => 'SNY-WF1000XM5-BLK'],
                ],
            ],
            [
                'brand' => 'bose',
                'category' => $audio,
                'name_ar' => 'بوز كوايت كومفورت 45 سماعة رأس لاسلكية عازلة للضوضاء',
                'name_en' => 'Bose QuietComfort 45 Bluetooth Wireless Noise Cancelling Headphones',
                'model' => 'QC45',
                'desc_ar' => 'راحة أسطورية طوال اليوم، تقنية عزل الصوت المبتكرة، توازن صوتي مثالي عند أي مستوى صوت.',
                'desc_en' => 'Iconic quiet, comfort, and sound. TriPort acoustic architecture, 22-hour battery life, fast USB-C charge.',
                'image' => 'https://images.unsplash.com/photo-1546435770-a3e426bf472b?w=800&auto=format&fit=crop&q=80',
                'base_price' => 15500,
                'compare_price' => 18000,
                'stores' => ['audio-world-bustan'],
                'variants' => [
                    ['color_ar' => 'أسود ثلاثي', 'color_en' => 'Triple Black', 'hex' => '#1C1C1C', 'sig' => 'color:black', 'sku' => 'BOS-QC45-BLK'],
                ],
            ],
            [
                'brand' => 'jbl',
                'category' => $audio,
                'name_ar' => 'جي بي إل تيون 770NC سماعة رأس لاسلكية بصوت بيس نقي وبطارية 70 ساعة',
                'name_en' => 'JBL Tune 770NC Wireless Over-Ear Adaptive Noise Cancelling Headphones 70H Battery',
                'model' => 'JBLT770NCBLU',
                'desc_ar' => 'صوت JBL Pure Bass القوي، عزل ضوضاء متكيف، تدوم البطارية حتى 70 ساعة وشحن سريع يعطيك 3 ساعات في 5 دقائق.',
                'desc_en' => 'Adaptive Noise Cancelling with Smart Ambient, Bluetooth 5.3, hands-free calls with VoiceAware, 70H playtime.',
                'image' => 'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=800&auto=format&fit=crop&q=80',
                'base_price' => 4799,
                'compare_price' => 5500,
                'stores' => ['audio-world-bustan', 'tech-hub-abdel-aziz', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'أزرق داكن', 'color_en' => 'Blue', 'hex' => '#1C3144', 'sig' => 'color:blue', 'sku' => 'JBL-T770NC-BLU'],
                ],
            ],
            [
                'brand' => 'jbl',
                'category' => $audio,
                'name_ar' => 'جي بي إل فليب 6 مكبر صوت بلوتوث محمول مقاوم للماء IP67',
                'name_en' => 'JBL Flip 6 Portable Waterproof Bluetooth Speaker Bold Audio 12H Playtime',
                'model' => 'JBLFLIP6BLK',
                'desc_ar' => 'صوت قوي وغامر أينما ذهبت، مقاوم تماماً للماء والأتربة، بطارية 12 ساعة متواصلة مع دعم PartyBoost.',
                'desc_en' => '2-way speaker system, racetrack-shaped woofer, IP67 waterproof & dustproof, 12 hours of playtime.',
                'image' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=800&auto=format&fit=crop&q=80',
                'base_price' => 4950,
                'compare_price' => 5800,
                'stores' => ['audio-world-bustan', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'أسود نفاث', 'color_en' => 'Squad Black', 'hex' => '#212121', 'sig' => 'color:black', 'sku' => 'JBL-FLIP6-BLK'],
                ],
            ],
            [
                'brand' => 'apple',
                'category' => $audio,
                'name_ar' => 'أبل إيربودز برو الجيل الثاني بمنفذ USB-C وعزل ضوضاء مضاعف',
                'name_en' => 'Apple AirPods Pro 2nd Gen with USB-C MagSafe Charging Case',
                'model' => 'MTJV3ZM/A',
                'desc_ar' => 'شريحة H2 المتطورة، ميزة الصوت التكيفي وشفافية الصوت، تقنية الصوت المكاني المخصص، مقاومة العرق والغبار.',
                'desc_en' => 'Up to 2x more Active Noise Cancellation, Adaptive Audio, Personalized Spatial Audio, MagSafe Case with Speaker.',
                'image' => 'https://images.unsplash.com/photo-1600294037681-c80b4cb5b434?w=800&auto=format&fit=crop&q=80',
                'base_price' => 11499,
                'compare_price' => 12900,
                'stores' => ['authorized-agent-store', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أبيض لؤلؤي', 'color_en' => 'White', 'hex' => '#FFFFFF', 'sig' => 'color:white', 'sku' => 'APL-APP2-USBC'],
                ],
            ],
            [
                'brand' => 'anker',
                'category' => $audio,
                'name_ar' => 'أنكر ساوندكور لايف Q30 سماعة رأس هجينة مع عزل الضوضاء وصوت Hi-Res',
                'name_en' => 'Anker Soundcore Life Q30 Hybrid Active Noise Cancelling Headphones 40H',
                'model' => 'A3028',
                'desc_ar' => 'ثلاثة أوضاع مخصصة لعزل الضوضاء، وسائد أذن ناعمة من رغوة الذاكرة، صوت معتمد عالي الدقة وتطبيق للتحكم.',
                'desc_en' => 'Custom EQ via Soundcore app, 40 hours ANC playtime, fast 5-minute charge for 4 hours listening.',
                'image' => 'https://images.unsplash.com/photo-1545127398-14699f92334b?w=800&auto=format&fit=crop&q=80',
                'base_price' => 3199,
                'compare_price' => 3750,
                'stores' => ['audio-world-bustan', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أسود منتصف الليل', 'color_en' => 'Midnight Black', 'hex' => '#1C1C1E', 'sig' => 'color:black', 'sku' => 'ANK-Q30-BLK'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $audio,
                'name_ar' => 'سامسونج جالاكسي بودز 2 برو بصوت محيطي 360 وعزل ضوضاء ذكي',
                'name_en' => 'Samsung Galaxy Buds2 Pro True Wireless Earbuds Graphite 24-bit Hi-Fi',
                'model' => 'SM-R510N',
                'desc_ar' => 'صوت نقي 24-بت بدون ضياع، تصميم مريح وثابت بالأذن، عزل ضوضاء نشط متكيف مع المحادثات الصوتية.',
                'desc_en' => '24-bit Hi-Fi audio, 3 high SNR microphones, 360 Audio with direct multi-channel, IPX7 water resistance.',
                'image' => 'https://images.unsplash.com/photo-1627989580309-bfaf3e58af6f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 6499,
                'compare_price' => 7500,
                'stores' => ['galaxy-mobile-store', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'جرافيت داكن', 'color_en' => 'Graphite', 'hex' => '#3B3B3B', 'sig' => 'color:graphite', 'sku' => 'SAM-BUDS2PRO-GRP'],
                ],
            ],

            // --- SMART TVS & DISPLAYS ---
            [
                'brand' => 'samsung',
                'category' => $smartTvs,
                'name_ar' => 'سامسونج 65 بوصة كريستال UHD 4K شاشة ذكية مع ريسيفر داخلي وHDR10+',
                'name_en' => 'Samsung 65" Crystal UHD 4K Smart TV CU7000 with Built-in Receiver',
                'model' => 'UA65CU7000',
                'desc_ar' => 'معالج Crystal 4K يرتقي بجودة الصورة، تقنية PurColor لألوان واقعية، نظام تشغيل تايزن مع جميع تطبيقات البث.',
                'desc_en' => 'Crystal Processor 4K, PurColor, HDR, Motion Xcelerator, Tizen OS with Shahid, Netflix & YouTube built-in.',
                'image' => 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800&auto=format&fit=crop&q=80',
                'base_price' => 18999,
                'compare_price' => 26499,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz', 'al-nour-alexandria'],
                'variants' => [
                    ['color_ar' => 'أسود نحيف', 'color_en' => 'Titan Gray', 'hex' => '#2B2B2B', 'sig' => 'size:65inch', 'sku' => 'SAM-TV65-CU7000'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $smartTvs,
                'name_ar' => 'سامسونج 55 بوصة أوليد 4K شاشة ذكية بمعدل 144 هرتز ومعالج عصبي',
                'name_en' => 'Samsung 55" OLED 4K S90C Smart TV 144Hz Neural Quantum Processor',
                'model' => 'QA55S90C',
                'desc_ar' => 'سواد نقي وسطوع مبهر مع كوانتوم دوت، دعم اللعب بدقة 4K بتردد 144 هرتز، صوت دولبي أتموس واقعي.',
                'desc_en' => 'Quantum Dot OLED, Neural Quantum Processor 4K, Motion Xcelerator Turbo Pro 144Hz, Dolby Atmos.',
                'image' => 'https://images.unsplash.com/photo-1574375927938-d5a98e8ffe85?w=800&auto=format&fit=crop&q=80',
                'base_price' => 45000,
                'compare_price' => 52000,
                'stores' => ['mega-store-abdel-aziz', 'al-nour-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'تصميم ليزر نحيف', 'color_en' => 'LaserSlim', 'hex' => '#1F1F1F', 'sig' => 'size:55inch', 'sku' => 'SAM-TV55-S90C'],
                ],
            ],
            [
                'brand' => 'lg',
                'category' => $smartTvs,
                'name_ar' => 'إل جي 55 بوصة أوليد إيفو C3 شاشة سينمائية 4K بمعالج ألفا 9',
                'name_en' => 'LG 55" OLED evo C3 4K Cinema Smart TV Alpha 9 Gen 6 AI Processor',
                'model' => 'OLED55C36LC',
                'desc_ar' => 'الشاشة المفضلة للسينما والألعاب التنافسية، بكسلات ذاتية الإضاءة بنسبة تباين لانهائية، 4 منافذ HDMI 2.1.',
                'desc_en' => 'Brightness Booster, α9 AI Processor 4K Gen6, 0.1ms response time, G-Sync, FreeSync, webOS 23.',
                'image' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=800&auto=format&fit=crop&q=80',
                'base_price' => 48999,
                'compare_price' => 55000,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'رمادي داكن سينمائي', 'color_en' => 'Dark Titan', 'hex' => '#2A2C31', 'sig' => 'size:55inch', 'sku' => 'LG-OLED55-C3'],
                ],
            ],
            [
                'brand' => 'lg',
                'category' => $smartTvs,
                'name_ar' => 'إل جي 50 بوصة UHD 4K شاشة ذكية بمعالج الذكاء الاصطناعي وبلوتوث',
                'name_en' => 'LG 50" UHD 4K Smart TV UR7800 webOS 23 HDR10 Pro AI Sound',
                'model' => '50UR78006LK',
                'desc_ar' => 'ألوان زاهية وتفاصيل دقيقة بدقة 4K، ريموت سحري Magic Remote مشمول، متوافقة مع Apple AirPlay.',
                'desc_en' => 'α5 AI Processor 4K Gen6, HDR10 Pro, webOS 23 with personalized user profiles, AI Sound Virtual 5.1 up-mix.',
                'image' => 'https://images.unsplash.com/photo-1461151304267-38535e780c79?w=800&auto=format&fit=crop&q=80',
                'base_price' => 15499,
                'compare_price' => 17999,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky', 'al-nour-alexandria'],
                'variants' => [
                    ['color_ar' => 'أسود أسمنتي', 'color_en' => 'Ceramic Black', 'hex' => '#181818', 'sig' => 'size:50inch', 'sku' => 'LG-TV50-UR7800'],
                ],
            ],
            [
                'brand' => 'sony',
                'category' => $smartTvs,
                'name_ar' => 'سوني برافيا 65 بوصة 4K جوجل تي في معالج X1 وصوت X-Balanced',
                'name_en' => 'Sony Bravia 65" 4K HDR Google TV X77L Motionflow XR',
                'model' => 'KD-65X77L',
                'desc_ar' => 'معالجة صور سوني الأسطورية X-Reality PRO، واجهة Google TV سهلة وسريعة، تصميم نحيف بدون حواف تقريباً.',
                'desc_en' => '4K Processor X1, 4K X-Reality PRO upscaling, Live Color, Google TV with voice assistant, X-Balanced speaker.',
                'image' => 'https://images.unsplash.com/photo-1558888401-3cc1de77652d?w=800&auto=format&fit=crop&q=80',
                'base_price' => 24999,
                'compare_price' => 28500,
                'stores' => ['authorized-agent-store', 'al-nour-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أسود أنيق', 'color_en' => 'Hairline Black', 'hex' => '#141414', 'sig' => 'size:65inch', 'sku' => 'SNY-TV65-X77L'],
                ],
            ],
            [
                'brand' => 'hisense',
                'category' => $smartTvs,
                'name_ar' => 'هايسنس 65 بوصة 4K شاشة ذكية بنظام VIDAA وسماعات دولبي',
                'name_en' => 'Hisense 65" 4K UHD Smart TV A6K Series Frameless Design VIDAA U6',
                'model' => '65A6K',
                'desc_ar' => 'أفضل قيمة لشاشة كبيرة، دقة 4K فائقة الوضوح، سرعة فائقة في فتح التطبيقات، صوت محيطي DTS Virtual:X.',
                'desc_en' => 'Direct Full Array, Dolby Vision, DTS Virtual:X, Game Mode Plus with ALLM & VRR, VIDAA Smart OS.',
                'image' => 'https://images.unsplash.com/photo-1509281373149-e957c6296406?w=800&auto=format&fit=crop&q=80',
                'base_price' => 17499,
                'compare_price' => 20000,
                'stores' => ['al-nour-alexandria', 'mega-store-alexandria', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أسود بدون حواف', 'color_en' => 'Bezel-less Black', 'hex' => '#1F1F1F', 'sig' => 'size:65inch', 'sku' => 'HIS-TV65-A6K'],
                ],
            ],
            [
                'brand' => 'hisense',
                'category' => $smartTvs,
                'name_ar' => 'هايسنس 50 بوصة 4K شاشة ذكية فريملس مع وضع الألعاب',
                'name_en' => 'Hisense 50" 4K Smart TV 50A6K Frameless HDR10+ Dolby Audio',
                'model' => '50A6K',
                'desc_ar' => 'شاشة مثالية لغرفة المعيشة وغرف النوم، وضوح رائع وتقنية ترقية الصورة بدقة 4K مع زوايا رؤية واسعة.',
                'desc_en' => 'Pixel Tuning, 4K AI Upscaler, Sports Mode, AirPlay 2 support, Voice Remote Control.',
                'image' => 'https://images.unsplash.com/photo-1571415060716-baff5f717c37?w=800&auto=format&fit=crop&q=80',
                'base_price' => 12999,
                'compare_price' => 14800,
                'stores' => ['sawy-tech-mosky', 'al-nour-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أسود كلاسيك', 'color_en' => 'Black', 'hex' => '#212121', 'sig' => 'size:50inch', 'sku' => 'HIS-TV50-A6K'],
                ],
            ],
            [
                'brand' => 'xiaomi',
                'category' => $smartTvs,
                'name_ar' => 'شاومي سمارت تي في A برو 55 بوصة 4K أندرويد مع مساعد جوجل',
                'name_en' => 'Xiaomi Smart TV A Pro 55" 4K UHD Metallic Frame Google TV Dolby Audio',
                'model' => 'L55M8-A2ME',
                'desc_ar' => 'إطار معدني أنيق، ألوان نابضة بالحياة بدقة 4K، ريموت بلوتوث 360 درجة، وصول لآلاف التطبيقات عبر متجر جوجل.',
                'desc_en' => 'Premium metallic bezel-less design, 4K ultra HD display with MEMC, 2x12W speakers with Dolby Audio & DTS-X.',
                'image' => 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800&auto=format&fit=crop&q=80',
                'base_price' => 16499,
                'compare_price' => 18900,
                'stores' => ['tech-hub-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'إطار معدني رمادي', 'color_en' => 'Metallic Gray', 'hex' => '#4D4E53', 'sig' => 'size:55inch', 'sku' => 'XIA-TVA55-PRO'],
                ],
            ],

            // --- MAJOR HOME APPLIANCES ---
            [
                'brand' => 'lg',
                'category' => $washingMachines,
                'name_ar' => 'إل جي غسالة ملابس أوتوماتيك 8 كجم بالبخار وموتور الدفع المباشر بالذكاء الاصطناعي',
                'name_en' => 'LG Front Load Washing Machine 8KG AI DD Steam Inverter Direct Drive Silver',
                'model' => 'F4V5VYP2T',
                'desc_ar' => 'حماية الأقمشة بنسبة 18% أكثر بفضل تقنية AI DD، دورة التعقيم بالبخار تقضي على 99.9% من البكتيريا ومسببات الحساسية.',
                'desc_en' => 'AI Direct Drive motor, Steam allergy care cycle, TurboWash, tempered glass door, 10-year motor warranty.',
                'image' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=800&auto=format&fit=crop&q=80',
                'base_price' => 22499,
                'compare_price' => 25000,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz', 'al-nour-alexandria'],
                'variants' => [
                    ['color_ar' => 'فضي بلاتيني', 'color_en' => 'Platinum Silver', 'hex' => '#C4C6C9', 'sig' => 'capacity:8kg', 'sku' => 'LG-WASH8-SIL'],
                ],
            ],
            [
                'brand' => 'lg',
                'category' => $washingMachines,
                'name_ar' => 'إل جي غسالة ومجفف ملابس 10.5 كجم غسيل و7 كجم تجفيف كامل',
                'name_en' => 'LG Washer Dryer Combo 10.5KG Wash / 7KG Dry AI DD Inverter Silver',
                'model' => 'F4V9BCP2EE',
                'desc_ar' => 'غسيل وتجفيف كامل 100% في جهاز واحد دون الحاجة لنشر الملابس، تقنية TurboWash 360 السريعة في 39 دقيقة.',
                'desc_en' => '2-in-1 washer and dryer, TurboWash 360, ThinQ Wi-Fi smart control, stainless steel lifters.',
                'image' => 'https://images.unsplash.com/photo-1610557892470-55d9e80c0bce?w=800&auto=format&fit=crop&q=80',
                'base_price' => 38999,
                'compare_price' => 43000,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'فضي حجري', 'color_en' => 'Stone Silver', 'hex' => '#A8AAAD', 'sig' => 'capacity:10.5kg', 'sku' => 'LG-WASHDRY10-SIL'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $refrigerators,
                'name_ar' => 'سامسونج ثلاجة نوفروست سعة 450 لتر ديجيتال إنفرتر ستانلس ستيل',
                'name_en' => 'Samsung 450L Top Mount No-Frost Refrigerator Digital Inverter Inox',
                'model' => 'RT45K6000S8',
                'desc_ar' => 'تبريد شامل Twin Cooling Plus يحافظ على طزاجة الأطعمة لفترة أطول، موفرة للطاقة مع ضمان 20 سنة على الكمبريسور.',
                'desc_en' => 'Twin Cooling Plus with 5 conversion modes, Digital Inverter Technology, Deodorizing filter, tempered glass shelves.',
                'image' => 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=800&auto=format&fit=crop&q=80',
                'base_price' => 29500,
                'compare_price' => 33000,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz', 'al-nour-alexandria'],
                'variants' => [
                    ['color_ar' => 'ستانلس ستيل فضي', 'color_en' => 'Inox Silver', 'hex' => '#B8BABE', 'sig' => 'capacity:450l', 'sku' => 'SAM-FRIDGE450-INX'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $refrigerators,
                'name_ar' => 'سامسونج ثلاجة دولابي فرينش دور سعة 500 لتر تبريد مزدوج',
                'name_en' => 'Samsung French Door Refrigerator 500L SpaceMax Twin Cooling Inox',
                'model' => 'RF50K5910SL',
                'desc_ar' => 'تصميم فاخر بـ 4 أبواب، سعة تخزينية ضخمة بفضل تقنية SpaceMax، صانع ثلج مدمج ودرج نضارة مخصص.',
                'desc_en' => 'Triple Cooling system, FlexZone convertible compartment, Metal Cooling interior, premium flat door design.',
                'image' => 'https://images.unsplash.com/photo-1571175443880-49e1d25b2bc5?w=800&auto=format&fit=crop&q=80',
                'base_price' => 62000,
                'compare_price' => 69000,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'إينوكس نقي', 'color_en' => 'Refined Inox', 'hex' => '#9B9EA3', 'sig' => 'capacity:500l', 'sku' => 'SAM-FRIDGE500-FDR'],
                ],
            ],
            [
                'brand' => 'hisense',
                'category' => $refrigerators,
                'name_ar' => 'هايسنس ثلاجة نوفروست سعة 380 لتر مع صنبور مياه خارجي',
                'name_en' => 'Hisense 380L Top Mount Refrigerator with Water Dispenser Stainless',
                'model' => 'RT-380D4WB',
                'desc_ar' => 'موزع مياه خارجي مريح، تبريد متعدد التدفق Multi Air Flow يوزع الهواء البارد بالتساوي، مقصورات قابلة للتعديل.',
                'desc_en' => 'Built-in non-plumbed water dispenser, Multi Air Flow system, LED lighting, moisture balance crisper.',
                'image' => 'https://images.unsplash.com/photo-1536353284924-9220c431e2f4?w=800&auto=format&fit=crop&q=80',
                'base_price' => 19999,
                'compare_price' => 22900,
                'stores' => ['sawy-tech-mosky', 'al-nour-alexandria'],
                'variants' => [
                    ['color_ar' => 'ستانلس مقاوم للبصمات', 'color_en' => 'Fingerprint Resistant Stainless', 'hex' => '#AEB1B5', 'sig' => 'capacity:380l', 'sku' => 'HIS-FRIDGE380-DIS'],
                ],
            ],
            [
                'brand' => 'hisense',
                'category' => $airConditioners,
                'name_ar' => 'هايسنس تكييف سبليت 1.5 حصان إنفرتر بارد ساخن موفر للطاقة',
                'name_en' => 'Hisense 1.5 HP Inverter Split Air Conditioner Cooling & Heating',
                'model' => 'AS-12TR4S',
                'desc_ar' => 'توفير استهلاك الكهرباء حتى 60% مع تبريد فائق السرعة، فلتر 4 في 1 لتنقية الهواء، تشغيل هادئ للغاية.',
                'desc_en' => 'Full DC Inverter technology, 4-in-1 air purifying filter, Fast cooling mode, Smart self-cleaning.',
                'image' => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?w=800&auto=format&fit=crop&q=80',
                'base_price' => 21500,
                'compare_price' => 24000,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أبيض لؤلؤي', 'color_en' => 'Glossy White', 'hex' => '#FFFFFF', 'sig' => 'power:1.5hp', 'sku' => 'HIS-AC15-INV'],
                ],
            ],
            [
                'brand' => 'lg',
                'category' => $airConditioners,
                'name_ar' => 'إل جي تكييف دوال إنفرتر 2.25 حصان بارد بلازما كلاستر',
                'name_en' => 'LG Dual Inverter Air Conditioner 2.25 HP Cool with Ionizer Plasma',
                'model' => 'S4-Q18KL3AE',
                'desc_ar' => 'كمبريسور مزدوج أسرع بنسبة 40% وأكثر هدوءاً، موفر استثنائي للطاقة، حماية ضد الصدأ بتقنية Gold Fin.',
                'desc_en' => 'Dual Inverter Compressor with 10-year warranty, Plasmaster Ionizer Plus, Gold Fin anti-corrosion coating.',
                'image' => 'https://images.unsplash.com/photo-1585338107529-13afc5f02586?w=800&auto=format&fit=crop&q=80',
                'base_price' => 33500,
                'compare_price' => 37000,
                'stores' => ['al-nour-abdel-aziz', 'mega-store-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أبيض ثلجي', 'color_en' => 'Snow White', 'hex' => '#F8F9FA', 'sig' => 'power:2.25hp', 'sku' => 'LG-AC225-DUAL'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $kitchenAppliances,
                'name_ar' => 'سامسونج ميكروويف سعة 32 لتر مع شواية وسيراميك داخلي مضاد للبكتيريا',
                'name_en' => 'Samsung 32L Grill Microwave Oven Ceramic Inside Mirror Black',
                'model' => 'MG32J5133AM',
                'desc_ar' => 'شواية قوية لتحمير الأطعمة بالتساوي، طلاء سيراميكي سهل التنظيف ومقاوم للخدش، برنامج إذابة التجميد السريع.',
                'desc_en' => 'Ceramic Enamel interior with 10-year warranty, Healthy Steam cooking, Quick Defrost function, Mirror finish.',
                'image' => 'https://images.unsplash.com/photo-1574269909862-7e1d70bb8078?w=800&auto=format&fit=crop&q=80',
                'base_price' => 7499,
                'compare_price' => 8800,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أسود مرآة', 'color_en' => 'Mirror Black', 'hex' => '#1A1A1A', 'sig' => 'capacity:32l', 'sku' => 'SAM-MWO32-GRL'],
                ],
            ],

            // --- KITCHEN APPLIANCES ---
            [
                'brand' => 'tefal',
                'category' => $kitchenAppliances,
                'name_ar' => 'تيفال إيزي فراي قلاية هوائية مزدوجة سعة 8.3 لتر مع درجين منفصلين',
                'name_en' => 'Tefal Dual Easy Fry & Grill 8.3L Digital Air Fryer Stainless Steel',
                'model' => 'EY905D10',
                'desc_ar' => 'طهي وجبتين مختلفتين في نفس الوقت مع ميزة المزامنة الذكية، قلي صحي بدون زيت مع نتائج مقرمشة ولذيذة.',
                'desc_en' => 'Dual drawers (5.2L + 3.1L) with sync finish feature, 8 pre-set programs, die-cast grill plate.',
                'image' => 'https://images.unsplash.com/photo-1585670149967-b4f4da88cc9f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 11999,
                'compare_price' => 14500,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky', 'mega-store-alexandria'],
                'variants' => [
                    ['color_ar' => 'ستانلس ستيل أسود', 'color_en' => 'Stainless & Black', 'hex' => '#363738', 'sig' => 'capacity:8.3l', 'sku' => 'TEF-DUALFRY-83L'],
                ],
            ],
            [
                'brand' => 'tefal',
                'category' => $kitchenAppliances,
                'name_ar' => 'تيفال أوبتي جريل إليت شواية كهربائية ذكية بمستشعر أوتوماتيكي 2000 واط',
                'name_en' => 'Tefal OptiGrill Elite Smart Electric Grill 2000W with Thickness Sensor',
                'model' => 'GC750D30',
                'desc_ar' => 'تشخيص ذكي لسمك اللحوم وتعديل درجة الحرارة أوتوماتيكياً للوصول لمستوى الطهي المثالي (نادر، متوسط، تام).',
                'desc_en' => 'Intuitive grilling assistant, 12 automatic cooking programs, searing boost feature, dishwasher safe plates.',
                'image' => 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 13499,
                'compare_price' => 15900,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'ستانلس مصقول', 'color_en' => 'Brushed Inox', 'hex' => '#8C8E91', 'sig' => 'power:2000w', 'sku' => 'TEF-OPTIGRILL-2000W'],
                ],
            ],
            [
                'brand' => 'philips',
                'category' => $kitchenAppliances,
                'name_ar' => 'فيليبس إيسنشال إيرفراير XL قلاية هوائية رقمية سعة 6.2 لتر بتقنية Rapid Air',
                'name_en' => 'Philips Essential Airfryer XL 6.2L Digital Touchscreen Rapid Air Black',
                'model' => 'HD9270/90',
                'desc_ar' => 'دهون أقل بنسبة تصل إلى 90%، شاشة لمس مع 7 برامج مسبقة الضبط، وعاء كبير يكفي حتى 5 أفراد بلمسة واحدة.',
                'desc_en' => 'Rapid Air technology for delicious crispy results, Keep warm function, QuickClean basket, NutriU app integration.',
                'image' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=800&auto=format&fit=crop&q=80',
                'base_price' => 6999,
                'compare_price' => 8500,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky', 'al-nour-alexandria'],
                'variants' => [
                    ['color_ar' => 'أسود عميق', 'color_en' => 'Deep Black', 'hex' => '#141414', 'sig' => 'capacity:6.2l', 'sku' => 'PHI-AIRFRY-HD9270'],
                ],
            ],
            [
                'brand' => 'philips',
                'category' => $kitchenAppliances,
                'name_ar' => 'فيليبس خلاط فيفا كولكشن قوة 700 واط مع دورق زجاجي ومطحنة حبوب',
                'name_en' => 'Philips Viva Collection Blender 700W ProBlend 4 Glass Jar & Mill',
                'model' => 'HR2162/00',
                'desc_ar' => 'شفرات ProBlend 4 المسننة لجرش الثلج وخلط أصلب المكونات في ثوانٍ، دورق زجاجي مقاوم للحرارة سعة 2 لتر.',
                'desc_en' => '700W motor with multiple speed settings, 2L high-quality glass jar, pulse function, dishwasher safe parts.',
                'image' => 'https://images.unsplash.com/photo-1570222094114-d054a817e56b?w=800&auto=format&fit=crop&q=80',
                'base_price' => 2899,
                'compare_price' => 3400,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أبيض وبنفسجي خفيف', 'color_en' => 'White & Lavender', 'hex' => '#E8E8EE', 'sig' => 'power:700w', 'sku' => 'PHI-BLEND-HR2162'],
                ],
            ],
            [
                'brand' => 'philips',
                'category' => $kitchenAppliances,
                'name_ar' => 'فيليبس محضر طعام متعدد الوظائف 750 واط مع 28 وظيفة ودورق خلاط',
                'name_en' => 'Philips Daily Collection Food Processor 750W with 28+ Functions',
                'model' => 'HR7778/00',
                'desc_ar' => 'جهاز المطبخ الشامل: تقطيع، بشر، عجن، خفق، وعصر الحمضيات، ملحقات ستانلس ستيل فائقة القوة وعاء سعة 2.1 لتر.',
                'desc_en' => 'PowerChop technology, color-coded accessories, dishwasher safe parts, stainless steel disc inserts.',
                'image' => 'https://images.unsplash.com/photo-1544816155-12df9643f363?w=800&auto=format&fit=crop&q=80',
                'base_price' => 4500,
                'compare_price' => 5200,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أسود وفضي', 'color_en' => 'Black & Silver', 'hex' => '#2B2B2B', 'sig' => 'power:750w', 'sku' => 'PHI-FOODPROC-750W'],
                ],
            ],
            [
                'brand' => 'tefal',
                'category' => $kitchenAppliances,
                'name_ar' => 'تيفال حلة طهي كهربائية ذكية تيربو كويزين سعة 5 لتر ضغط رقمي',
                'name_en' => 'Tefal Turbo Cuisine Fast Multicooker Pressure Cooker 5L Digital 10 Programs',
                'model' => 'CY754830',
                'desc_ar' => 'طهي أسرع حتى 3 مرات مع الحفاظ على القيمة الغذائية، وعاء كروي حصري لتوزيع حراري متجانس، 10 برامج أوتوماتيكية.',
                'desc_en' => 'Spherical cooking bowl for tender flavorful results, intuitive single knob control, keep warm up to 24 hours.',
                'image' => 'https://images.unsplash.com/photo-1544816155-12df9643f363?w=800&auto=format&fit=crop&q=80',
                'base_price' => 5499,
                'compare_price' => 6400,
                'stores' => ['al-nour-abdel-aziz', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أسود مات', 'color_en' => 'Matte Black', 'hex' => '#1C1C1C', 'sig' => 'capacity:5l', 'sku' => 'TEF-TURBOCUIS-5L'],
                ],
            ],

            // --- GAMING & CONSOLES ---
            [
                'brand' => 'sony',
                'category' => $gaming,
                'name_ar' => 'سوني بلايستيشن 5 سليم إصدار الأقراص سعة 1 تيرابايت مع ذراع تحكم دوال سينس',
                'name_en' => 'Sony PlayStation 5 Slim Disc Edition 1TB Console with DualSense Wireless Controller',
                'model' => 'CFI-2000A01',
                'desc_ar' => 'أحدث تصميم سليم أصغر حجماً بنسبة 30% مع سعة تخزين 1 تيرابايت SSD، دعم دقة 4K بمعدل 120 هرتز وتقنية تتبع الأشعة.',
                'desc_en' => 'Ultra-high speed 1TB SSD, Ray Tracing, 4K-TV gaming at up to 120fps, HDR technology, Tempest 3D AudioTech.',
                'image' => 'https://images.unsplash.com/photo-1606813907291-d86efa9b94db?w=800&auto=format&fit=crop&q=80',
                'base_price' => 31999,
                'compare_price' => 35500,
                'stores' => ['gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'أبيض سليم', 'color_en' => 'White', 'hex' => '#FFFFFF', 'sig' => 'edition:disc|storage:1tb', 'sku' => 'SNY-PS5-SLIM-DISC'],
                ],
            ],
            [
                'brand' => 'sony',
                'category' => $gaming,
                'name_ar' => 'سوني بلايستيشن 5 سليم ديجيتال إصدار رقمي سعة 1 تيرابايت',
                'name_en' => 'Sony PlayStation 5 Slim Digital Edition 1TB SSD Gaming Console',
                'model' => 'CFI-2000B01',
                'desc_ar' => 'إصدار الألعاب الرقمية النحيف، سرعة تحميل خيالية مع محرك أقراص SSD فائق السرعة، إمكانية إضافة محرك أقراص لاحقاً.',
                'desc_en' => 'All-digital PS5 console, 1TB SSD storage, haptic feedback and adaptive triggers on DualSense controller.',
                'image' => 'https://images.unsplash.com/photo-1607604276583-eef5d076aa5f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 28499,
                'compare_price' => 31500,
                'stores' => ['gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'أبيض رقمي', 'color_en' => 'White', 'hex' => '#FFFFFF', 'sig' => 'edition:digital|storage:1tb', 'sku' => 'SNY-PS5-SLIM-DIG'],
                ],
            ],
            [
                'brand' => 'sony',
                'category' => $gaming,
                'name_ar' => 'سوني ذراع تحكم دوال سينس لاسلكي للبلايستيشن 5 باستجابة لمسية',
                'name_en' => 'Sony DualSense Wireless Controller for PlayStation 5 Midnight Black',
                'model' => 'CFI-ZCT1W',
                'desc_ar' => 'ملاحظات لمسية غامرة، مشغلات تكيفية ديناميكية، ميكروفون مدمج ومقبس سماعة رأس في تصميم مريح ومبتكر.',
                'desc_en' => 'Haptic feedback, dynamic adaptive triggers, built-in microphone, create button for epic gaming moments.',
                'image' => 'https://images.unsplash.com/photo-1592840496694-26d035b52b48?w=800&auto=format&fit=crop&q=80',
                'base_price' => 3899,
                'compare_price' => 4500,
                'stores' => ['gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'أسود منتصف الليل', 'color_en' => 'Midnight Black', 'hex' => '#141414', 'sig' => 'color:black', 'sku' => 'SNY-DS5-BLK'],
                    ['color_ar' => 'أبيض وأسود أصلي', 'color_en' => 'Classic White', 'hex' => '#F4F4F4', 'sig' => 'color:white', 'sku' => 'SNY-DS5-WHT'],
                ],
            ],
            [
                'brand' => 'sony',
                'category' => $gaming,
                'name_ar' => 'جهاز نينتندو سويتش موديل أوليد شاشة 7 بوصة باللونين النيون',
                'name_en' => 'Nintendo Switch OLED Model with Neon Red & Neon Blue Joy-Con',
                'model' => 'HEG-001',
                'desc_ar' => 'شاشة OLED مفعمة بالحيوية بمقاس 7 بوصات، حامل عريض قابل للتعديل، منفذ LAN سلكي مدمج في قاعدة الإرساء، سعة 64GB.',
                'desc_en' => '7-inch OLED screen, wide adjustable stand, enhanced audio, wired LAN port dock, 64GB internal storage.',
                'image' => 'https://images.unsplash.com/photo-1578303512597-81e6cc155b3e?w=800&auto=format&fit=crop&q=80',
                'base_price' => 17999,
                'compare_price' => 20500,
                'stores' => ['gamers-paradise-store'],
                'variants' => [
                    ['color_ar' => 'أحمر وأزرق نيون', 'color_en' => 'Neon Red & Blue', 'hex' => '#E60012', 'sig' => 'edition:oled|color:neon', 'sku' => 'NIN-SWITCH-OLED-NEO'],
                ],
            ],

            // --- ACCESSORIES & CHARGERS ---
            [
                'brand' => 'anker',
                'category' => $accessories,
                'name_ar' => 'أنكر 735 شاحن سريع GaNPrime بقدرة 65 واط و3 منافذ شحن ذكي',
                'name_en' => 'Anker 735 Charger GaNPrime 65W 3-Port Fast Wall Charger Black',
                'model' => 'A2668',
                'desc_ar' => 'شحن هاتفك واللابتوب والتابلت معاً في وقت واحد، تقنية GaNPrime الموفرة للطاقة والأكثر أماناً وحماية من الحرارة.',
                'desc_en' => 'Power 3 devices simultaneously, PowerIQ 4.0 with Dynamic Power Distribution, ActiveShield 2.0 temperature monitoring.',
                'image' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=800&auto=format&fit=crop&q=80',
                'base_price' => 2199,
                'compare_price' => 2650,
                'stores' => ['tech-hub-abdel-aziz', 'smart-zone-el-bustan', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أسود فحمي', 'color_en' => 'Black', 'hex' => '#1F1F1F', 'sig' => 'power:65w|color:black', 'sku' => 'ANK-735-65W-BLK'],
                ],
            ],
            [
                'brand' => 'anker',
                'category' => $accessories,
                'name_ar' => 'أنكر ماج جو محطة شحن لاسلكية 3 في 1 متوافقة مع ماج سيف قابلة للطي',
                'name_en' => 'Anker MagGo 3-in-1 Wireless Charging Station Qi2 15W MagSafe Foldable',
                'model' => 'A2557',
                'desc_ar' => 'شحن فائق السرعة بقدرة 15 واط بمعيار Qi2 للآيفون، وساعة أبل، وإيربودز في آن واحد، حجم فائق الصغر ملائم للسفر.',
                'desc_en' => 'Ultra-fast 15W wireless charging with Qi2 certification, Apple Watch fast charging certified, ultra-compact foldable.',
                'image' => 'https://images.unsplash.com/photo-1622445268045-3f0449557b42?w=800&auto=format&fit=crop&q=80',
                'base_price' => 4500,
                'compare_price' => 5200,
                'stores' => ['authorized-agent-store', 'smart-zone-el-bustan'],
                'variants' => [
                    ['color_ar' => 'أبيض ثلجي', 'color_en' => 'White', 'hex' => '#FFFFFF', 'sig' => 'color:white', 'sku' => 'ANK-MAGGO-3IN1-WHT'],
                ],
            ],
            [
                'brand' => 'xiaomi',
                'category' => $accessories,
                'name_ar' => 'شاومي شاحن سريع 33 واط مع كابل تايب سي شحن توربو أصلي',
                'name_en' => 'Xiaomi 33W Fast Charger Wall Adapter with Type-C Cable Original Turbo',
                'model' => 'MDY-11-EZ',
                'desc_ar' => 'يدعم تقنية Mi Turbo Charge لشحن هواتف شاومي وريدمي بسرعة فائقة، حماية ذكية متعددة ضد التيار الزائد.',
                'desc_en' => '33W max output, supports QC3.0, durable flame retardant casing, compact travel size.',
                'image' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=800&auto=format&fit=crop&q=80',
                'base_price' => 650,
                'compare_price' => 850,
                'stores' => ['smart-zone-el-bustan', 'sawy-tech-mosky'],
                'variants' => [
                    ['color_ar' => 'أبيض ناصع', 'color_en' => 'White', 'hex' => '#FFFFFF', 'sig' => 'power:33w', 'sku' => 'XIA-33W-CHG-WHT'],
                ],
            ],
            [
                'brand' => 'samsung',
                'category' => $accessories,
                'name_ar' => 'سامسونج شاحن جداري فائق السرعة 25 واط منفذ Type-C أصلي بالضمان',
                'name_en' => 'Samsung 25W Super Fast Wall Charger Type-C Adapter Original Black',
                'model' => 'EP-TA800N',
                'desc_ar' => 'الشاحن المعتمد لجميع هواتف سلسلة Galaxy S وA، شحن فائق السرعة مع استهلاك طاقة شبه معدوم في وضع الاستعداد.',
                'desc_en' => 'Super Fast Charging max 25W with USB PD 3.0 PPS, safe and steady charging performance.',
                'image' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=800&auto=format&fit=crop&q=80',
                'base_price' => 799,
                'compare_price' => 999,
                'stores' => ['galaxy-mobile-store', 'tech-hub-abdel-aziz'],
                'variants' => [
                    ['color_ar' => 'أسود ليلي', 'color_en' => 'Black', 'hex' => '#1F1F1F', 'sig' => 'power:25w', 'sku' => 'SAM-25W-TA800-BLK'],
                ],
            ],
        ];

        // Seed products, variants, and listings with per-color inventory
        foreach ($productsCatalog as $pIndex => $pData) {
            $brandModel = $brandModels[$pData['brand']] ?? null;

            $colorsArray = [];
            foreach ($pData['variants'] as $v) {
                if (! empty($v['hex'])) {
                    $colorsArray[] = [
                        'name' => $v['color_ar'] ?? ($v['color_en'] ?? 'Standard'),
                        'name_ar' => $v['color_ar'] ?? null,
                        'name_en' => $v['color_en'] ?? null,
                        'hex' => strtoupper($v['hex']),
                    ];
                }
            }
            $colorVariantState = ! empty($colorsArray) ? 'normalized' : 'none';

            $product = Product::firstOrCreate(
                ['model' => $pData['model']],
                [
                    'public_id' => (string) Str::ulid(),
                    'brand_id' => $brandModel?->id,
                    'primary_category_id' => $pData['category']->id,
                    'name_ar' => $pData['name_ar'],
                    'name_en' => $pData['name_en'],
                    'colors' => $colorsArray ?: null,
                    'color_variant_state' => $colorVariantState,
                    'description_ar' => $pData['desc_ar'],
                    'description_en' => $pData['desc_en'],
                    'catalog_status' => CatalogStatus::Active,
                ]
            );

            $product->update([
                'colors' => $colorsArray ?: null,
                'color_variant_state' => $colorVariantState,
            ]);

            // Connect in product_categories pivot
            DB::table('product_categories')->updateOrInsert(
                ['product_id' => $product->id, 'category_id' => $pData['category']->id],
                ['updated_at' => now(), 'created_at' => now()]
            );

            // Variants
            foreach ($pData['variants'] as $vIndex => $vData) {
                $variant = ProductVariant::firstOrCreate(
                    ['canonical_sku' => $vData['sku']],
                    [
                        'public_id' => (string) Str::ulid(),
                        'product_id' => $product->id,
                        'gtin' => '622'.str_pad((string) ($pIndex * 100 + $vIndex + 1000), 10, '0', STR_PAD_LEFT),
                        'option_signature' => $vData['sig'],
                        'color_name_ar' => $vData['color_ar'] ?? null,
                        'color_name_en' => $vData['color_en'] ?? null,
                        'color_hex' => $vData['hex'] ?? null,
                        'status' => 'active',
                    ]
                );

                // Create listings for this variant across the designated stores
                foreach ($pData['stores'] as $storeSlug) {
                    if (! isset($storesMap[$storeSlug])) {
                        continue;
                    }

                    $storeObj = $storesMap[$storeSlug]['store'];
                    $merchantObj = $storesMap[$storeSlug]['merchant'];

                    // Slight price variation between stores (+/- 1-3%)
                    $priceMod = 1.0 + (rand(-15, 15) / 1000.0);
                    $finalPrice = round($pData['base_price'] * $priceMod, -1);

                    // Deterministic stock allocation:
                    // For demo out-of-stock experience, set specific variant in specific store to 0
                    if ($pData['model'] === 'A3296' && ($vData['hex'] ?? '') === '#232323' && $storeSlug === 'authorized-agent-store') {
                        $stock = 0; // Black Titanium out of stock at Authorized Agent
                    } elseif ($pData['model'] === 'CFI-ZCT1W' && ($vData['hex'] ?? '') === '#141414' && $storeSlug === 'gamers-paradise-store') {
                        $stock = 0; // Midnight Black out of stock at Gamers Paradise
                    } elseif ($pData['model'] === 'SM-S928B' && ($vData['hex'] ?? '') === '#2B2B2B' && $storeSlug === 'galaxy-mobile-store') {
                        $stock = 0; // Titanium Black out of stock at Galaxy Mobile
                    } else {
                        $stock = rand(8, 35);
                    }

                    $listing = Listing::firstOrCreate(
                        [
                            'store_id' => $storeObj->id,
                            'product_variant_id' => $variant->id,
                        ],
                        [
                            'public_id' => (string) Str::ulid(),
                            'merchant_id' => $merchantObj->id,
                            'seller_sku' => $storeSlug.'-'.$variant->canonical_sku,
                            'price' => $finalPrice,
                            'compare_at_price' => $pData['compare_price'] ?? null,
                            'currency' => 'EGP',
                            'condition' => ProductCondition::New,
                            'status' => ListingStatus::Active,
                            'visibility' => ListingVisibility::Public,
                            'stock_quantity' => $stock,
                        ]
                    );

                    $listing->update([
                        'stock_quantity' => $stock,
                    ]);

                    // Listing media
                    ListingMedia::firstOrCreate(
                        ['listing_id' => $listing->id, 'sort_order' => 0],
                        ['object_key' => $pData['image']]
                    );

                    // Listing warranty
                    ListingWarranty::firstOrCreate(
                        ['listing_id' => $listing->id],
                        [
                            'warranty_type' => 'manufacturer',
                            'months' => 12,
                            'terms_ar' => 'ضمان محلي معتمد من الوكيل الرسمي لمدة عام كامل ضد عيوب الصناعة مع استبدال فوري خلال أول 14 يوماً.',
                            'terms_en' => '12 Months official agent warranty against manufacturing defects with 14-day replacement policy.',
                        ]
                    );
                }
            }
        }

        // Clean up incompatible legacy seed listings (e.g. gaming products listed in non-gaming stores)
        $gamingStoreId = $storesMap['gamers-paradise-store']['store']->id ?? null;
        if ($gamingStoreId && isset($gaming) && $gaming) {
            $incompatibleListingIds = Listing::whereHas('variant.product', function ($q) use ($gaming) {
                $q->where('primary_category_id', $gaming->id);
            })->where('store_id', '!=', $gamingStoreId)->pluck('id');

            if ($incompatibleListingIds->isNotEmpty()) {
                ListingWarranty::whereIn('listing_id', $incompatibleListingIds)->delete();
                ListingMedia::whereIn('listing_id', $incompatibleListingIds)->delete();
                Listing::whereIn('id', $incompatibleListingIds)->delete();
            }
        }

        $this->call(CategoryCoverageMarketplaceSeeder::class);
    }
}
