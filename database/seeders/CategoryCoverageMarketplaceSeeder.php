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

class CategoryCoverageMarketplaceSeeder extends Seeder
{
    /**
     * Seed additional merchants, stores, store types, and products to cover all marketplace categories.
     */
    public function run(): void
    {
        $cairo = Governorate::where('code', 'CAI')->first() ?? Governorate::first();
        $alex = Governorate::where('code', 'ALX')->first() ?? $cairo;

        $cairoCity = City::where('governorate_id', $cairo?->id)->first() ?? City::first();
        $alexCity = City::where('governorate_id', $alex?->id)->first() ?? $cairoCity;

        $markets = Market::all()->keyBy('slug');
        $fallbackMarket = $markets->get('el-ataba') ?? $markets->first();

        $resolveMarket = static fn (string $slug): ?Market => $markets->get($slug) ?? $fallbackMarket;

        $categories = Category::all()->keyBy('slug');

        // Ensure StoreTypes exist and cover every category
        $storeTypeDefinitions = [
            'fashion-boutique' => [
                'name_ar' => 'أزياء وملابس وأحذية',
                'name_en' => 'Clothing, Fashion & Shoes',
                'icon' => 'sparkles',
                'sort_order' => 4,
                'categories' => [
                    'fashion-clothing' => true,
                    'mens-clothing' => false,
                    'womens-clothing' => false,
                    'kids-clothing' => false,
                ],
            ],
            'home-furniture' => [
                'name_ar' => 'أثاث وديكور منزلي',
                'name_en' => 'Home Living & Furniture',
                'icon' => 'home',
                'sort_order' => 5,
                'categories' => [
                    'furniture-home-decor' => true,
                    'textiles-fabrics' => true,
                ],
            ],
            'beauty-fragrance' => [
                'name_ar' => 'عطور ومستحضرات تجميل',
                'name_en' => 'Beauty & Fragrances',
                'icon' => 'heart',
                'sort_order' => 6,
                'categories' => [
                    'beauty-personal-care' => true,
                ],
            ],
            'footwear-leather' => [
                'name_ar' => 'أحذية ومصنوعات جلدية',
                'name_en' => 'Footwear & Leather Goods',
                'icon' => 'shopping-bag',
                'sort_order' => 7,
                'categories' => [
                    'footwear-leather' => true,
                ],
            ],
            'automotive-parts' => [
                'name_ar' => 'قطع غيار السيارات والإكسسوارات',
                'name_en' => 'Automotive Parts & Accessories',
                'icon' => 'wrench-screwdriver',
                'sort_order' => 8,
                'categories' => [
                    'automotive-parts' => true,
                ],
            ],
            'tools-hardware' => [
                'name_ar' => 'العدد والأدوات ومستلزمات الصيانة',
                'name_en' => 'Tools & Hardware',
                'icon' => 'wrench',
                'sort_order' => 9,
                'categories' => [
                    'tools-hardware' => true,
                ],
            ],
            'books-stationery' => [
                'name_ar' => 'الكتب والأدوات المكتبية',
                'name_en' => 'Books & Stationery',
                'icon' => 'book-open',
                'sort_order' => 10,
                'categories' => [
                    'books-literature' => true,
                    'stationery-office' => true,
                ],
            ],
            'crafts-gifts' => [
                'name_ar' => 'الحرف اليدوية والمجوهرات والهدايا',
                'name_en' => 'Crafts, Jewelry & Gifts',
                'icon' => 'gift',
                'sort_order' => 11,
                'categories' => [
                    'crafts-jewelry-gifts' => true,
                ],
            ],
            'sports-outdoors' => [
                'name_ar' => 'الرياضة واللياقة والرحلات',
                'name_en' => 'Sports & Outdoors',
                'icon' => 'trophy',
                'sort_order' => 12,
                'categories' => [
                    'sports-outdoors' => true,
                ],
            ],
            'baby-toys' => [
                'name_ar' => 'مستلزمات الأطفال والألعاب',
                'name_en' => 'Baby Care & Toys',
                'icon' => 'puzzle-piece',
                'sort_order' => 13,
                'categories' => [
                    'baby-toys' => true,
                ],
            ],
        ];

        $storeTypes = [];
        foreach ($storeTypeDefinitions as $slug => $def) {
            $storeType = StoreType::firstOrCreate(
                ['slug' => $slug],
                [
                    'public_id' => (string) Str::ulid(),
                    'name_ar' => $def['name_ar'],
                    'name_en' => $def['name_en'],
                    'icon' => $def['icon'],
                    'is_active' => true,
                    'sort_order' => $def['sort_order'],
                ]
            );

            $syncCats = [];
            foreach ($def['categories'] as $catSlug => $includeDesc) {
                if (isset($categories[$catSlug])) {
                    $syncCats[$categories[$catSlug]->id] = ['include_descendants' => $includeDesc];
                }
            }
            if (! empty($syncCats)) {
                $storeType->categories()->syncWithoutDetaching($syncCats);
            }

            $storeTypes[$slug] = $storeType;
        }

        // Brands for the new categories
        $brandsList = [
            'Cottonil' => 'cottonil',
            'Town Team' => 'town-team',
            'Concrete' => 'concrete',
            'Activ' => 'activ',
            'Clarks' => 'clarks',
            'IKEA' => 'ikea',
            'El-Araby Home' => 'el-araby-home',
            'Bosch' => 'bosch',
            'Total Tools' => 'total-tools',
            'Castrol' => 'castrol',
            'Dar El-Shorouk' => 'dar-el-shorouk',
            'Faber-Castell' => 'faber-castell',
            'Khan Heritage' => 'khan-heritage',
            'L\'Oréal' => 'loreal',
            'Nivea' => 'nivea',
            'Nike' => 'nike',
            'Adidas' => 'adidas',
            'Chicco' => 'chicco',
            'LEGO' => 'lego',
        ];

        $brandModels = [];
        foreach ($brandsList as $name => $slug) {
            $brandModels[$slug] = Brand::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        // Additional Merchants & Stores covering every remaining category
        $merchantsConfig = [
            [
                'user_email' => 'merchant11@shoppingstreets.eg',
                'user_name' => 'أحمد الشناوي (دار الأناقة)',
                'display_name' => 'دار الأناقة للأزياء (Dar El-Anaka Fashion)',
                'legal_name' => 'شركة دار الأناقة لتجارة الملابس الجاهزة ش.ذ.م.م',
                'type' => BusinessType::Both,
                'desc' => 'أحدث صيحات الملابس الرجالية والنسائية بخامات قطنية مصرية فاخرة في وكالة البلح والإسكندرية.',
                'stores' => [
                    [
                        'name_ar' => 'دار الأناقة - فرع وكالة البلح',
                        'name_en' => 'Dar El-Anaka - Wekalet El-Balah',
                        'slug' => 'dar-el-anaka-wekala',
                        'market' => $resolveMarket('wekalet-el-balah'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['fashion-boutique'],
                        'category_slugs' => ['fashion-clothing', 'mens-clothing', 'womens-clothing'],
                        'primary_category_slug' => 'fashion-clothing',
                        'district' => 'وكالة البلح - بولاق أبو العلا',
                        'phone' => '+201020000013',
                    ],
                    [
                        'name_ar' => 'دار الأناقة - فرع المنشية بالإسكندرية',
                        'name_en' => 'Dar El-Anaka - El Mansheya Alex',
                        'slug' => 'dar-el-anaka-alex',
                        'market' => $resolveMarket('el-mansheya-market'),
                        'gov' => $alex,
                        'city' => $alexCity,
                        'store_type' => $storeTypes['fashion-boutique'],
                        'category_slugs' => ['fashion-clothing', 'mens-clothing', 'womens-clothing'],
                        'primary_category_slug' => 'womens-clothing',
                        'district' => 'ميدان المنشية - الإسكندرية',
                        'phone' => '+201020000014',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant12@shoppingstreets.eg',
                'user_name' => 'سارة محمود (كيدز لاند)',
                'display_name' => 'كيدز لاند للملابس (Kids Land Apparel)',
                'legal_name' => 'مؤسسة كيدز لاند لملابس الأطفال',
                'type' => BusinessType::Retail,
                'desc' => 'ملابس أطفال قطنية مريحة وعصرية لجميع الأعمار بأسعار الجملة والقطاعي.',
                'stores' => [
                    [
                        'name_ar' => 'كيدز لاند - سوق الموسكي',
                        'name_en' => 'Kids Land - El Mosky Market',
                        'slug' => 'kids-land-mosky',
                        'market' => $resolveMarket('el-mosky-market'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['fashion-boutique'],
                        'category_slugs' => ['fashion-clothing', 'kids-clothing'],
                        'primary_category_slug' => 'kids-clothing',
                        'district' => 'سوق الموسكي - وسط البلد',
                        'phone' => '+201020000015',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant13@shoppingstreets.eg',
                'user_name' => 'كريم عبد الحميد (العميد للجلود)',
                'display_name' => 'العميد للأحذية والجلود (El-Ameed Leather)',
                'legal_name' => 'مصنع ومعارض العميد للمصنوعات الجلدية',
                'type' => BusinessType::Both,
                'desc' => 'أحذية جلد طبيعي وحقائب ومحافظ مصنوعة يدوياً بأعلى جودة في قلب العتبة.',
                'stores' => [
                    [
                        'name_ar' => 'العميد للأحذية والجلود - العتبة',
                        'name_en' => 'El-Ameed Leather - El Ataba',
                        'slug' => 'el-ameed-leather-ataba',
                        'market' => $resolveMarket('el-ataba'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['footwear-leather'],
                        'category_slugs' => ['footwear-leather'],
                        'primary_category_slug' => 'footwear-leather',
                        'district' => 'ميدان العتبة - القاهرة',
                        'phone' => '+201020000016',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant14@shoppingstreets.eg',
                'user_name' => 'م. وليد المنصور (معارض المناصرة)',
                'display_name' => 'معارض المناصرة للأثاث (Manasra Home Furniture)',
                'legal_name' => 'شركة المناصرة للأثاث والديكور المنزلي',
                'type' => BusinessType::Both,
                'desc' => 'أثاث منزلي مودرن وكلاسيك، غرف معيشة وطاولات وديكورات خشبية من سوق المناصرة.',
                'stores' => [
                    [
                        'name_ar' => 'معارض المناصرة للأثاث والديكور',
                        'name_en' => 'Manasra Home Furniture & Decor',
                        'slug' => 'manasra-home-decor',
                        'market' => $resolveMarket('souq-el-manasra'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['home-furniture'],
                        'category_slugs' => ['furniture-home-decor'],
                        'primary_category_slug' => 'furniture-home-decor',
                        'district' => 'سوق المناصرة - العتبة',
                        'phone' => '+201020000017',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant15@shoppingstreets.eg',
                'user_name' => 'الحاج مصطفى الغوري (بيت الغورية)',
                'display_name' => 'بيت الغورية للأقمشة والمفروشات (Ghouriya Textiles)',
                'legal_name' => 'شركة بيت الغورية للمنسوجات والمفروشات',
                'type' => BusinessType::Wholesale,
                'desc' => 'أرقى الأقمشة القطنية، المفروشات المنزلية، والستائر والملاءات الفندقية من الغورية.',
                'stores' => [
                    [
                        'name_ar' => 'بيت الغورية للأقمشة والمفروشات',
                        'name_en' => 'Ghouriya Textiles & Fabrics House',
                        'slug' => 'ghouriya-textiles-house',
                        'market' => $resolveMarket('al-ghouriya'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['home-furniture'],
                        'category_slugs' => ['textiles-fabrics', 'furniture-home-decor'],
                        'primary_category_slug' => 'textiles-fabrics',
                        'district' => 'حي الغورية - الأزهر',
                        'phone' => '+201020000018',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant16@shoppingstreets.eg',
                'user_name' => 'عمرو صلاح (التوفيقية أوتو)',
                'display_name' => 'التوفيقية أوتو بارتس (Tawfiqia Auto Parts)',
                'legal_name' => 'مؤسسة التوفيقية لقطع غيار السيارات',
                'type' => BusinessType::Both,
                'desc' => 'قطع غيار السيارات الأصلية، الزيوت، البطاريات، وإكسسوارات السيارات بوسط البلد.',
                'stores' => [
                    [
                        'name_ar' => 'التوفيقية أوتو بارتس - سوق التوفيقية',
                        'name_en' => 'Tawfiqia Auto Parts - Main Branch',
                        'slug' => 'tawfiqia-auto-parts',
                        'market' => $resolveMarket('el-tawfiqia'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['automotive-parts'],
                        'category_slugs' => ['automotive-parts'],
                        'primary_category_slug' => 'automotive-parts',
                        'district' => 'سوق التوفيقية - وسط البلد',
                        'phone' => '+201020000019',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant17@shoppingstreets.eg',
                'user_name' => 'م. سامح نبيل (الورشة للعدد)',
                'display_name' => 'الورشة للعدد والأدوات (El-Warsha Tools)',
                'legal_name' => 'شركة الورشة للمعدات والعدد الهندسية',
                'type' => BusinessType::Both,
                'desc' => 'شنيور كهربائي، عدد يدوية، ومستلزمات الصيانة والورش من أكبر الماركات العالمية.',
                'stores' => [
                    [
                        'name_ar' => 'الورشة للعدد والأدوات - العتبة',
                        'name_en' => 'El-Warsha Tools & Hardware - El Ataba',
                        'slug' => 'el-warsha-tools-ataba',
                        'market' => $resolveMarket('el-ataba'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['tools-hardware'],
                        'category_slugs' => ['tools-hardware'],
                        'primary_category_slug' => 'tools-hardware',
                        'district' => 'شارع الجمهورية - العتبة',
                        'phone' => '+201020000020',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant18@shoppingstreets.eg',
                'user_name' => 'أ. يحيى الرشيدي (مكتبة الأزبكية)',
                'display_name' => 'مكتبة الأزبكية التراثية (Azbakeya Heritage Books)',
                'legal_name' => 'دار ومكتبة الأزبكية للنشر والتوزيع',
                'type' => BusinessType::Retail,
                'desc' => 'أحدث الروايات العربية والعالمية، كتب التاريخ والفكر والمراجع الثقافية من سور الأزبكية.',
                'stores' => [
                    [
                        'name_ar' => 'مكتبة الأزبكية التراثية - سور الأزبكية',
                        'name_en' => 'Azbakeya Heritage Books Market',
                        'slug' => 'azbakeya-heritage-books',
                        'market' => $resolveMarket('azbakeya-book-market'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['books-stationery'],
                        'category_slugs' => ['books-literature'],
                        'primary_category_slug' => 'books-literature',
                        'district' => 'سور الأزبكية - العتبة',
                        'phone' => '+201020000021',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant19@shoppingstreets.eg',
                'user_name' => 'مينا جرجس (مؤسسة الفجالة)',
                'display_name' => 'مؤسسة الفجالة للأدوات المكتبية (Fagala Stationery)',
                'legal_name' => 'مؤسسة الفجالة للتجارة والأدوات المدرسية',
                'type' => BusinessType::Both,
                'desc' => 'جميع الأدوات المكتبية والمدرسية والهندسية وأدوات الرسم بأسعار الجملة من الفجالة.',
                'stores' => [
                    [
                        'name_ar' => 'مؤسسة الفجالة للأدوات المكتبية والمدرسية',
                        'name_en' => 'Fagala Stationery & Office Hub',
                        'slug' => 'fagala-stationery-hub',
                        'market' => $resolveMarket('fagala'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['books-stationery'],
                        'category_slugs' => ['stationery-office', 'books-literature'],
                        'primary_category_slug' => 'stationery-office',
                        'district' => 'شارع الفجالة - رمسيس',
                        'phone' => '+201020000022',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant20@shoppingstreets.eg',
                'user_name' => 'حسين الباز (تحف خان الخليلي)',
                'display_name' => 'تحف خان الخليلي (Khan El-Khalili Artisans)',
                'legal_name' => 'بازار تحف خان الخليلي للمشغولات اليدوية',
                'type' => BusinessType::Retail,
                'desc' => 'مشغولات نحاسية وفضية، مجوهرات يدوية، فوانيس وهدايا تراثية أصيلة من خان الخليلي.',
                'stores' => [
                    [
                        'name_ar' => 'تحف خان الخليلي للمشغولات والهدايا',
                        'name_en' => 'Khan El-Khalili Artisans & Gifts',
                        'slug' => 'khan-el-khalili-artisans',
                        'market' => $resolveMarket('khan-el-khalili'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['crafts-gifts'],
                        'category_slugs' => ['crafts-jewelry-gifts'],
                        'primary_category_slug' => 'crafts-jewelry-gifts',
                        'district' => 'خان الخليلي - الحسين',
                        'phone' => '+201020000023',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant21@shoppingstreets.eg',
                'user_name' => 'نادية فريد (رويال بيوتي)',
                'display_name' => 'رويال بيوتي للعطور والتجميل (Royal Beauty)',
                'legal_name' => 'شركة رويال بيوتي لمستحضرات التجميل والعطور',
                'type' => BusinessType::Retail,
                'desc' => 'منتجات العناية بالبشرة والشعر والعطور الأصلية من أشهر الماركات العالمية.',
                'stores' => [
                    [
                        'name_ar' => 'رويال بيوتي للعطور والتجميل - الموسكي',
                        'name_en' => 'Royal Beauty & Fragrances - El Mosky',
                        'slug' => 'royal-beauty-mosky',
                        'market' => $resolveMarket('el-mosky-market'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['beauty-fragrance'],
                        'category_slugs' => ['beauty-personal-care'],
                        'primary_category_slug' => 'beauty-personal-care',
                        'district' => 'سوق الموسكي - القاهرة',
                        'phone' => '+201020000024',
                    ],
                    [
                        'name_ar' => 'رويال بيوتي - فرع المنشية بالإسكندرية',
                        'name_en' => 'Royal Beauty - El Mansheya Alex',
                        'slug' => 'royal-beauty-alex',
                        'market' => $resolveMarket('el-mansheya-market'),
                        'gov' => $alex,
                        'city' => $alexCity,
                        'store_type' => $storeTypes['beauty-fragrance'],
                        'category_slugs' => ['beauty-personal-care'],
                        'primary_category_slug' => 'beauty-personal-care',
                        'district' => 'محطة الرمل والمنشية - الإسكندرية',
                        'phone' => '+201020000025',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant22@shoppingstreets.eg',
                'user_name' => 'كابتن شريف رمزي (أبطال الرياضة)',
                'display_name' => 'أبطال الرياضة (Champions Sports & Outdoors)',
                'legal_name' => 'شركة أبطال الرياضة للمعدات والملابس الرياضية',
                'type' => BusinessType::Retail,
                'desc' => 'أدوات اللياقة البدنية، الملابس والأحذية الرياضية، ومعدات الرحلات والتخييم.',
                'stores' => [
                    [
                        'name_ar' => 'أبطال الرياضة - فرع العتبة',
                        'name_en' => 'Champions Sports & Outdoors - El Ataba',
                        'slug' => 'champions-sports-ataba',
                        'market' => $resolveMarket('el-ataba'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['sports-outdoors'],
                        'category_slugs' => ['sports-outdoors'],
                        'primary_category_slug' => 'sports-outdoors',
                        'district' => 'وسط البلد - العتبة',
                        'phone' => '+201020000026',
                    ],
                ],
            ],
            [
                'user_email' => 'merchant23@shoppingstreets.eg',
                'user_name' => 'هبة الله طارق (عالم الطفولة)',
                'display_name' => 'عالم الطفولة والألعاب (ToyBox & Baby Care)',
                'legal_name' => 'مؤسسة عالم الطفولة لمستلزمات الأطفال والألعاب',
                'type' => BusinessType::Both,
                'desc' => 'عربات أطفال، مستلزمات الرضع، وألعاب تعليمية وتركيبية آمنة لجميع الأعمار.',
                'stores' => [
                    [
                        'name_ar' => 'عالم الطفولة والألعاب - الموسكي',
                        'name_en' => 'ToyBox & Baby Care - El Mosky',
                        'slug' => 'toybox-baby-mosky',
                        'market' => $resolveMarket('el-mosky-market'),
                        'gov' => $cairo,
                        'city' => $cairoCity,
                        'store_type' => $storeTypes['baby-toys'],
                        'category_slugs' => ['baby-toys'],
                        'primary_category_slug' => 'baby-toys',
                        'district' => 'سوق الموسكي - العتبة',
                        'phone' => '+201020000027',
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
                        'market_id' => $sConf['market']?->id,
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

                // Sync store_categories pivot
                $syncData = [];
                foreach ($sConf['category_slugs'] as $catSlug) {
                    if (isset($categories[$catSlug])) {
                        $syncData[$categories[$catSlug]->id] = [
                            'is_primary' => ($catSlug === $sConf['primary_category_slug']),
                        ];
                    }
                }
                if (! empty($syncData)) {
                    $store->categories()->syncWithoutDetaching($syncData);
                }

                $storesMap[$sConf['slug']] = [
                    'store' => $store,
                    'merchant' => $merchant,
                ];

                DB::table('store_locations')->updateOrInsert(
                    ['store_id' => $store->id],
                    [
                        'address_text' => $sConf['district'].' - '.$sConf['name_ar'],
                        'latitude' => $sConf['market']?->latitude ?? 30.05,
                        'longitude' => $sConf['market']?->longitude ?? 31.25,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                for ($d = 0; $d <= 6; $d++) {
                    DB::table('store_hours')->updateOrInsert(
                        ['store_id' => $store->id, 'weekday' => $d],
                        [
                            'opens_at' => '10:00:00',
                            'closes_at' => '22:30:00',
                            'is_closed' => ($d === 5),
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        }

        // Backfill store_categories for any existing stores that don't have entries yet
        Store::with('storeType.categories')->each(function (Store $store): void {
            if ($store->categories()->exists() || ! $store->storeType) {
                return;
            }
            $typeCategoryIds = $store->storeType->categories()->pluck('categories.id')->all();
            if (empty($typeCategoryIds)) {
                return;
            }
            $syncData = [];
            foreach ($typeCategoryIds as $index => $catId) {
                $syncData[$catId] = ['is_primary' => $index === 0];
            }
            $store->categories()->syncWithoutDetaching($syncData);
        });

        // Products covering every missing category
        $productsCatalog = [
            // --- MEN'S CLOTHING ---
            [
                'brand' => 'town-team',
                'category' => $categories->get('mens-clothing'),
                'name_ar' => 'جاكيت كاجوال رجالي مبطن مقاوم للماء - تاون تيم',
                'name_en' => 'Town Team Men Padded Water-Resistant Casual Jacket',
                'model' => 'TT-JKT-M01',
                'desc_ar' => 'جاكيت رجالي عملي بخامة عالية الجودة وتصميم عصري مناسب للخريف والشتاء.',
                'desc_en' => 'Comfortable water-resistant men jacket with modern tailored fit.',
                'image' => 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1499,
                'compare_price' => 1850,
                'stores' => ['dar-el-anaka-wekala', 'dar-el-anaka-alex'],
                'variants' => [
                    ['color_ar' => 'كحلي', 'color_en' => 'Navy Blue', 'hex' => '#1B2A4A', 'sig' => 'color:navy|size:L', 'sku' => 'TT-JKT-M01-NVY-L'],
                    ['color_ar' => 'زيتوني', 'color_en' => 'Olive Green', 'hex' => '#4A5D3F', 'sig' => 'color:olive|size:XL', 'sku' => 'TT-JKT-M01-OLV-XL'],
                ],
            ],
            [
                'brand' => 'concrete',
                'category' => $categories->get('mens-clothing'),
                'name_ar' => 'قميص قطن مصري 100% سليم فيت رجالي - كونكريت',
                'name_en' => 'Concrete 100% Egyptian Cotton Slim Fit Men Shirt',
                'model' => 'CON-SHT-M02',
                'desc_ar' => 'قميص كلاسيكي وكاجوال مصنوع من القطن المصري الفاخر طويل التيلة.',
                'desc_en' => 'Tailored slim-fit shirt crafted from premium long-staple Egyptian cotton.',
                'image' => 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800&auto=format&fit=crop&q=80',
                'base_price' => 980,
                'compare_price' => 1200,
                'stores' => ['dar-el-anaka-wekala', 'dar-el-anaka-alex'],
                'variants' => [
                    ['color_ar' => 'أبيض', 'color_en' => 'White', 'hex' => '#FFFFFF', 'sig' => 'color:white|size:L', 'sku' => 'CON-SHT-M02-WHT-L'],
                    ['color_ar' => 'أزرق سماوي', 'color_en' => 'Sky Blue', 'hex' => '#87CEEB', 'sig' => 'color:blue|size:M', 'sku' => 'CON-SHT-M02-BLU-M'],
                ],
            ],

            // --- WOMEN'S CLOTHING ---
            [
                'brand' => 'concrete',
                'category' => $categories->get('womens-clothing'),
                'name_ar' => 'بليزر نسائي كلاسيك بقصة أنيقة وخامة ليكرا مريحة',
                'name_en' => 'Women Classic Tailored Blazer Stretch Fabric',
                'model' => 'WMN-BLZ-01',
                'desc_ar' => 'بليزر نسائي أنيق يناسب العمل والمناسبات مع بطانة ناعمة وتفصيل متقن.',
                'desc_en' => 'Elegant tailored women blazer with soft lining for office and evening wear.',
                'image' => 'https://images.unsplash.com/photo-1591369822096-ffd140ec948f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1650,
                'compare_price' => 2100,
                'stores' => ['dar-el-anaka-wekala', 'dar-el-anaka-alex'],
                'variants' => [
                    ['color_ar' => 'بيج', 'color_en' => 'Beige', 'hex' => '#D9C8B4', 'sig' => 'color:beige|size:M', 'sku' => 'WMN-BLZ-01-BEG-M'],
                    ['color_ar' => 'أسود', 'color_en' => 'Black', 'hex' => '#1C1C1C', 'sig' => 'color:black|size:L', 'sku' => 'WMN-BLZ-01-BLK-L'],
                ],
            ],
            [
                'brand' => 'cottonil',
                'category' => $categories->get('womens-clothing'),
                'name_ar' => 'فستان كاجوال صيفي قطن طبيعي بتصميم انسيابي',
                'name_en' => 'Flowy Pure Cotton Casual Summer Dress',
                'model' => 'WMN-DRS-02',
                'desc_ar' => 'فستان قطني خفيف ومريح للارتداء اليومي بألوان هادئة وثابتة.',
                'desc_en' => 'Breathable 100% cotton everyday maxi dress with relaxed drape.',
                'image' => 'https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1150,
                'compare_price' => 1400,
                'stores' => ['dar-el-anaka-alex', 'dar-el-anaka-wekala'],
                'variants' => [
                    ['color_ar' => 'وردي هادئ', 'color_en' => 'Dusty Rose', 'hex' => '#C98A8B', 'sig' => 'color:rose|size:M', 'sku' => 'WMN-DRS-02-ROS-M'],
                ],
            ],

            // --- KIDS CLOTHING ---
            [
                'brand' => 'cottonil',
                'category' => $categories->get('kids-clothing'),
                'name_ar' => 'طقم أطفال قطني 100% تيشيرت وبنطلون رياضي مريح',
                'name_en' => 'Kids 100% Cotton Two-Piece Tee & Jogger Set',
                'model' => 'KID-SET-01',
                'desc_ar' => 'طقم أطفال ناعم على البشرة مصنوع من القطن المصري الخالص لمختلف الأعمار.',
                'desc_en' => 'Ultra-soft Egyptian cotton 2-piece outfit designed for active kids.',
                'image' => 'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=800&auto=format&fit=crop&q=80',
                'base_price' => 520,
                'compare_price' => 650,
                'stores' => ['kids-land-mosky'],
                'variants' => [
                    ['color_ar' => 'أزرق سماوي', 'color_en' => 'Sky Blue', 'hex' => '#66A3D2', 'sig' => 'color:blue|age:6y', 'sku' => 'KID-SET-01-BLU-6Y'],
                    ['color_ar' => 'أحمر مرجاني', 'color_en' => 'Coral Red', 'hex' => '#E56B6F', 'sig' => 'color:coral|age:8y', 'sku' => 'KID-SET-01-CRL-8Y'],
                ],
            ],
            [
                'brand' => 'town-team',
                'category' => $categories->get('kids-clothing'),
                'name_ar' => 'هودي أطفال شتوي مبطن بسوسته أمامية وجيوب',
                'name_en' => 'Kids Fleece Zip-Up Winter Hoodie',
                'model' => 'KID-HDY-02',
                'desc_ar' => 'هودي دافئ مبطن بالفليس الناعم مثالي لأيام الشتاء والمدرسة.',
                'desc_en' => 'Warm fleece-lined zip hoodie for kids with front pockets.',
                'image' => 'https://images.unsplash.com/photo-1503944583220-79d8926ad5e2?w=800&auto=format&fit=crop&q=80',
                'base_price' => 640,
                'compare_price' => 790,
                'stores' => ['kids-land-mosky'],
                'variants' => [
                    ['color_ar' => 'رمادي ميلانج', 'color_en' => 'Heather Gray', 'hex' => '#9E9E9E', 'sig' => 'color:gray|age:10y', 'sku' => 'KID-HDY-02-GRY-10Y'],
                ],
            ],

            // --- FOOTWEAR & LEATHER ---
            [
                'brand' => 'clarks',
                'category' => $categories->get('footwear-leather'),
                'name_ar' => 'حذاء كلاسيك جلد طبيعي 100% بنعل طبي مريح - العميد',
                'name_en' => 'Genuine Leather Classic Oxford Dress Shoes',
                'model' => 'LTH-SHOE-01',
                'desc_ar' => 'حذاء رجالي مصنوع من الجلد البقري الطبيعي بنعل مرن مقاوم للانزلاق.',
                'desc_en' => 'Handcrafted genuine leather Oxford shoes with cushioned comfort insole.',
                'image' => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1850,
                'compare_price' => 2300,
                'stores' => ['el-ameed-leather-ataba'],
                'variants' => [
                    ['color_ar' => 'بني هافان', 'color_en' => 'Tan Brown', 'hex' => '#8B5A2B', 'sig' => 'color:brown|size:42', 'sku' => 'LTH-SHOE-01-BRN-42'],
                    ['color_ar' => 'أسود', 'color_en' => 'Black', 'hex' => '#181818', 'sig' => 'color:black|size:43', 'sku' => 'LTH-SHOE-01-BLK-43'],
                ],
            ],
            [
                'brand' => 'activ',
                'category' => $categories->get('footwear-leather'),
                'name_ar' => 'حقيبة لابتوب وظهر جلد طبيعي متعددة الجيوب',
                'name_en' => 'Full-Grain Leather Business Laptop Backpack',
                'model' => 'LTH-BAG-02',
                'desc_ar' => 'حقيبة ظهر أنيقة من الجلد الطبيعي تتسع للابتوب 15.6 بوصة مع جيب مبطن.',
                'desc_en' => 'Durable genuine leather backpack with 15.6-inch padded laptop compartment.',
                'image' => 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=800&auto=format&fit=crop&q=80',
                'base_price' => 2250,
                'compare_price' => 2700,
                'stores' => ['el-ameed-leather-ataba'],
                'variants' => [
                    ['color_ar' => 'بني داكن', 'color_en' => 'Dark Espresso', 'hex' => '#3E2723', 'sig' => 'color:espresso', 'sku' => 'LTH-BAG-02-ESP'],
                ],
            ],

            // --- FURNITURE & HOME DECOR ---
            [
                'brand' => 'ikea',
                'category' => $categories->get('furniture-home-decor'),
                'name_ar' => 'طاولة قهوة خشب زان طبيعي مع رف سفلي للمجلات',
                'name_en' => 'Solid Beech Wood Modern Coffee Table with Storage Shelf',
                'model' => 'FUR-TBL-01',
                'desc_ar' => 'طاولة وسط مودرن من خشب الزان المجفف، سهلة التنظيف وتتحمل الاستخدام اليومي.',
                'desc_en' => 'Minimalist solid wood living room coffee table with lower storage tier.',
                'image' => 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?w=800&auto=format&fit=crop&q=80',
                'base_price' => 4200,
                'compare_price' => 4950,
                'stores' => ['manasra-home-decor'],
                'variants' => [
                    ['color_ar' => 'خشبي طبيعي', 'color_en' => 'Natural Oak', 'hex' => '#C19A6B', 'sig' => 'finish:oak', 'sku' => 'FUR-TBL-01-OAK'],
                    ['color_ar' => 'جوزي داكن', 'color_en' => 'Dark Walnut', 'hex' => '#5C4033', 'sig' => 'finish:walnut', 'sku' => 'FUR-TBL-01-WLN'],
                ],
            ],
            [
                'brand' => 'ikea',
                'category' => $categories->get('furniture-home-decor'),
                'name_ar' => 'كرسي استرخاء مبطن بقماش كتان فاخر وأرجل خشبية',
                'name_en' => 'Upholstered Linen Accent Lounge Armchair',
                'model' => 'FUR-CHR-02',
                'desc_ar' => 'كرسي مريح لغرفة المعيشة أو القراءة بتصميم إسكندنافي أنيق.',
                'desc_en' => 'Ergonomic linen accent armchair with solid wood legs for living rooms.',
                'image' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800&auto=format&fit=crop&q=80',
                'base_price' => 5800,
                'compare_price' => 6600,
                'stores' => ['manasra-home-decor'],
                'variants' => [
                    ['color_ar' => 'أخضر مريمي', 'color_en' => 'Sage Green', 'hex' => '#8A9A5B', 'sig' => 'color:sage', 'sku' => 'FUR-CHR-02-SAG'],
                ],
            ],

            // --- TEXTILES & FABRICS ---
            [
                'brand' => 'cottonil',
                'category' => $categories->get('textiles-fabrics'),
                'name_ar' => 'طقم ملاءات سرير قطن مصري 300 غرزة 4 قطع مقاس كينج',
                'name_en' => 'Egyptian Cotton 300-Thread-Count 4-Piece King Bed Sheet Set',
                'model' => 'TXT-BED-01',
                'desc_ar' => 'طقم ملاءات فندقي ناعم الملمس ومسامي من القطن المصري 100%.',
                'desc_en' => 'Hotel-grade breathable Egyptian cotton king size sheet set with 2 pillowcases.',
                'image' => 'https://images.unsplash.com/photo-1629949009765-40fc74c9ec21?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1750,
                'compare_price' => 2100,
                'stores' => ['ghouriya-textiles-house'],
                'variants' => [
                    ['color_ar' => 'أبيض فندقي', 'color_en' => 'Hotel White', 'hex' => '#F9F9F9', 'sig' => 'color:white|size:king', 'sku' => 'TXT-BED-01-WHT'],
                    ['color_ar' => 'رمادي لؤلؤي', 'color_en' => 'Pearl Gray', 'hex' => '#C0C0C0', 'sig' => 'color:gray|size:king', 'sku' => 'TXT-BED-01-GRY'],
                ],
            ],
            [
                'brand' => 'el-araby-home',
                'category' => $categories->get('textiles-fabrics'),
                'name_ar' => 'طقم ستائر بلاك أوت عازلة للضوء والحرارة قطعتين',
                'name_en' => 'Thermal Insulated Blackout Curtain Panels (2-Pack)',
                'model' => 'TXT-CRT-02',
                'desc_ar' => 'ستائر ثقيلة مانعة للضوء بنسبة 95% مع حلقات معدنية سهلة التركيب.',
                'desc_en' => 'Heavyweight blackout curtains blocking sunlight and reducing heat.',
                'image' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1290,
                'compare_price' => 1550,
                'stores' => ['ghouriya-textiles-house'],
                'variants' => [
                    ['color_ar' => 'بيج رملي', 'color_en' => 'Sand Beige', 'hex' => '#D2B48C', 'sig' => 'color:sand', 'sku' => 'TXT-CRT-02-SND'],
                ],
            ],

            // --- AUTOMOTIVE PARTS ---
            [
                'brand' => 'castrol',
                'category' => $categories->get('automotive-parts'),
                'name_ar' => 'كاسترول إيدج زيت محرك تخليقي بالكامل 5W-30 عبوة 4 لتر',
                'name_en' => 'Castrol EDGE 5W-30 Full Synthetic Motor Oil 4L',
                'model' => 'AUT-OIL-01',
                'desc_ar' => 'زيت محرك عالي الأداء بتقنية Fluid Titanium لحماية قصوى للمحرك في درجات الحرارة العالية.',
                'desc_en' => 'Advanced full synthetic engine oil engineered with Fluid Titanium technology.',
                'image' => 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1950,
                'compare_price' => 2250,
                'stores' => ['tawfiqia-auto-parts'],
                'variants' => [
                    ['color_ar' => 'ذهبي', 'color_en' => 'Gold Pack', 'hex' => '#D4AF37', 'sig' => 'grade:5w30|vol:4l', 'sku' => 'CAS-5W30-4L'],
                ],
            ],
            [
                'brand' => 'bosch',
                'category' => $categories->get('automotive-parts'),
                'name_ar' => 'بوش طقم تيل فرامل أمامي أصلي للسيارات السيدان',
                'name_en' => 'Bosch QuietCast Ceramic Front Brake Pad Set',
                'model' => 'AUT-BRK-02',
                'desc_ar' => 'أداء كبح هادئ وموثوق مع عمر افتراضي طويل ومقاومة عالية للتآكل.',
                'desc_en' => 'OE-grade ceramic brake pads offering quiet stopping power and low dust.',
                'image' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1450,
                'compare_price' => 1700,
                'stores' => ['tawfiqia-auto-parts'],
                'variants' => [
                    ['color_ar' => 'أسود قياسي', 'color_en' => 'Standard', 'hex' => '#2B2B2B', 'sig' => 'axle:front', 'sku' => 'BSH-BRK-FRT-02'],
                ],
            ],

            // --- TOOLS & HARDWARE ---
            [
                'brand' => 'bosch',
                'category' => $categories->get('tools-hardware'),
                'name_ar' => 'بوش شنيور دقاق كهربائي GSB 13 RE بقدرة 600 واط مع حقيبة',
                'name_en' => 'Bosch GSB 13 RE 600W Impact Drill with Carrying Case',
                'model' => 'TLS-DRL-01',
                'desc_ar' => 'مثقاب كهربائي مدمج وقوي للأعمال المنزلية والمهنية على الخشب والمعادن والخرسانة.',
                'desc_en' => 'Compact 600W impact drill for masonry, metal, and wood drilling.',
                'image' => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?w=800&auto=format&fit=crop&q=80',
                'base_price' => 3650,
                'compare_price' => 4200,
                'stores' => ['el-warsha-tools-ataba'],
                'variants' => [
                    ['color_ar' => 'أزرق بوش', 'color_en' => 'Bosch Blue', 'hex' => '#005691', 'sig' => 'power:600w', 'sku' => 'BSH-GSB13-600W'],
                ],
            ],
            [
                'brand' => 'total-tools',
                'category' => $categories->get('tools-hardware'),
                'name_ar' => 'توتال طقم عدة يدوية متكامل 100 قطعة في حقيبة صلبة',
                'name_en' => 'Total Tools 100-Piece Mechanics & Home Hand Tool Set',
                'model' => 'TLS-SET-02',
                'desc_ar' => 'مجموعة شاملة من المفكات واللقم والكماشات والمفاتيح المصنوعة من الكروم فاندوم.',
                'desc_en' => 'Complete 100-piece chrome-vanadium hand tool kit in blow-mold case.',
                'image' => 'https://images.unsplash.com/photo-1581147036324-c17ac41dfa6c?w=800&auto=format&fit=crop&q=80',
                'base_price' => 2890,
                'compare_price' => 3400,
                'stores' => ['el-warsha-tools-ataba'],
                'variants' => [
                    ['color_ar' => 'تركواز توتال', 'color_en' => 'Total Teal', 'hex' => '#008B8B', 'sig' => 'pieces:100', 'sku' => 'TTL-100PC-KIT'],
                ],
            ],

            // --- BOOKS & LITERATURE ---
            [
                'brand' => 'dar-el-shorouk',
                'category' => $categories->get('books-literature'),
                'name_ar' => 'ثلاثية نجيب محفوظ (بين القصرين - قصر الشوق - السكرية) طبعة فاخرة',
                'name_en' => 'Naguib Mahfouz Cairo Trilogy Hardcover Box Set',
                'model' => 'BOK-TRL-01',
                'desc_ar' => 'الطبعة الكاملة من ثلاثية القاهرة للأديب العالمي نجيب محفوظ الحائز على نوبل.',
                'desc_en' => 'Complete 3-volume Cairo Trilogy edition by Nobel Laureate Naguib Mahfouz.',
                'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=800&auto=format&fit=crop&q=80',
                'base_price' => 650,
                'compare_price' => 780,
                'stores' => ['azbakeya-heritage-books'],
                'variants' => [
                    ['color_ar' => 'غلاف مقوى', 'color_en' => 'Hardcover', 'hex' => '#8B0000', 'sig' => 'binding:hardcover', 'sku' => 'SHK-TRL-HC-01'],
                ],
            ],
            [
                'brand' => 'dar-el-shorouk',
                'category' => $categories->get('books-literature'),
                'name_ar' => 'موسوعة وصف مصر الحديث - إصدار تاريخي مصور',
                'name_en' => 'Illustrated History of Modern Egypt Reference Book',
                'model' => 'BOK-HST-02',
                'desc_ar' => 'مرجع ثقافي وتاريخي شامل يوثق العمارة والحياة الاجتماعية في القاهرة التاريخية.',
                'desc_en' => 'Richly illustrated cultural and architectural history of historic Cairo.',
                'image' => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 420,
                'compare_price' => 500,
                'stores' => ['azbakeya-heritage-books', 'fagala-stationery-hub'],
                'variants' => [
                    ['color_ar' => 'طبعة عادية', 'color_en' => 'Paperback', 'hex' => '#2F4F4F', 'sig' => 'binding:paperback', 'sku' => 'SHK-HST-PB-02'],
                ],
            ],

            // --- STATIONERY & OFFICE ---
            [
                'brand' => 'faber-castell',
                'category' => $categories->get('stationery-office'),
                'name_ar' => 'فابر كاستل علبة ألوان خشبية احترافية 48 لون في علبة معدنية',
                'name_en' => 'Faber-Castell Classic Colour Pencils 48 Tin Set',
                'model' => 'STN-CLR-01',
                'desc_ar' => 'ألوان غنية عالية التصبغ مقاومة للكسر مناسبة للفنانين والطلاب.',
                'desc_en' => '48 vibrant break-resistant colored pencils in protective metal tin.',
                'image' => 'https://images.unsplash.com/photo-1513542789411-b6a5d4f31634?w=800&auto=format&fit=crop&q=80',
                'base_price' => 890,
                'compare_price' => 1050,
                'stores' => ['fagala-stationery-hub'],
                'variants' => [
                    ['color_ar' => 'متعدد الألوان', 'color_en' => '48 Colors', 'hex' => '#2E8B57', 'sig' => 'count:48', 'sku' => 'FC-CLR-48-TIN'],
                ],
            ],
            [
                'brand' => 'faber-castell',
                'category' => $categories->get('stationery-office'),
                'name_ar' => 'مفكرة مكتب جلدية A5 مع طقم أقلام حبر جاف فاخرة',
                'name_en' => 'Executive A5 Leather Notebook & Pen Gift Set',
                'model' => 'STN-NTB-02',
                'desc_ar' => 'أجندة مكتبية بورق كريمي سميك 100 جم مع قلم معدني أنيق.',
                'desc_en' => 'Hardcover A5 leather-bound notebook with 100gsm cream paper and metal pen.',
                'image' => 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=800&auto=format&fit=crop&q=80',
                'base_price' => 380,
                'compare_price' => 450,
                'stores' => ['fagala-stationery-hub'],
                'variants' => [
                    ['color_ar' => 'أسود كلاسيك', 'color_en' => 'Classic Black', 'hex' => '#1C1C1C', 'sig' => 'size:a5|color:black', 'sku' => 'STN-NTB-A5-BLK'],
                    ['color_ar' => 'بني جملي', 'color_en' => 'Camel Brown', 'hex' => '#A0522D', 'sig' => 'size:a5|color:camel', 'sku' => 'STN-NTB-A5-CML'],
                ],
            ],

            // --- CRAFTS, JEWELRY & GIFTS ---
            [
                'brand' => 'khan-heritage',
                'category' => $categories->get('crafts-jewelry-gifts'),
                'name_ar' => 'فانوس نحاسي مصري مشغول يدوياً بزجاج معشق من خان الخليلي',
                'name_en' => 'Handcrafted Brass Egyptian Lantern with Stained Glass',
                'model' => 'CRF-LNT-01',
                'desc_ar' => 'تحفة فنية مصنوعة يدوياً من النحاس الخالص والزجاج الملون لإضاءة دافئة.',
                'desc_en' => 'Artisan brass lantern with traditional geometric cutouts and stained glass.',
                'image' => 'https://images.unsplash.com/photo-1513519245088-029295015038?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1350,
                'compare_price' => 1650,
                'stores' => ['khan-el-khalili-artisans'],
                'variants' => [
                    ['color_ar' => 'نحاسي عتيق', 'color_en' => 'Antique Brass', 'hex' => '#B5A642', 'sig' => 'material:brass', 'sku' => 'KHN-LNT-BRS-01'],
                ],
            ],
            [
                'brand' => 'khan-heritage',
                'category' => $categories->get('crafts-jewelry-gifts'),
                'name_ar' => 'صندوق مجوهرات خشبي مطعم بالصدف الطبيعي صناعة يدوية',
                'name_en' => 'Mother-of-Pearl Inlaid Wooden Jewelry Box',
                'model' => 'CRF-BOX-02',
                'desc_ar' => 'علبة هدايا ومجوهرات فاخرة مطعمة بالصدف الطبيعي ومبطنة بالقطيفة.',
                'desc_en' => 'Hand-inlaid mother-of-pearl keepsake and jewelry box lined with velvet.',
                'image' => 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?w=800&auto=format&fit=crop&q=80',
                'base_price' => 950,
                'compare_price' => 1150,
                'stores' => ['khan-el-khalili-artisans'],
                'variants' => [
                    ['color_ar' => 'خشب وصدف', 'color_en' => 'Walnut & Pearl', 'hex' => '#6F4E37', 'sig' => 'finish:pearl', 'sku' => 'KHN-BOX-PRL-02'],
                ],
            ],

            // --- BEAUTY & PERSONAL CARE ---
            [
                'brand' => 'loreal',
                'category' => $categories->get('beauty-personal-care'),
                'name_ar' => 'لوريال باريس سيروم هيالورونيك أسيد لترطيب البشرة 30 مل',
                'name_en' => 'L\'Oréal Paris Revitalift 1.5% Hyaluronic Acid Serum 30ml',
                'model' => 'BTY-SRM-01',
                'desc_ar' => 'سيروم مركز بحمض الهيالورونيك النقي لترطيب فوري وتنعيم الخطوط الدقيقة.',
                'desc_en' => 'Concentrated 1.5% pure hyaluronic acid serum for deep hydration and plumping.',
                'image' => 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=800&auto=format&fit=crop&q=80',
                'base_price' => 690,
                'compare_price' => 820,
                'stores' => ['royal-beauty-mosky', 'royal-beauty-alex'],
                'variants' => [
                    ['color_ar' => 'شفاف 30 مل', 'color_en' => '30ml Bottle', 'hex' => '#6A5ACD', 'sig' => 'vol:30ml', 'sku' => 'LOR-HYA-30ML'],
                ],
            ],
            [
                'brand' => 'nivea',
                'category' => $categories->get('beauty-personal-care'),
                'name_ar' => 'نيفيا لوشن ترطيب عميق للبشرة الجافة 400 مل',
                'name_en' => 'Nivea Deep Moisture Body Lotion 400ml',
                'model' => 'BTY-LOT-02',
                'desc_ar' => 'ترطيب مكثف يدوم 48 ساعة غني بسيروم الترطيب العميق وزيت اللوز.',
                'desc_en' => '48h deep moisture care body lotion enriched with almond oil.',
                'image' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80',
                'base_price' => 260,
                'compare_price' => 320,
                'stores' => ['royal-beauty-mosky', 'royal-beauty-alex'],
                'variants' => [
                    ['color_ar' => 'أزرق كلاسيك', 'color_en' => 'Classic Blue', 'hex' => '#003399', 'sig' => 'vol:400ml', 'sku' => 'NIV-LOT-400ML'],
                ],
            ],

            // --- SPORTS & OUTDOORS ---
            [
                'brand' => 'nike',
                'category' => $categories->get('sports-outdoors'),
                'name_ar' => 'نايكي حذاء جري رياضي خفيف الوزن بنعل ممتص للصدمات',
                'name_en' => 'Nike Revolution Running Shoes Lightweight Cushion',
                'model' => 'SPT-RUN-01',
                'desc_ar' => 'حذاء جري مريح بسطح شبكي جيد التهوية ونعل فوم مرن للتمارين اليومية.',
                'desc_en' => 'Breathable mesh running shoes with responsive foam midsole.',
                'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&auto=format&fit=crop&q=80',
                'base_price' => 3499,
                'compare_price' => 4100,
                'stores' => ['champions-sports-ataba'],
                'variants' => [
                    ['color_ar' => 'أحمر وأسود', 'color_en' => 'Crimson Black', 'hex' => '#C8102E', 'sig' => 'color:red|size:42', 'sku' => 'NIK-REV-RED-42'],
                    ['color_ar' => 'أسود بالكامل', 'color_en' => 'Triple Black', 'hex' => '#141414', 'sig' => 'color:black|size:43', 'sku' => 'NIK-REV-BLK-43'],
                ],
            ],
            [
                'brand' => 'adidas',
                'category' => $categories->get('sports-outdoors'),
                'name_ar' => 'أديداس سجادة يوجا وتمارين رياضية مانعة للانزلاق سمك 8 مم',
                'name_en' => 'Adidas 8mm Non-Slip Training & Yoga Mat',
                'model' => 'SPT-MAT-02',
                'desc_ar' => 'سجادة تمارين سميكة ومريحة للمفاصل مع حزام حمل لسهولة التنقل.',
                'desc_en' => 'High-density 8mm cushioned exercise mat with carry strap.',
                'image' => 'https://images.unsplash.com/photo-1601925260368-ae2f83cf8b7f?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1150,
                'compare_price' => 1390,
                'stores' => ['champions-sports-ataba'],
                'variants' => [
                    ['color_ar' => 'أسود فحمي', 'color_en' => 'Charcoal Black', 'hex' => '#2C2C2C', 'sig' => 'thickness:8mm', 'sku' => 'ADI-MAT-8MM-BLK'],
                ],
            ],

            // --- BABY CARE & TOYS ---
            [
                'brand' => 'chicco',
                'category' => $categories->get('baby-toys'),
                'name_ar' => 'شيكو عربة أطفال خفيفة قابلة للطي بيد واحدة مع مظلة',
                'name_en' => 'Chicco Lightweight One-Hand Fold Baby Stroller',
                'model' => 'BBY-STR-01',
                'desc_ar' => 'عربة أطفال عملية وآمنة بحزام خماسي النقاط ومسند ظهر متعدد الأوضاع.',
                'desc_en' => 'Compact travel stroller with 5-point harness, reclining seat, and sun canopy.',
                'image' => 'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=800&auto=format&fit=crop&q=80',
                'base_price' => 6499,
                'compare_price' => 7500,
                'stores' => ['toybox-baby-mosky'],
                'variants' => [
                    ['color_ar' => 'رمادي داكن', 'color_en' => 'Graphite Gray', 'hex' => '#4A4E54', 'sig' => 'color:gray', 'sku' => 'CHC-STR-GRY-01'],
                ],
            ],
            [
                'brand' => 'lego',
                'category' => $categories->get('baby-toys'),
                'name_ar' => 'ليجو كلاسيك صندوق المكعبات الإبداعية 484 قطعة للأطفال',
                'name_en' => 'LEGO Classic Medium Creative Brick Box 484 Pieces',
                'model' => 'BBY-LEG-02',
                'desc_ar' => 'مجموعة مكعبات تعليمية بـ 35 لوناً لتنمية مهارات الإبداع والتركيز لدى الأطفال.',
                'desc_en' => '484-piece creative building set in 35 colors with storage box.',
                'image' => 'https://images.unsplash.com/photo-1587654780291-39c9404d746b?w=800&auto=format&fit=crop&q=80',
                'base_price' => 1899,
                'compare_price' => 2250,
                'stores' => ['toybox-baby-mosky'],
                'variants' => [
                    ['color_ar' => 'متعدد الألوان', 'color_en' => 'Multicolor', 'hex' => '#FFD700', 'sig' => 'pieces:484', 'sku' => 'LEG-10696-484'],
                ],
            ],
        ];

        foreach ($productsCatalog as $pIndex => $pData) {
            $category = $pData['category'];
            if (! $category) {
                continue;
            }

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
                    'primary_category_id' => $category->id,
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

            DB::table('product_categories')->updateOrInsert(
                ['product_id' => $product->id, 'category_id' => $category->id],
                ['updated_at' => now(), 'created_at' => now()]
            );

            foreach ($pData['variants'] as $vIndex => $vData) {
                $variant = ProductVariant::firstOrCreate(
                    ['canonical_sku' => $vData['sku']],
                    [
                        'public_id' => (string) Str::ulid(),
                        'product_id' => $product->id,
                        'gtin' => '622'.str_pad((string) (($pIndex + 200) * 100 + $vIndex + 1000), 10, '0', STR_PAD_LEFT),
                        'option_signature' => $vData['sig'],
                        'color_name_ar' => $vData['color_ar'] ?? null,
                        'color_name_en' => $vData['color_en'] ?? null,
                        'color_hex' => $vData['hex'] ?? null,
                        'status' => 'active',
                    ]
                );

                foreach ($pData['stores'] as $storeSlug) {
                    if (! isset($storesMap[$storeSlug])) {
                        continue;
                    }

                    $storeObj = $storesMap[$storeSlug]['store'];
                    $merchantObj = $storesMap[$storeSlug]['merchant'];

                    $priceMod = 1.0 + (rand(-15, 15) / 1000.0);
                    $finalPrice = round($pData['base_price'] * $priceMod, -1);
                    $stock = rand(10, 40);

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

                    ListingMedia::firstOrCreate(
                        ['listing_id' => $listing->id, 'sort_order' => 0],
                        ['object_key' => $pData['image']]
                    );

                    ListingWarranty::firstOrCreate(
                        ['listing_id' => $listing->id],
                        [
                            'warranty_type' => 'seller',
                            'months' => 6,
                            'terms_ar' => 'ضمان استبدال واسترجاع لمدة 14 يوماً ضد عيوب الصناعة.',
                            'terms_en' => '14-day return and replacement guarantee against manufacturing defects.',
                        ]
                    );
                }
            }
        }
    }
}
