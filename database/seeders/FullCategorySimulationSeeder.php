<?php

namespace Database\Seeders;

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
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FullCategorySimulationSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::with('merchant')->get()->keyBy('slug');
        $brands = Brand::all()->keyBy('slug');

        $taxonomyPlan = [
            'electronics' => [
                'store' => 'tech-hub-abdel-aziz',
                'subcategories' => [
                    [
                        'slug' => 'tablets',
                        'name_ar' => 'تابلت وأجهزة لوحية',
                        'name_en' => 'Tablets',
                        'icon' => 'tablet',
                        'products' => [
                            ['model' => 'SIM-TAB-01', 'brand' => 'apple', 'name_ar' => 'آيباد إير M2 شاشة 11 بوصة واي فاي 128 جيجا', 'name_en' => 'Apple iPad Air M2 11-inch Wi-Fi 128GB', 'price' => 31500, 'compare' => 34000, 'img' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TAB-02', 'brand' => 'samsung', 'name_ar' => 'سامسونج جالاكسي تاب S9 FE شاشة 10.9 بوصة', 'name_en' => 'Samsung Galaxy Tab S9 FE 10.9-inch 128GB', 'price' => 19900, 'compare' => 22500, 'img' => 'https://images.unsplash.com/photo-1589739900243-4b52cd9b104e?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'cameras',
                        'name_ar' => 'كاميرات وتصوير',
                        'name_en' => 'Cameras',
                        'icon' => 'camera_alt',
                        'products' => [
                            ['model' => 'SIM-CAM-01', 'brand' => 'sony', 'name_ar' => 'كاميرا سوني Alpha ZV-E10 لصناع المحتوى مع عدسة 16-50', 'name_en' => 'Sony Alpha ZV-E10 Mirrorless Vlog Camera Kit', 'price' => 38500, 'compare' => 42000, 'img' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-CAM-02', 'brand' => 'canon', 'name_ar' => 'كاميرا كانون EOS R50 بدقة 24.2 ميجابكسل', 'name_en' => 'Canon EOS R50 Mirrorless Camera 18-45mm Kit', 'price' => 34900, 'compare' => 37500, 'img' => 'https://images.unsplash.com/photo-1502920917128-1aa500764cbd?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'home-appliances' => [
                'store' => 'al-nour-abdel-aziz',
                'subcategories' => [
                    [
                        'slug' => 'vacuum-cleaners',
                        'name_ar' => 'مكانس كهربائية',
                        'name_en' => 'Vacuum Cleaners',
                        'icon' => 'cleaning_services',
                        'products' => [
                            ['model' => 'SIM-VAC-01', 'brand' => 'samsung', 'name_ar' => 'مكنسة كهربائية سامسونج بدون كيس 2000 وات', 'name_en' => 'Samsung Bagless Canister Vacuum Cleaner 2000W', 'price' => 5499, 'compare' => 6200, 'img' => 'https://images.unsplash.com/photo-1558317374-067fb5f30001?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-VAC-02', 'brand' => 'bosch', 'name_ar' => 'مكنسة بوش لاسلكية قابلة للشحن 2 في 1', 'name_en' => 'Bosch Readyy Cordless 2-in-1 Stick Vacuum', 'price' => 8900, 'compare' => 9800, 'img' => 'https://images.unsplash.com/photo-1527515637462-cff94eecc1ac?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'fashion-clothing' => [
                'store' => 'dar-el-anaka-wekala',
                'subcategories' => [
                    [
                        'slug' => 'bags-accessories',
                        'name_ar' => 'شنط وإكسسوارات',
                        'name_en' => 'Bags & Accessories',
                        'icon' => 'shopping_bag',
                        'products' => [
                            ['model' => 'SIM-BAG-01', 'brand' => 'zara', 'name_ar' => 'حقيبة كروس جلد أنيقة للاستخدام اليومي', 'name_en' => 'Classic Everyday Leather Crossbody Bag', 'price' => 1150, 'compare' => 1400, 'img' => 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BAG-02', 'brand' => 'nike', 'name_ar' => 'حقيبة ظهر رياضية مقاومة للماء 24 لتر', 'name_en' => 'Water-Resistant Everyday Sport Backpack 24L', 'price' => 1350, 'compare' => 1650, 'img' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'furniture-home-decor' => [
                'store' => 'manasra-home-decor',
                'subcategories' => [
                    [
                        'slug' => 'sofas-living-room',
                        'name_ar' => 'كنب وغرف معيشة',
                        'name_en' => 'Sofas & Living Room',
                        'icon' => 'chair',
                        'products' => [
                            ['model' => 'SIM-FRN-01', 'brand' => null, 'name_ar' => 'كنبة مودرن 3 مقاعد قماش قطيفة مع أرجل زان', 'name_en' => 'Modern 3-Seater Velvet Sofa with Beech Legs', 'price' => 14500, 'compare' => 17000, 'img' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-FRN-02', 'brand' => null, 'name_ar' => 'ترابيزة قهوة خشب طبيعي مع رف سفلي', 'name_en' => 'Solid Wood Coffee Table with Storage Shelf', 'price' => 3800, 'compare' => 4500, 'img' => 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'bedroom-furniture',
                        'name_ar' => 'أثاث غرف النوم',
                        'name_en' => 'Bedroom Furniture',
                        'icon' => 'bed',
                        'products' => [
                            ['model' => 'SIM-FRN-03', 'brand' => null, 'name_ar' => 'كومود خشبي بدرجين لغرفة النوم لون أوف وايت', 'name_en' => 'Two-Drawer Minimalist Wooden Nightstand', 'price' => 2450, 'compare' => 2900, 'img' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-FRN-04', 'brand' => null, 'name_ar' => 'تسريحة مودرن بمرآة دائرية وإضاءة LED', 'name_en' => 'Modern Vanity Dresser with LED Round Mirror', 'price' => 6200, 'compare' => 7200, 'img' => 'https://images.unsplash.com/photo-1616594039964-ae9021a400a0?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'lighting-lamps',
                        'name_ar' => 'إضاءة ونجف وأباجورات',
                        'name_en' => 'Lighting & Lamps',
                        'icon' => 'lightbulb',
                        'products' => [
                            ['model' => 'SIM-LGT-01', 'brand' => null, 'name_ar' => 'أباجورة مكتب عصرية بقاعدة معدنية ذهبية', 'name_en' => 'Modern Brass Desk & Bedside Lamp', 'price' => 950, 'compare' => 1200, 'img' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-LGT-02', 'brand' => null, 'name_ar' => 'نجفة سقف معلقة 3 كرات زجاجية مودرن', 'name_en' => '3-Globe Modern Pendant Chandelier', 'price' => 2650, 'compare' => 3100, 'img' => 'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'wall-decor-mirrors',
                        'name_ar' => 'مرايا وديكورات حائط',
                        'name_en' => 'Wall Decor & Mirrors',
                        'icon' => 'crop_portrait',
                        'products' => [
                            ['model' => 'SIM-DEC-01', 'brand' => null, 'name_ar' => 'مرآة حائط دائرية بإطار معدني أسود 80 سم', 'name_en' => '80cm Matte Black Frame Round Wall Mirror', 'price' => 1450, 'compare' => 1800, 'img' => 'https://images.unsplash.com/photo-1618220179428-22790b461013?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-DEC-02', 'brand' => null, 'name_ar' => 'طقم تابلوهات حائط 3 قطع كانفاس مودرن', 'name_en' => '3-Piece Abstract Canvas Wall Art Set', 'price' => 790, 'compare' => 990, 'img' => 'https://images.unsplash.com/photo-1513519245088-0e12902e5a38?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'textiles-fabrics' => [
                'store' => 'ghouriya-textiles-house',
                'subcategories' => [
                    [
                        'slug' => 'bedding-sheets',
                        'name_ar' => 'ملايات وأطقم سرير',
                        'name_en' => 'Bedding & Sheets',
                        'icon' => 'bed',
                        'products' => [
                            ['model' => 'SIM-TEX-01', 'brand' => null, 'name_ar' => 'طقم ملاية سرير قطن مصري 100% 4 قطع كينج', 'name_en' => '100% Egyptian Cotton 4-Piece King Sheet Set', 'price' => 1350, 'compare' => 1650, 'img' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TEX-02', 'brand' => null, 'name_ar' => 'لحاف فندقي مايكروفايبر ناعم مقاس كبير', 'name_en' => 'All-Season Hotel Microfiber Duvet Comforter', 'price' => 1850, 'compare' => 2200, 'img' => 'https://images.unsplash.com/photo-1629140727571-9b5c6f6267b4?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'curtains-drapes',
                        'name_ar' => 'ستائر وبراقع',
                        'name_en' => 'Curtains & Drapes',
                        'icon' => 'blinds',
                        'products' => [
                            ['model' => 'SIM-TEX-03', 'brand' => null, 'name_ar' => 'طقم ستائر بلاك أوت عازل للضوء قطعتين', 'name_en' => 'Thermal Blackout Grommet Curtains (2 Panels)', 'price' => 1250, 'compare' => 1500, 'img' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TEX-04', 'brand' => null, 'name_ar' => 'ستارة شيفون أبيض مطرزة لغرف الاستقبال', 'name_en' => 'Sheer Voile Embroidered Living Room Curtain', 'price' => 780, 'compare' => 950, 'img' => 'https://images.unsplash.com/photo-1505691938895-1758d7feb511?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'carpets-rugs',
                        'name_ar' => 'سجاد ومشايات',
                        'name_en' => 'Carpets & Rugs',
                        'icon' => 'grid_on',
                        'products' => [
                            ['model' => 'SIM-TEX-05', 'brand' => null, 'name_ar' => 'سجادة مودرن ناعمة مقاس 160×230 سم', 'name_en' => 'Soft Geometric Area Rug 160x230cm', 'price' => 2950, 'compare' => 3500, 'img' => 'https://images.unsplash.com/photo-1600166898405-da9535204843?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TEX-06', 'brand' => null, 'name_ar' => 'مشاية ممر كلاسيكية مانعة للانزلاق 80×200', 'name_en' => 'Non-Slip Classic Hallway Runner Rug 80x200cm', 'price' => 890, 'compare' => 1100, 'img' => 'https://images.unsplash.com/photo-1575414003591-ece8d0416c7a?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'towels-bath-linens',
                        'name_ar' => 'فوط وبشاكير قطن',
                        'name_en' => 'Towels & Bath Linens',
                        'icon' => 'dry_cleaning',
                        'products' => [
                            ['model' => 'SIM-TEX-07', 'brand' => null, 'name_ar' => 'طقم فوط حمام قطن مصري فاخر 6 قطع', 'name_en' => '6-Piece Luxury Egyptian Cotton Bath Towel Set', 'price' => 1150, 'compare' => 1400, 'img' => 'https://images.unsplash.com/photo-1616627561839-074385245ff6?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TEX-08', 'brand' => null, 'name_ar' => 'برنس حمام قطن ناعم مقاس موحد بغطاء رأس', 'name_en' => 'Plush Hooded Cotton Bathrobe', 'price' => 980, 'compare' => 1200, 'img' => 'https://images.unsplash.com/photo-1583845112239-97ef1341b271?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'automotive-parts' => [
                'store' => 'tawfiqia-auto-parts',
                'subcategories' => [
                    [
                        'slug' => 'car-batteries-tires',
                        'name_ar' => 'بطاريات وإطارات السيارات',
                        'name_en' => 'Batteries & Tires',
                        'icon' => 'battery_charging_full',
                        'products' => [
                            ['model' => 'SIM-AUT-01', 'brand' => null, 'name_ar' => 'بطارية سيارة جافة 70 أمبير بضمان عام', 'name_en' => '12V 70Ah Maintenance-Free Car Battery', 'price' => 3650, 'compare' => 4100, 'img' => 'https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-AUT-02', 'brand' => null, 'name_ar' => 'كومبريسور هواء ديجيتال لنفخ إطارات السيارة 12 فولت', 'name_en' => 'Digital 12V Portable Tire Inflator Air Compressor', 'price' => 1150, 'compare' => 1400, 'img' => 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'engine-oils-filters',
                        'name_ar' => 'زيوت محرك وفلاتر',
                        'name_en' => 'Engine Oils & Filters',
                        'icon' => 'oil_barrel',
                        'products' => [
                            ['model' => 'SIM-AUT-03', 'brand' => null, 'name_ar' => 'زيت محرك تخليقي بالكامل 5W-30 عبوة 4 لتر', 'name_en' => 'Full Synthetic 5W-30 Motor Oil 4L', 'price' => 1450, 'compare' => 1650, 'img' => 'https://images.unsplash.com/photo-1635784063388-1ff609731d7d?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-AUT-04', 'brand' => null, 'name_ar' => 'طقم فلاتر هواء وتكييف وزيت أصلي للسيارات', 'name_en' => 'Complete Engine Oil, Air & Cabin Filter Kit', 'price' => 690, 'compare' => 850, 'img' => 'https://images.unsplash.com/photo-1530046339160-ce3e530c7d2f?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'car-accessories',
                        'name_ar' => 'إكسسوارات السيارة',
                        'name_en' => 'Car Accessories',
                        'icon' => 'directions_car',
                        'products' => [
                            ['model' => 'SIM-AUT-05', 'brand' => null, 'name_ar' => 'حامل هاتف مغناطيسي للسيارة مع شاحن سريع', 'name_en' => 'Magnetic Car Phone Mount with Fast Charger', 'price' => 450, 'compare' => 580, 'img' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-AUT-06', 'brand' => null, 'name_ar' => 'طقم دواسات سيارة مطاطية 4 قطع عازلة للأتربة', 'name_en' => 'All-Weather Heavy Duty Rubber Floor Mats (4 pcs)', 'price' => 750, 'compare' => 920, 'img' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'car-lighting',
                        'name_ar' => 'إضاءة ولمبات السيارات',
                        'name_en' => 'Car Lighting',
                        'icon' => 'highlight',
                        'products' => [
                            ['model' => 'SIM-AUT-07', 'brand' => null, 'name_ar' => 'طقم لمبات LED أمامية للسيارة إضاءة بيضاء 6000K', 'name_en' => 'H7 Ultra-Bright 6000K LED Headlight Bulbs Pair', 'price' => 890, 'compare' => 1100, 'img' => 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-AUT-08', 'brand' => null, 'name_ar' => 'شريط إضاءة داخلي محيطي للسيارة RGB بالريموت', 'name_en' => 'Interior RGB Ambient LED Strip Kit for Cars', 'price' => 380, 'compare' => 490, 'img' => 'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'books-literature' => [
                'store' => 'azbakeya-heritage-books',
                'subcategories' => [
                    [
                        'slug' => 'arabic-novels',
                        'name_ar' => 'روايات وأدب عربي',
                        'name_en' => 'Arabic Novels',
                        'icon' => 'menu_book',
                        'products' => [
                            ['model' => 'SIM-BOK-01', 'brand' => null, 'name_ar' => 'ثلاثية القاهرة - نجيب محفوظ (طبعة فاخرة مجلدة)', 'name_en' => 'The Cairo Trilogy - Naguib Mahfouz (Hardcover)', 'price' => 450, 'compare' => 540, 'img' => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BOK-02', 'brand' => null, 'name_ar' => 'مجموعة روايات الأدب المصري المعاصر 3 كتب', 'name_en' => 'Contemporary Egyptian Fiction 3-Book Collection', 'price' => 320, 'compare' => 390, 'img' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'educational-textbooks',
                        'name_ar' => 'كتب تعليمية ومراجع',
                        'name_en' => 'Educational & Textbooks',
                        'icon' => 'school',
                        'products' => [
                            ['model' => 'SIM-BOK-03', 'brand' => null, 'name_ar' => 'المرجع الشامل في البرمجة وهندسة البرمجيات', 'name_en' => 'Clean Architecture & Software Engineering Guide', 'price' => 490, 'compare' => 580, 'img' => 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BOK-04', 'brand' => null, 'name_ar' => 'قاموس أكسفورد ثنائي اللغة إنجليزي - عربي', 'name_en' => 'Oxford Essential English-Arabic Dictionary', 'price' => 280, 'compare' => 340, 'img' => 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'self-development',
                        'name_ar' => 'تنمية بشرية وإدارة أعمال',
                        'name_en' => 'Self-Development & Business',
                        'icon' => 'psychology',
                        'products' => [
                            ['model' => 'SIM-BOK-05', 'brand' => null, 'name_ar' => 'كتاب العادات الذرية - النسخة العربية المترجمة', 'name_en' => 'Atomic Habits - Arabic Paperback Edition', 'price' => 220, 'compare' => 270, 'img' => 'https://images.unsplash.com/photo-1589829085413-56de8ae18c73?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BOK-06', 'brand' => null, 'name_ar' => 'الأب الغني والأب الفقير - طبعة كاملة', 'name_en' => 'Rich Dad Poor Dad - Complete Edition', 'price' => 195, 'compare' => 240, 'img' => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'childrens-books',
                        'name_ar' => 'كتب وقصص الأطفال',
                        'name_en' => 'Children\'s Books',
                        'icon' => 'auto_stories',
                        'products' => [
                            ['model' => 'SIM-BOK-07', 'brand' => null, 'name_ar' => 'موسوعة المعرفة المصورة للأطفال 4 مجلدات', 'name_en' => 'Illustrated Knowledge Encyclopedia for Kids (4 Vols)', 'price' => 380, 'compare' => 460, 'img' => 'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BOK-08', 'brand' => null, 'name_ar' => 'سلسلة قصص ما قبل النوم المصورة بالعربية', 'name_en' => 'Illustrated Arabic Bedtime Stories Box Set', 'price' => 210, 'compare' => 260, 'img' => 'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'stationery-office' => [
                'store' => 'fagala-stationery-hub',
                'subcategories' => [
                    [
                        'slug' => 'notebooks-paper',
                        'name_ar' => 'كشاكيل ودفاتر وورق طباعة',
                        'name_en' => 'Notebooks & Paper',
                        'icon' => 'edit_note',
                        'products' => [
                            ['model' => 'SIM-STN-01', 'brand' => null, 'name_ar' => 'رزمة ورق طباعة A4 80 جرام 500 ورقة', 'name_en' => 'A4 80gsm Copy & Printer Paper Ream (500 Sheets)', 'price' => 240, 'compare' => 280, 'img' => 'https://images.unsplash.com/photo-1586281380349-632531db7ed4?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-STN-02', 'brand' => null, 'name_ar' => 'طقم 5 كشاكيل سلك A4 غلاف صلب 120 ورقة', 'name_en' => '5-Pack Hardcover A4 Spiral Notebooks 120 Sheets', 'price' => 310, 'compare' => 375, 'img' => 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'pens-writing',
                        'name_ar' => 'أقلام وأدوات كتابة',
                        'name_en' => 'Pens & Writing',
                        'icon' => 'create',
                        'products' => [
                            ['model' => 'SIM-STN-03', 'brand' => null, 'name_ar' => 'علبة 12 قلم جاف جل أزرق سن 0.7 مم', 'name_en' => 'Box of 12 Smooth Gel Ink Pens 0.7mm Blue', 'price' => 145, 'compare' => 180, 'img' => 'https://images.unsplash.com/photo-1583485088034-697b5bc54ccd?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-STN-04', 'brand' => null, 'name_ar' => 'طقم أقلام هايلايتر 6 ألوان باستيل للمذاكرة', 'name_en' => '6-Color Pastel Chisel Tip Highlighter Set', 'price' => 115, 'compare' => 145, 'img' => 'https://images.unsplash.com/photo-1513542789411-b6a5d4f31634?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'office-desk-supplies',
                        'name_ar' => 'مستلزمات المكتب والتنظيم',
                        'name_en' => 'Office & Desk Supplies',
                        'icon' => 'inventory',
                        'products' => [
                            ['model' => 'SIM-STN-05', 'brand' => null, 'name_ar' => 'منظم مكتب شبكي معدني 5 أقسام للأدوات المكتبية', 'name_en' => '5-Compartment Metal Mesh Desk Organizer', 'price' => 275, 'compare' => 340, 'img' => 'https://images.unsplash.com/photo-1497032628192-86f99bcd76bc?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-STN-06', 'brand' => null, 'name_ar' => 'آلة حاسبة علمية 240 وظيفة للطلاب والمهندسين', 'name_en' => '240-Function Scientific Calculator with LCD', 'price' => 390, 'compare' => 460, 'img' => 'https://images.unsplash.com/photo-1574607383476-f517f260d30b?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'school-bags',
                        'name_ar' => 'حقائب مدرسية ومقالم',
                        'name_en' => 'School Bags & Cases',
                        'icon' => 'backpack',
                        'products' => [
                            ['model' => 'SIM-STN-07', 'brand' => null, 'name_ar' => 'شنطة مدرسة طبية مبطنة للظهر مع جيب لاب توب', 'name_en' => 'Ergonomic Padded School Backpack with Laptop Sleeve', 'price' => 690, 'compare' => 850, 'img' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-STN-08', 'brand' => null, 'name_ar' => 'مقلمة قماش بسوسته مزدوجة سعة كبيرة', 'name_en' => 'Large Capacity Dual-Zipper Canvas Pencil Case', 'price' => 130, 'compare' => 165, 'img' => 'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'crafts-jewelry-gifts' => [
                'store' => 'khan-el-khalili-artisans',
                'subcategories' => [
                    [
                        'slug' => 'handmade-copper-wood',
                        'name_ar' => 'مشغولات نحاس وخشب يدوية',
                        'name_en' => 'Handmade Copper & Wood',
                        'icon' => 'handyman',
                        'products' => [
                            ['model' => 'SIM-CRF-01', 'brand' => null, 'name_ar' => 'صينية نحاس منقوشة يدوياً من خان الخليلي 40 سم', 'name_en' => 'Hand-Engraved Khan El-Khalili Brass Serving Tray', 'price' => 1150, 'compare' => 1400, 'img' => 'https://images.unsplash.com/photo-1513519245088-0e12902e5a38?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-CRF-02', 'brand' => null, 'name_ar' => 'علبة مجوهرات خشب مطعمة بالصدف الطبيعي', 'name_en' => 'Mother-of-Pearl Inlaid Wooden Jewelry Box', 'price' => 790, 'compare' => 980, 'img' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'silver-jewelry',
                        'name_ar' => 'فضيات وإكسسوارات تراثية',
                        'name_en' => 'Silver Jewelry',
                        'icon' => 'diamond',
                        'products' => [
                            ['model' => 'SIM-CRF-03', 'brand' => null, 'name_ar' => 'خاتم فضة عيار 925 بحجر عقيق يماني طبيعي', 'name_en' => '925 Sterling Silver Ring with Natural Agate', 'price' => 1450, 'compare' => 1750, 'img' => 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-CRF-04', 'brand' => null, 'name_ar' => 'سلسلة فضة عيار 925 بتعليقة مفتاح الحياة الفرعوني', 'name_en' => '925 Silver Ankh Key of Life Necklace', 'price' => 950, 'compare' => 1150, 'img' => 'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'gift-sets',
                        'name_ar' => 'أطقم هدايا تذكارية',
                        'name_en' => 'Gift Sets',
                        'icon' => 'card_giftcard',
                        'products' => [
                            ['model' => 'SIM-CRF-05', 'brand' => null, 'name_ar' => 'بوكس هدية فاخر (شمعة معطرة + كوب سيراميك يدوي)', 'name_en' => 'Artisan Gift Box (Scented Candle & Ceramic Mug)', 'price' => 580, 'compare' => 720, 'img' => 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-CRF-06', 'brand' => null, 'name_ar' => 'طقم قهوة عربي نحاس 6 فناجين مع سبرتاية', 'name_en' => 'Traditional Brass Arabic Coffee Set (6 Cups)', 'price' => 1290, 'compare' => 1550, 'img' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'oriental-lanterns',
                        'name_ar' => 'فوانيس ومصابيح شرقية',
                        'name_en' => 'Oriental Lanterns',
                        'icon' => 'lantern',
                        'products' => [
                            ['model' => 'SIM-CRF-07', 'brand' => null, 'name_ar' => 'فانوس نحاس زجاج ملون ارتفاع 45 سم صناعة يدوية', 'name_en' => 'Handcrafted Stained Glass & Brass Oriental Lantern', 'price' => 650, 'compare' => 820, 'img' => 'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-CRF-08', 'brand' => null, 'name_ar' => 'أباجورة أرابيسك خشب مفرغ بإضاءة دافئة', 'name_en' => 'Carved Arabesque Wooden Table Lantern', 'price' => 490, 'compare' => 600, 'img' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'footwear-leather' => [
                'store' => 'el-ameed-leather-ataba',
                'subcategories' => [
                    [
                        'slug' => 'mens-shoes',
                        'name_ar' => 'أحذية رجالي جلد وكاجوال',
                        'name_en' => 'Men\'s Shoes',
                        'icon' => 'hiking',
                        'products' => [
                            ['model' => 'SIM-FTW-01', 'brand' => null, 'name_ar' => 'حذاء رجالي جلد طبيعي كلاسيك نعل طبي مريح', 'name_en' => 'Genuine Leather Classic Men\'s Dress Shoes', 'price' => 1250, 'compare' => 1550, 'img' => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-FTW-02', 'brand' => 'adidas', 'name_ar' => 'سنيكرز رجالي رياضي خفيف الوزن أبيض', 'name_en' => 'Lightweight White Men\'s Everyday Sneakers', 'price' => 1850, 'compare' => 2200, 'img' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'womens-shoes',
                        'name_ar' => 'أحذية حريمي',
                        'name_en' => 'Women\'s Shoes',
                        'icon' => 'snowshoeing',
                        'products' => [
                            ['model' => 'SIM-FTW-03', 'brand' => null, 'name_ar' => 'حذاء باليرينا حريمي جلد طري مريح للمشي', 'name_en' => 'Soft Leather Comfortable Women\'s Ballet Flats', 'price' => 790, 'compare' => 980, 'img' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-FTW-04', 'brand' => 'nike', 'name_ar' => 'حذاء جري حريمي نعل مبطن للرياضة والمشي', 'name_en' => 'Women\'s Cushioned Running & Walking Sneakers', 'price' => 1950, 'compare' => 2350, 'img' => 'https://images.unsplash.com/photo-1560769629-975ec94e6a86?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'leather-bags-wallets',
                        'name_ar' => 'شنط ومحافظ جلد طبيعي',
                        'name_en' => 'Leather Bags & Wallets',
                        'icon' => 'wallet',
                        'products' => [
                            ['model' => 'SIM-FTW-05', 'brand' => null, 'name_ar' => 'محفظة رجالي جلد بقري طبيعي 8 جيوب بطاقات', 'name_en' => 'Full-Grain Leather Men\'s Bifold Wallet', 'price' => 380, 'compare' => 480, 'img' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-FTW-06', 'brand' => null, 'name_ar' => 'شنطة لاب توب ووثائق جلد طبيعي بني', 'name_en' => 'Executive Brown Leather Briefcase Bag', 'price' => 2150, 'compare' => 2600, 'img' => 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'belts-accessories',
                        'name_ar' => 'أحزمة وإكسسوارات جلدية',
                        'name_en' => 'Belts & Accessories',
                        'icon' => 'style',
                        'products' => [
                            ['model' => 'SIM-FTW-07', 'brand' => null, 'name_ar' => 'حزام رجالي جلد طبيعي وجهين أسود وبني', 'name_en' => 'Reversible Black & Brown Genuine Leather Belt', 'price' => 340, 'compare' => 420, 'img' => 'https://images.unsplash.com/photo-1624222247344-550fb60583dc?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-FTW-08', 'brand' => null, 'name_ar' => 'طقم هدية جلد طبيعي (حزام + محفظة + ميدالية)', 'name_en' => '3-Piece Genuine Leather Men\'s Gift Box', 'price' => 750, 'compare' => 920, 'img' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'beauty-personal-care' => [
                'store' => 'royal-beauty-mosky',
                'subcategories' => [
                    [
                        'slug' => 'skincare',
                        'name_ar' => 'العناية بالبشرة',
                        'name_en' => 'Skincare',
                        'icon' => 'face',
                        'products' => [
                            ['model' => 'SIM-BTY-01', 'brand' => null, 'name_ar' => 'غسول مرطب للبشرة العادية والجافة 236 مل', 'name_en' => 'Hydrating Facial Cleanser 236ml', 'price' => 495, 'compare' => 590, 'img' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BTY-02', 'brand' => null, 'name_ar' => 'واقي شمس SPF 50+ خفيف بدون لمعان 50 مل', 'name_en' => 'Invisible Fluid Sunscreen SPF 50+ 50ml', 'price' => 620, 'compare' => 750, 'img' => 'https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'perfumes-oud',
                        'name_ar' => 'عطور وعود',
                        'name_en' => 'Perfumes & Oud',
                        'icon' => 'spa',
                        'products' => [
                            ['model' => 'SIM-BTY-03', 'brand' => null, 'name_ar' => 'عطر أو دو بارفان شرقي بالعود والعنبر 100 مل', 'name_en' => 'Oriental Oud & Amber Eau de Parfum 100ml', 'price' => 1250, 'compare' => 1550, 'img' => 'https://images.unsplash.com/photo-1541643600914-78b084683601?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BTY-04', 'brand' => null, 'name_ar' => 'عطر نسائي زهري فانيليا ثابت 100 مل', 'name_en' => 'Floral Vanilla Women\'s Eau de Parfum 100ml', 'price' => 980, 'compare' => 1200, 'img' => 'https://images.unsplash.com/photo-1594035910387-fea47794261f?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'hair-care',
                        'name_ar' => 'العناية بالشعر',
                        'name_en' => 'Hair Care',
                        'icon' => 'content_cut',
                        'products' => [
                            ['model' => 'SIM-BTY-05', 'brand' => null, 'name_ar' => 'سيروم الأرجان المغربي لإصلاح وتنعيم الشعر 100 مل', 'name_en' => 'Moroccan Argan Oil Repair Hair Serum 100ml', 'price' => 360, 'compare' => 450, 'img' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BTY-06', 'brand' => null, 'name_ar' => 'شامبو خالي من السلفات للشعر الجاف والتالف 400 مل', 'name_en' => 'Sulfate-Free Keratin Repair Shampoo 400ml', 'price' => 290, 'compare' => 360, 'img' => 'https://images.unsplash.com/photo-1535585209827-a15fcdbc4c2d?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'makeup-cosmetics',
                        'name_ar' => 'مكياج ومستحضرات تجميل',
                        'name_en' => 'Makeup & Cosmetics',
                        'icon' => 'brush',
                        'products' => [
                            ['model' => 'SIM-BTY-07', 'brand' => null, 'name_ar' => 'ماسكارا تكثيف وتطويل الرموش مقاومة للماء', 'name_en' => 'Volumizing & Lengthening Waterproof Mascara', 'price' => 340, 'compare' => 420, 'img' => 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BTY-08', 'brand' => null, 'name_ar' => 'باليت ظلال عيون 12 لون نود مطفي ولامع', 'name_en' => '12-Shade Matte & Shimmer Nude Eyeshadow Palette', 'price' => 490, 'compare' => 600, 'img' => 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'tools-hardware' => [
                'store' => 'el-warsha-tools-ataba',
                'subcategories' => [
                    [
                        'slug' => 'power-tools',
                        'name_ar' => 'عدد كهربائية وشنيور',
                        'name_en' => 'Power Tools',
                        'icon' => 'construction',
                        'products' => [
                            ['model' => 'SIM-TLS-01', 'brand' => 'bosch', 'name_ar' => 'شنيور لاسلكي 18 فولت مع بطاريتين وشنطة عدد', 'name_en' => '18V Cordless Hammer Drill Kit with 2 Batteries', 'price' => 3850, 'compare' => 4400, 'img' => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TLS-02', 'brand' => 'bosch', 'name_ar' => 'صاروخ تقطيع وجلخ 4.5 بوصة 850 وات', 'name_en' => '850W 115mm Angle Grinder Heavy Duty', 'price' => 2150, 'compare' => 2500, 'img' => 'https://images.unsplash.com/photo-1572981779307-38b8cabb2407?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'hand-tools',
                        'name_ar' => 'عدد يدوية وشنط صيانة',
                        'name_en' => 'Hand Tools',
                        'icon' => 'build',
                        'products' => [
                            ['model' => 'SIM-TLS-03', 'brand' => null, 'name_ar' => 'شنطة عدد يدوية 46 قطعة مفكات وبنس ومفاتيح', 'name_en' => '46-Piece Mechanic Socket & Screwdriver Set', 'price' => 950, 'compare' => 1150, 'img' => 'https://images.unsplash.com/photo-1581147036324-c17ac41dfa6c?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TLS-04', 'brand' => null, 'name_ar' => 'متر قياس ليزر ديجيتال مدى 40 متر', 'name_en' => '40m Digital Laser Distance Meter', 'price' => 1150, 'compare' => 1380, 'img' => 'https://images.unsplash.com/photo-1530124566582-a618bc2615dc?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'electrical-supplies',
                        'name_ar' => 'أدوات ومستلزمات كهرباء',
                        'name_en' => 'Electrical Supplies',
                        'icon' => 'electrical_services',
                        'products' => [
                            ['model' => 'SIM-TLS-05', 'brand' => null, 'name_ar' => 'جهاز أفوميتر ديجيتال لقياس الجهد والتيار', 'name_en' => 'Digital Multimeter Auto-Ranging AC/DC Tester', 'price' => 540, 'compare' => 680, 'img' => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TLS-06', 'brand' => null, 'name_ar' => 'مشترك كهرباء 6 مداخل بحماية ضد زيادة الجهد 3 متر', 'name_en' => '6-Outlet Surge Protector Power Strip 3m Cable', 'price' => 420, 'compare' => 520, 'img' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'plumbing-hardware',
                        'name_ar' => 'سباكة ولوازم منزلية',
                        'name_en' => 'Plumbing & Hardware',
                        'icon' => 'plumbing',
                        'products' => [
                            ['model' => 'SIM-TLS-07', 'brand' => null, 'name_ar' => 'خلاط مطبخ مرن ستانلس ستيل 304', 'name_en' => '304 Stainless Steel Flexible Kitchen Faucet', 'price' => 1450, 'compare' => 1750, 'img' => 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-TLS-08', 'brand' => null, 'name_ar' => 'دش مطري ستانلس مع سماعة يد متعددة الأوضاع', 'name_en' => 'Rain Shower Head & Handheld Combo Set', 'price' => 890, 'compare' => 1100, 'img' => 'https://images.unsplash.com/photo-1585412727339-54e4bae3bbf9?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'sports-outdoors' => [
                'store' => 'champions-sports-ataba',
                'subcategories' => [
                    [
                        'slug' => 'fitness-weights',
                        'name_ar' => 'لياقة بدنية وأوزان',
                        'name_en' => 'Fitness & Weights',
                        'icon' => 'fitness_center',
                        'products' => [
                            ['model' => 'SIM-SPT-01', 'brand' => null, 'name_ar' => 'طقم دمبلز قابل للتعديل 20 كجم مع شنطة', 'name_en' => '20kg Adjustable Cast Iron Dumbbell Set with Case', 'price' => 1850, 'compare' => 2200, 'img' => 'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-SPT-02', 'brand' => null, 'name_ar' => 'سجادة يوجا وتمارين رياضية سمك 10 مم مانعة للانزلاق', 'name_en' => '10mm Non-Slip NBR Yoga & Exercise Mat', 'price' => 380, 'compare' => 480, 'img' => 'https://images.unsplash.com/photo-1592432678016-e910b452f9a2?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'football-team-sports',
                        'name_ar' => 'كرة قدم ورياضات جماعية',
                        'name_en' => 'Football & Team Sports',
                        'icon' => 'sports_soccer',
                        'products' => [
                            ['model' => 'SIM-SPT-03', 'brand' => 'adidas', 'name_ar' => 'كرة قدم احترافية مقاس 5 للنجيل الصناعي والطبيعي', 'name_en' => 'Pro Match Size 5 Seamless Football', 'price' => 690, 'compare' => 850, 'img' => 'https://images.unsplash.com/photo-1575361204480-aadea25e6e68?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-SPT-04', 'brand' => 'nike', 'name_ar' => 'شنكار حماية للساق مع جوارب تثبيت رياضية', 'name_en' => 'Lightweight Football Shin Guards with Sleeves', 'price' => 280, 'compare' => 350, 'img' => 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'camping-outdoors',
                        'name_ar' => 'تخييم ورحلات',
                        'name_en' => 'Camping & Outdoors',
                        'icon' => 'forest',
                        'products' => [
                            ['model' => 'SIM-SPT-05', 'brand' => null, 'name_ar' => 'خيمة رحلات مقاومة للماء تتسع لـ 4 أشخاص', 'name_en' => '4-Person Waterproof Instant Pop-Up Camping Tent', 'price' => 2450, 'compare' => 2950, 'img' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-SPT-06', 'brand' => null, 'name_ar' => 'ترمس حراري ستانلس ستيل يحفظ البرودة 24 ساعة 1 لتر', 'name_en' => '1L Insulated Stainless Steel Outdoor Flask', 'price' => 450, 'compare' => 560, 'img' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'sportswear',
                        'name_ar' => 'ملابس رياضية',
                        'name_en' => 'Sportswear',
                        'icon' => 'directions_run',
                        'products' => [
                            ['model' => 'SIM-SPT-07', 'brand' => 'nike', 'name_ar' => 'طقم تدريب رياضي دراي فيت خفيف للتمرين', 'name_en' => 'Dri-FIT Breathable Training T-Shirt & Shorts Set', 'price' => 950, 'compare' => 1180, 'img' => 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-SPT-08', 'brand' => 'adidas', 'name_ar' => 'سويت شيرت رياضي بسوسته للجري والتمارين', 'name_en' => 'Zip-Up Athletic Running Track Jacket', 'price' => 1250, 'compare' => 1500, 'img' => 'https://images.unsplash.com/photo-1556906781-9a412961c28c?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
            'baby-toys' => [
                'store' => 'toybox-baby-mosky',
                'subcategories' => [
                    [
                        'slug' => 'strollers-car-seats',
                        'name_ar' => 'عربيات ومقاعد أطفال',
                        'name_en' => 'Strollers & Car Seats',
                        'icon' => 'stroller',
                        'products' => [
                            ['model' => 'SIM-BBY-01', 'brand' => 'chicco', 'name_ar' => 'عربة أطفال خفيفة للسفر قابلة للطي بيد واحدة', 'name_en' => 'Compact One-Hand Fold Travel Baby Stroller', 'price' => 6499, 'compare' => 7500, 'img' => 'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BBY-02', 'brand' => 'chicco', 'name_ar' => 'كرسي سيارة للأطفال قابل للدوران 360 درجة', 'name_en' => '360-Degree Rotating Isofix Baby Car Seat', 'price' => 7900, 'compare' => 9200, 'img' => 'https://images.unsplash.com/photo-1519689680058-324335c77eba?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'building-blocks-puzzles',
                        'name_ar' => 'مكعبات وألعاب ذكاء',
                        'name_en' => 'Building Blocks & Puzzles',
                        'icon' => 'extension',
                        'products' => [
                            ['model' => 'SIM-BBY-03', 'brand' => 'lego', 'name_ar' => 'صندوق مكعبات إبداعية 484 قطعة للأطفال', 'name_en' => 'Creative Brick Building Box 484 Pieces', 'price' => 1899, 'compare' => 2250, 'img' => 'https://images.unsplash.com/photo-1587654780291-39c9404d746b?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BBY-04', 'brand' => null, 'name_ar' => 'لعبة مكعبات مغناطيسية ثلاثية الأبعاد 64 قطعة', 'name_en' => '64-Piece Magnetic Tiles 3D Building Set', 'price' => 890, 'compare' => 1100, 'img' => 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'baby-feeding-care',
                        'name_ar' => 'رضاعة وعناية بالطفل',
                        'name_en' => 'Baby Feeding & Care',
                        'icon' => 'child_care',
                        'products' => [
                            ['model' => 'SIM-BBY-05', 'brand' => 'chicco', 'name_ar' => 'جهاز تعقيم ببرونات بالبخار الكهربائي يسع 6 زجاجات', 'name_en' => 'Electric Steam Baby Bottle Sterilizer (6 Bottles)', 'price' => 1950, 'compare' => 2350, 'img' => 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BBY-06', 'brand' => null, 'name_ar' => 'حقيبة مستلزمات أم وطفل عازلة للحرارة متعددة الجيوب', 'name_en' => 'Multi-Pocket Insulated Diaper Backpack', 'price' => 780, 'compare' => 950, 'img' => 'https://images.unsplash.com/photo-1544126592-807ade215a0b?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                    [
                        'slug' => 'kids-bicycles',
                        'name_ar' => 'دراجات وسكوترات للأطفال',
                        'name_en' => 'Kids Bicycles & Scooters',
                        'icon' => 'pedal_bike',
                        'products' => [
                            ['model' => 'SIM-BBY-07', 'brand' => null, 'name_ar' => 'سكوتر أطفال 3 عجلات مضيئة قابل لتعديل الارتفاع', 'name_en' => '3-Wheel LED Light-Up Foldable Kids Scooter', 'price' => 1150, 'compare' => 1400, 'img' => 'https://images.unsplash.com/photo-1515488764279-beab7607c1e6?w=800&auto=format&fit=crop&q=80'],
                            ['model' => 'SIM-BBY-08', 'brand' => null, 'name_ar' => 'دراجة أطفال مقاس 16 بوصة بعجلات مساعدة وسلة أمامية', 'name_en' => '16-Inch Kids Bicycle with Training Wheels', 'price' => 2950, 'compare' => 3450, 'img' => 'https://images.unsplash.com/photo-1532298229144-0ec0c57515c7?w=800&auto=format&fit=crop&q=80'],
                        ],
                    ],
                ],
            ],
        ];

        $gtinSeed = 50000;

        foreach ($taxonomyPlan as $parentSlug => $group) {
            $parent = Category::where('slug', $parentSlug)->first();
            $store = $stores->get($group['store']);
            if (! $parent || ! $store) {
                continue;
            }

            // Parent has subcategories -> mark non-assignable department hub
            $parent->update([
                'is_active' => true,
                'is_assignable' => false,
                'is_nav_visible' => true,
            ]);

            foreach ($group['subcategories'] as $subIdx => $subData) {
                $sub = Category::updateOrCreate(
                    ['slug' => $subData['slug']],
                    [
                        'parent_id' => $parent->id,
                        'name_ar' => $subData['name_ar'],
                        'name_en' => $subData['name_en'],
                        'icon' => $subData['icon'],
                        'is_active' => true,
                        'is_assignable' => true,
                        'is_nav_visible' => true,
                        'sort_order' => $subIdx + 10,
                    ]
                );

                // Link store & store_type to subcategory
                DB::table('store_categories')->updateOrInsert(
                    ['store_id' => $store->id, 'category_id' => $sub->id],
                    ['updated_at' => now(), 'created_at' => now()]
                );
                if ($store->store_type_id) {
                    DB::table('store_type_categories')->updateOrInsert(
                        ['store_type_id' => $store->store_type_id, 'category_id' => $sub->id],
                        ['updated_at' => now(), 'created_at' => now()]
                    );
                }

                foreach ($subData['products'] as $pData) {
                    $gtinSeed++;
                    $brand = $pData['brand'] ? $brands->get($pData['brand']) : null;

                    $product = Product::updateOrCreate(
                        ['model' => $pData['model']],
                        [
                            'public_id' => (string) Str::ulid(),
                            'brand_id' => $brand?->id,
                            'primary_category_id' => $sub->id,
                            'name_ar' => $pData['name_ar'],
                            'name_en' => $pData['name_en'],
                            'slug' => Str::slug($pData['name_en']).'-'.strtolower($pData['model']),
                            'description_ar' => $pData['name_ar'],
                            'description_en' => $pData['name_en'],
                            'catalog_status' => CatalogStatus::Active,
                        ]
                    );

                    DB::table('product_categories')->updateOrInsert(
                        ['product_id' => $product->id, 'category_id' => $sub->id],
                        ['updated_at' => now(), 'created_at' => now()]
                    );

                    $variant = ProductVariant::firstOrCreate(
                        ['canonical_sku' => $pData['model'].'-STD'],
                        [
                            'public_id' => (string) Str::ulid(),
                            'product_id' => $product->id,
                            'gtin' => '622000'.str_pad((string) $gtinSeed, 7, '0', STR_PAD_LEFT),
                            'option_signature' => 'standard',
                            'status' => 'active',
                        ]
                    );

                    $listing = Listing::firstOrCreate(
                        [
                            'store_id' => $store->id,
                            'product_variant_id' => $variant->id,
                        ],
                        [
                            'public_id' => (string) Str::ulid(),
                            'merchant_id' => $store->merchant_id,
                            'seller_sku' => $store->slug.'-'.$variant->canonical_sku,
                            'price' => $pData['price'],
                            'compare_at_price' => $pData['compare'],
                            'currency' => 'EGP',
                            'condition' => ProductCondition::New,
                            'status' => ListingStatus::Active,
                            'visibility' => ListingVisibility::Public,
                            'stock_quantity' => 25,
                        ]
                    );

                    ListingMedia::firstOrCreate(
                        ['listing_id' => $listing->id, 'sort_order' => 0],
                        ['object_key' => $pData['img']]
                    );

                    ListingWarranty::firstOrCreate(
                        ['listing_id' => $listing->id],
                        [
                            'warranty_type' => 'seller',
                            'months' => 6,
                            'terms_ar' => 'ضمان استبدال واسترجاع لمدة 14 يوماً.',
                            'terms_en' => '14-day return and replacement guarantee.',
                        ]
                    );
                }
            }
        }

        // Clear category and catalog search caches so API reflects the new taxonomy immediately
        Cache::forget('api_categories_tree');
        Cache::forget('api_categories_flat');
        Cache::forget('api_categories_tree_v2');
        Cache::forget('api_categories_flat_v2');
        Cache::forget('categories:active:ids_tree');
        Cache::forget('mobile_home_feed_v1');
    }
}
