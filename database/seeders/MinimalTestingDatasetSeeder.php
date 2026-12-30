<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Minimal, realistic testing dataset:
 * - Exactly 1 verified store per active top-level category (14 stores total).
 * - Exactly 2 realistic products per store (28 products total) assigned to active leaf subcategories.
 * - Uses existing taxonomy, brands, store types, geography, models, and business rules.
 * - Never creates, modifies, or deletes categories or admin accounts.
 */
class MinimalTestingDatasetSeeder extends Seeder
{
    public function run(): void
    {
        $cairo = Governorate::query()->where('code', 'CAI')->first() ?? Governorate::query()->first();
        $cairoCity = City::query()->where('governorate_id', $cairo?->id)->first() ?? City::query()->first();
        $markets = Market::query()->get()->keyBy('slug');
        $fallbackMarket = $markets->get('el-ataba') ?? $markets->first();
        $storeTypes = StoreType::query()->get()->keyBy('slug');
        $categories = Category::query()->get()->keyBy('slug');
        $brands = Brand::query()->get()->keyBy('slug');
        $attributesByCatAndCode = CategoryAttribute::query()->get()->keyBy(
            static fn (CategoryAttribute $attr): string => $attr->category_id.':'.$attr->code
        );

        $resolveMarket = static fn (string $slug): ?Market => $markets->get($slug) ?? $fallbackMarket;

        $storesData = $this->storeDefinitions();

        foreach ($storesData as $def) {
            $rootCat = $categories->get($def['root_category']);
            if (! $rootCat) {
                continue;
            }

            $market = $resolveMarket($def['market']);
            $storeType = $storeTypes->get($def['store_type']);

            $owner = User::query()->firstOrCreate(
                ['email' => $def['email']],
                [
                    'public_id' => (string) Str::ulid(),
                    'first_name' => $def['owner_first'],
                    'last_name' => $def['owner_last'],
                    'phone' => $def['phone'],
                    'password_hash' => Hash::make('Merchant123!'),
                    'locale' => 'ar',
                    'status' => 'active',
                ]
            );

            if (! $owner->hasRole('merchant')) {
                $owner->assignRole('merchant');
            }

            $merchant = Merchant::query()->firstOrCreate(
                ['display_name' => $def['merchant_name']],
                [
                    'public_id' => (string) Str::ulid(),
                    'legal_name' => $def['legal_name'],
                    'business_type' => BusinessType::Both,
                    'description' => $def['description_ar'],
                    'verification_status' => VerificationStatus::Approved,
                    'status' => MerchantStatus::Active,
                ]
            );

            DB::table('merchant_members')->updateOrInsert(
                ['merchant_id' => $merchant->id, 'user_id' => $owner->id],
                ['role' => 'owner', 'status' => 'active', 'updated_at' => now(), 'created_at' => now()]
            );

            $storeCoverPhotos = [
                'electronics' => 'images/stores/store-tech.jpg',
                'home-appliances' => 'images/stores/store-appliances.jpg',
                'fashion-clothing' => 'images/stores/store-flagship.jpg',
                'furniture-home-decor' => 'images/stores/store-flagship.jpg',
                'textiles-fabrics' => 'images/stores/store-flagship.jpg',
                'automotive-parts' => 'images/stores/store-tech.jpg',
                'books-literature' => 'images/stores/store-flagship.jpg',
                'stationery-office' => 'images/stores/store-flagship.jpg',
                'crafts-jewelry-gifts' => 'images/stores/store-flagship.jpg',
                'footwear-leather' => 'images/stores/store-flagship.jpg',
                'beauty-personal-care' => 'images/stores/store-flagship.jpg',
                'tools-hardware' => 'images/stores/store-appliances.jpg',
                'sports-outdoors' => 'images/stores/store-mobile.jpg',
                'baby-toys' => 'images/stores/store-mobile.jpg',
            ];
            $coverAsset = $storeCoverPhotos[$def['root_category']] ?? 'images/stores/store-flagship.jpg';

            $store = Store::query()->firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'public_id' => (string) Str::ulid(),
                    'merchant_id' => $merchant->id,
                    'market_id' => $market?->id,
                    'store_type_id' => $storeType?->id,
                    'governorate_id' => $cairo?->id,
                    'city_id' => $cairoCity?->id,
                    'district' => $def['district'],
                    'name_ar' => $def['name_ar'],
                    'name_en' => $def['name_en'],
                    'description' => $def['description_ar'],
                    'contact_phone' => $def['phone'],
                    'logo_key' => $coverAsset,
                    'storefront_photo_key' => $coverAsset,
                    'status' => StoreStatus::Active,
                    'verification_status' => StoreVerificationStatus::Verified,
                    'visibility' => StoreVisibility::Public,
                    'category_scope' => 'preset',
                ]
            );

            $storeProducts = array_slice($def['products'], 0, 2);

            // Sync store categories: root + active descendants used by this store's products
            $syncCategories = [
                $rootCat->id => ['is_primary' => true],
            ];
            foreach ($storeProducts as $pDef) {
                $leaf = $categories->get($pDef['category']);
                if ($leaf && ! isset($syncCategories[$leaf->id])) {
                    $syncCategories[$leaf->id] = ['is_primary' => false];
                }
            }
            $store->categories()->sync($syncCategories);

            DB::table('store_locations')->updateOrInsert(
                ['store_id' => $store->id],
                [
                    'address_text' => $def['district'].' - '.$def['name_ar'],
                    'plus_code' => '8G2H26XW+22',
                    'latitude' => $market?->latitude ?? 30.0489,
                    'longitude' => $market?->longitude ?? 31.2465,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            for ($day = 0; $day <= 6; $day++) {
                DB::table('store_hours')->updateOrInsert(
                    ['store_id' => $store->id, 'weekday' => $day],
                    [
                        'opens_at' => '10:00:00',
                        'closes_at' => '22:30:00',
                        'is_closed' => ($day === 5),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            foreach ($storeProducts as $pDef) {
                $leafCat = $categories->get($pDef['category']);
                if (! $leafCat) {
                    continue;
                }

                $brandId = isset($pDef['brand']) ? $brands->get($pDef['brand'])?->id : null;

                $product = Product::query()->firstOrCreate(
                    ['model' => $pDef['model']],
                    [
                        'public_id' => (string) Str::ulid(),
                        'brand_id' => $brandId,
                        'primary_category_id' => $leafCat->id,
                        'name_ar' => $pDef['name_ar'],
                        'name_en' => $pDef['name_en'],
                        'description_ar' => $pDef['desc_ar'],
                        'description_en' => $pDef['desc_en'],
                        'catalog_status' => CatalogStatus::Active,
                        'created_by' => $owner->id,
                    ]
                );

                $product->categories()->syncWithoutDetaching([$leafCat->id]);

                // Attach specifications where CategoryAttribute definitions exist
                if (! empty($pDef['specs'])) {
                    foreach ($pDef['specs'] as $specKey => $specVal) {
                        // Search leaf -> parent -> root for the matching attribute code
                        $matchedAttr = null;
                        $cursor = $leafCat;
                        while ($cursor) {
                            $candidate = $attributesByCatAndCode->get($cursor->id.':'.$specKey);
                            if ($candidate) {
                                $matchedAttr = $candidate;
                                break;
                            }
                            $cursor = $cursor->parent_id
                                ? $categories->firstWhere('id', $cursor->parent_id)
                                : null;
                        }

                        if ($matchedAttr) {
                            ProductAttributeValue::query()->updateOrCreate(
                                [
                                    'product_id' => $product->id,
                                    'category_attribute_id' => $matchedAttr->id,
                                ],
                                [
                                    'value_text_en' => (string) $specVal['en'],
                                    'value_text_ar' => (string) $specVal['ar'],
                                ]
                            );
                        }
                    }
                }

                $variants = $pDef['variants'] ?? [
                    ['sku' => $pDef['model'].'-STD', 'sig' => 'edition:standard'],
                ];

                foreach ($variants as $vIdx => $vDef) {
                    $variant = ProductVariant::query()->firstOrCreate(
                        ['canonical_sku' => $vDef['sku']],
                        [
                            'public_id' => (string) Str::ulid(),
                            'product_id' => $product->id,
                            'option_signature' => $vDef['sig'],
                            'status' => 'active',
                        ]
                    );

                    $listing = Listing::query()->firstOrCreate(
                        [
                            'store_id' => $store->id,
                            'product_variant_id' => $variant->id,
                        ],
                        [
                            'public_id' => (string) Str::ulid(),
                            'merchant_id' => $merchant->id,
                            'seller_sku' => $vDef['sku'],
                            'price' => $pDef['price'] + ($vIdx * 0),
                            'compare_at_price' => $pDef['compare_price'] ?? null,
                            'currency' => (string) config('storefront.currency', 'EGP'),
                            'condition' => ProductCondition::New,
                            'status' => ListingStatus::Active,
                            'visibility' => ListingVisibility::Public,
                            'stock_quantity' => $pDef['stock'] ?? 20,
                        ]
                    );

                    ListingMedia::query()->firstOrCreate(
                        [
                            'listing_id' => $listing->id,
                            'sort_order' => 0,
                        ],
                        [
                            'object_key' => $pDef['image'],
                        ]
                    );

                    if (($pDef['warranty_months'] ?? 12) > 0) {
                        ListingWarranty::query()->firstOrCreate(
                            ['listing_id' => $listing->id],
                            [
                                'warranty_type' => $pDef['warranty_type'] ?? 'official',
                                'months' => $pDef['warranty_months'] ?? 12,
                                'terms_ar' => $pDef['warranty_notes'] ?? 'ضمان محلي معتمد ضد عيوب الصناعة',
                                'terms_en' => 'Official local warranty against manufacturing defects.',
                            ]
                        );
                    }
                }
            }
        }

        $this->seedNamedStores($cairo, $cairoCity, $markets, $fallbackMarket, $storeTypes, $categories);

        Cache::flush();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function storeDefinitions(): array
    {
        return [
            [
                'root_category' => 'electronics',
                'slug' => 'tech-hub-abdel-aziz',
                'store_type' => 'mobiles-computers',
                'market' => 'abdel-aziz-street',
                'district' => 'شارع عبد العزيز - وسط البلد',
                'email' => 'merchant.electronics@shoppingstreets.eg',
                'owner_first' => 'Tarek',
                'owner_last' => 'Kamal',
                'phone' => '+201020000001',
                'merchant_name' => 'تك هب للإلكترونيات (Tech Hub Electronics)',
                'legal_name' => 'شركة تك هب لتجارة الأجهزة الذكية ش.م.م',
                'name_ar' => 'تك هب للإلكترونيات',
                'name_en' => 'Tech Hub Electronics',
                'description_ar' => 'موزع معتمد للهواتف الذكية واللابتوب والشاشات والسماعات وأجهزة الألعاب بشارع عبد العزيز.',
                'products' => [
                    [
                        'model' => 'MIN-ELE-01',
                        'category' => 'smartphones',
                        'brand' => 'samsung',
                        'name_ar' => 'سامسونج جالاكسي S24 ألترا 5G سعة 256 جيجابايت',
                        'name_en' => 'Samsung Galaxy S24 Ultra 5G 256GB',
                        'desc_ar' => 'معالج Snapdragon 8 Gen 3، شاشة Dynamic AMOLED 2X مقاس 6.8 بوصة، كاميرا 200 ميجابكسل، إطار تيتانيوم.',
                        'desc_en' => 'Snapdragon 8 Gen 3, 6.8" 120Hz Dynamic AMOLED display, 200MP quad camera, S Pen included.',
                        'image' => 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=800&auto=format&fit=crop&q=80',
                        'price' => 54999,
                        'compare_price' => 59999,
                        'stock' => 15,
                        'warranty_months' => 12,
                        'specs' => [
                            'storage' => ['en' => '256GB', 'ar' => '256 جيجابايت'],
                            'ram' => ['en' => '12GB', 'ar' => '12 جيجا'],
                            'operating_system' => ['en' => 'Android', 'ar' => 'Android'],
                            'screen_size' => ['en' => '6.8', 'ar' => '6.8'],
                            'warranty_duration' => ['en' => '12', 'ar' => '12'],
                        ],
                        'variants' => [
                            ['sku' => 'TH-S24U-256-GRY', 'sig' => 'color:titanium_gray|storage:256gb'],
                            ['sku' => 'TH-S24U-256-BLK', 'sig' => 'color:titanium_black|storage:256gb'],
                        ],
                    ],
                    [
                        'model' => 'MIN-ELE-02',
                        'category' => 'smartphones',
                        'brand' => 'apple',
                        'name_ar' => 'أبل آيفون 16 برو ماكس سعة 256 جيجابايت',
                        'name_en' => 'Apple iPhone 16 Pro Max 256GB',
                        'desc_ar' => 'شريحة A18 Pro، شاشة Super Retina XDR مقاس 6.9 بوصة، زر التحكم في الكاميرا وتصميم تيتانيوم.',
                        'desc_en' => 'A18 Pro chip, 6.9" Super Retina XDR ProMotion display, 48MP Fusion camera, titanium frame.',
                        'image' => 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=800&auto=format&fit=crop&q=80',
                        'price' => 74999,
                        'compare_price' => 79500,
                        'stock' => 10,
                        'warranty_months' => 12,
                        'specs' => [
                            'storage' => ['en' => '256GB', 'ar' => '256 جيجابايت'],
                            'ram' => ['en' => '8GB', 'ar' => '8 جيجا'],
                            'operating_system' => ['en' => 'iOS', 'ar' => 'Apple iOS'],
                            'screen_size' => ['en' => '6.9', 'ar' => '6.9'],
                            'warranty_duration' => ['en' => '12', 'ar' => '12'],
                        ],
                        'variants' => [
                            ['sku' => 'TH-IP16PM-256-DST', 'sig' => 'color:desert_titanium|storage:256gb'],
                        ],
                    ],
                    [
                        'model' => 'MIN-ELE-03',
                        'category' => 'laptops-computers',
                        'brand' => 'dell',
                        'name_ar' => 'لابتوب ديل XPS 15 بمعالج Core i7 ورام 16 جيجابايت',
                        'name_en' => 'Dell XPS 15 Intel Core i7 16GB RAM 512GB SSD',
                        'desc_ar' => 'شاشة InfinityEdge 15.6 بوصة FHD+، معالج Intel Core i7 الجيل 13، قرص SSD سريع 512 جيجابايت.',
                        'desc_en' => '15.6" FHD+ InfinityEdge display, 13th Gen Intel Core i7, 16GB DDR5, 512GB NVMe SSD.',
                        'image' => 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&auto=format&fit=crop&q=80',
                        'price' => 62500,
                        'compare_price' => 68000,
                        'stock' => 8,
                        'warranty_months' => 24,
                        'specs' => [
                            'warranty_duration' => ['en' => '24', 'ar' => '24'],
                        ],
                    ],
                    [
                        'model' => 'MIN-ELE-04',
                        'category' => 'audio-headphones',
                        'brand' => 'sony',
                        'name_ar' => 'سماعة رأس سوني WH-1000XM5 بعزل ضوضاء احترافي',
                        'name_en' => 'Sony WH-1000XM5 Noise Canceling Headphones',
                        'desc_ar' => 'عزل ضوضاء رائد في فئتها، بطارية حتى 30 ساعة، صوت Hi-Res ومكالمات فائقة الوضوح.',
                        'desc_en' => 'Industry-leading ANC, 30-hour battery life, Hi-Res audio, crystal-clear hands-free calling.',
                        'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&auto=format&fit=crop&q=80',
                        'price' => 16900,
                        'compare_price' => 19200,
                        'stock' => 22,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-ELE-05',
                        'category' => 'gaming-consoles',
                        'brand' => 'sony',
                        'name_ar' => 'بلايستيشن 5 سليم إصدار القرص 1 تيرابايت',
                        'name_en' => 'PlayStation 5 Slim Disc Edition 1TB',
                        'desc_ar' => 'تصميم أنحف مع سعة تخزين 1 تيرابايت SSD ودعم دقة 4K بمعدل 120 إطار في الثانية وذراع DualSense.',
                        'desc_en' => 'Sleeker design, 1TB ultra-high speed SSD, 4K 120fps gaming, DualSense wireless controller.',
                        'image' => 'https://images.unsplash.com/photo-1606813907291-d86efa9b94db?w=800&auto=format&fit=crop&q=80',
                        'price' => 29500,
                        'compare_price' => 32000,
                        'stock' => 12,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-ELE-06',
                        'category' => 'tablets',
                        'brand' => 'apple',
                        'name_ar' => 'آيباد إير M2 شاشة 11 بوصة واي فاي 128 جيجابايت',
                        'name_en' => 'Apple iPad Air M2 11-inch Wi-Fi 128GB',
                        'desc_ar' => 'شريحة Apple M2 فائقة الأداء، شاشة Liquid Retina رائعة ودعم Apple Pencil Pro.',
                        'desc_en' => 'Powerful Apple M2 chip, vibrant 11" Liquid Retina display, Apple Pencil Pro support.',
                        'image' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=800&auto=format&fit=crop&q=80',
                        'price' => 31500,
                        'compare_price' => 34000,
                        'stock' => 14,
                        'warranty_months' => 12,
                    ],
                ],
            ],
            [
                'root_category' => 'home-appliances',
                'slug' => 'al-nour-abdel-aziz',
                'store_type' => 'appliances-electronics',
                'market' => 'abdel-aziz-street',
                'district' => 'شارع عبد العزيز - تقاطع عابدين',
                'email' => 'merchant.appliances@shoppingstreets.eg',
                'owner_first' => 'Nour',
                'owner_last' => 'El-Din',
                'phone' => '+201020000002',
                'merchant_name' => 'النور للأجهزة المنزلية (Al Nour Home Appliances)',
                'legal_name' => 'محلات النور لتجارة الأدوات المنزلية والكهربائية',
                'name_ar' => 'النور للأجهزة المنزلية',
                'name_en' => 'Al Nour Home Appliances',
                'description_ar' => 'صرح الأجهزة المنزلية والكهربائية: شاشات، ثلاجات، غسالات، تكييفات وأجهزة مطبخ بضمان الوكيل.',
                'products' => [
                    [
                        'model' => 'MIN-HAP-01',
                        'category' => 'televisions',
                        'brand' => 'lg',
                        'name_ar' => 'شاشة إل جي 55 بوصة OLED C3 سمارت 4K',
                        'name_en' => 'LG 55" OLED C3 4K Smart TV',
                        'desc_ar' => 'شاشة OLED ذاتية الإضاءة بدقة 4K، معدل تحديث 120 هرتز ونظام webOS الذكي.',
                        'desc_en' => 'Self-lit 4K OLED panel, 120Hz refresh rate, Dolby Vision, webOS smart platform.',
                        'image' => 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800&auto=format&fit=crop&q=80',
                        'price' => 48999,
                        'compare_price' => 54000,
                        'stock' => 7,
                        'warranty_months' => 24,
                        'specs' => [
                            'screen_size' => ['en' => '55', 'ar' => '55'],
                            'resolution' => ['en' => '4K UHD', 'ar' => '4K Ultra HD'],
                            'display_tech' => ['en' => 'OLED', 'ar' => 'OLED'],
                            'smart_tv' => ['en' => '1', 'ar' => '1'],
                            'refresh_rate' => ['en' => '120', 'ar' => '120'],
                            'energy_class' => ['en' => 'A+', 'ar' => 'A+'],
                        ],
                    ],
                    [
                        'model' => 'MIN-HAP-02',
                        'category' => 'refrigerators',
                        'brand' => 'samsung',
                        'name_ar' => 'ثلاجة سامسونج ديجيتال إنفرتر نو فروست 450 لتر',
                        'name_en' => 'Samsung Digital Inverter No-Frost Refrigerator 450L',
                        'desc_ar' => 'نظام تبريد مزدوج Twin Cooling Plus، موفرة للطاقة بضاغط إنفرتر وستانلس مقاوم للبصمات.',
                        'desc_en' => 'Twin Cooling Plus technology, Digital Inverter compressor, 450L top-mount stainless steel.',
                        'image' => 'https://images.unsplash.com/photo-1571175443880-49e1d25b2bc5?w=800&auto=format&fit=crop&q=80',
                        'price' => 31500,
                        'compare_price' => 35000,
                        'stock' => 9,
                        'warranty_months' => 36,
                        'specs' => [
                            'total_capacity' => ['en' => '450', 'ar' => '450'],
                            'refrigerator_type' => ['en' => 'top_mount', 'ar' => 'top_mount'],
                            'energy_class' => ['en' => 'A++', 'ar' => 'A++'],
                        ],
                    ],
                    [
                        'model' => 'MIN-HAP-03',
                        'category' => 'washing-machines',
                        'brand' => 'lg',
                        'name_ar' => 'غسالة إل جي تحميل أمامي 9 كجم إنفرتر بالبخار',
                        'name_en' => 'LG 9kg Front Load Inverter Steam Washing Machine',
                        'desc_ar' => 'موتور Direct Drive هادئ وموفر للطاقة، برنامج تعقيم بالبخار وسعة مثالية للعائلة.',
                        'desc_en' => 'Direct Drive inverter motor, Steam+ hygiene cycle, 1400 RPM spin speed, 9kg capacity.',
                        'image' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=800&auto=format&fit=crop&q=80',
                        'price' => 23900,
                        'compare_price' => 26500,
                        'stock' => 11,
                        'warranty_months' => 24,
                        'specs' => [
                            'capacity' => ['en' => '9', 'ar' => '9'],
                            'loading_type' => ['en' => 'front_load', 'ar' => 'front_load'],
                            'inverter_tech' => ['en' => '1', 'ar' => '1'],
                            'energy_class' => ['en' => 'A+++', 'ar' => 'A+++'],
                        ],
                    ],
                    [
                        'model' => 'MIN-HAP-04',
                        'category' => 'air-conditioners',
                        'brand' => 'hisense',
                        'name_ar' => 'تكييف سبليت إنفرتر 1.5 حصان بارد وساخن',
                        'name_en' => '1.5 HP Inverter Split Air Conditioner Hot & Cold',
                        'desc_ar' => 'تبريد سريع وهادئ بتقنية الإنفرتر لتوفير الكهرباء مع فلتر لتنقية الهواء.',
                        'desc_en' => 'Energy-saving inverter compressor, rapid cooling/heating, low-noise indoor unit.',
                        'image' => 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=800&auto=format&fit=crop&q=80',
                        'price' => 22400,
                        'compare_price' => 25000,
                        'stock' => 10,
                        'warranty_months' => 60,
                    ],
                    [
                        'model' => 'MIN-HAP-05',
                        'category' => 'vacuum-cleaners',
                        'brand' => 'bosch',
                        'name_ar' => 'مكنسة بوش لاسلكية قابلة للشحن 2 في 1',
                        'name_en' => 'Bosch Readyy Cordless 2-in-1 Stick Vacuum',
                        'desc_ar' => 'خفيفة الوزن وعملية مع بطارية ليثيوم طويلة العمر وشفط قوي للسجاد والأرضيات.',
                        'desc_en' => 'Lightweight cordless design, lithium-ion battery, detachable handheld vacuum for quick cleans.',
                        'image' => 'https://images.unsplash.com/photo-1558317374-067fb5f30001?w=800&auto=format&fit=crop&q=80',
                        'price' => 8900,
                        'compare_price' => 9800,
                        'stock' => 16,
                        'warranty_months' => 24,
                    ],
                ],
            ],
            [
                'root_category' => 'fashion-clothing',
                'slug' => 'dar-el-anaka-wekala',
                'store_type' => 'fashion-boutique',
                'market' => 'wekalet-el-balah',
                'district' => 'وكالة البلح - بولاق أبو العلا',
                'email' => 'merchant.fashion@shoppingstreets.eg',
                'owner_first' => 'Ahmed',
                'owner_last' => 'El-Shenawy',
                'phone' => '+201020000003',
                'merchant_name' => 'دار الأناقة للأزياء (Dar El-Anaka Fashion)',
                'legal_name' => 'شركة دار الأناقة لتجارة الملابس الجاهزة ش.ذ.م.م',
                'name_ar' => 'دار الأناقة للأزياء',
                'name_en' => 'Dar El-Anaka Fashion',
                'description_ar' => 'أحدث الملابس الرجالية والنسائية والأطفال والشنط بخامات قطنية مصرية عالية الجودة.',
                'products' => [
                    [
                        'model' => 'MIN-FSH-01',
                        'category' => 'mens-clothing',
                        'brand' => 'concrete',
                        'name_ar' => 'قميص قطن مصري 100% سليم فيت رجالي',
                        'name_en' => '100% Egyptian Cotton Slim Fit Men Shirt',
                        'desc_ar' => 'قميص كلاسيك وكاجوال من القطن المصري طويل التيلة بقصة مريحة وجودة خياطة متقنة.',
                        'desc_en' => 'Tailored slim-fit shirt crafted from breathable long-staple Egyptian cotton.',
                        'image' => 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800&auto=format&fit=crop&q=80',
                        'price' => 980,
                        'compare_price' => 1200,
                        'stock' => 40,
                        'warranty_months' => 1,
                        'variants' => [
                            ['sku' => 'DA-SHRT-WHT-L', 'sig' => 'color:white|size:L'],
                            ['sku' => 'DA-SHRT-BLU-M', 'sig' => 'color:sky_blue|size:M'],
                        ],
                    ],
                    [
                        'model' => 'MIN-FSH-02',
                        'category' => 'womens-clothing',
                        'brand' => 'cottonil',
                        'name_ar' => 'فستان كاجوال صيفي قطن طبيعي بتصميم انسيابي',
                        'name_en' => 'Flowy Pure Cotton Casual Summer Dress',
                        'desc_ar' => 'فستان قطني ناعم ومريح للارتداء اليومي بألوان هادئة وثابتة.',
                        'desc_en' => 'Breathable 100% cotton everyday dress with a relaxed silhouette.',
                        'image' => 'https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=800&auto=format&fit=crop&q=80',
                        'price' => 1150,
                        'compare_price' => 1400,
                        'stock' => 30,
                        'warranty_months' => 1,
                    ],
                    [
                        'model' => 'MIN-FSH-03',
                        'category' => 'kids-clothing',
                        'brand' => 'cottonil',
                        'name_ar' => 'طقم أطفال قطني 100% تيشيرت وبنطلون رياضي',
                        'name_en' => 'Kids 100% Cotton Two-Piece Tee & Jogger Set',
                        'desc_ar' => 'طقم أطفال ناعم على البشرة ومناسب للحركة اليومية من القطن المصري.',
                        'desc_en' => 'Soft Egyptian cotton two-piece outfit designed for active kids.',
                        'image' => 'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=800&auto=format&fit=crop&q=80',
                        'price' => 520,
                        'compare_price' => 650,
                        'stock' => 45,
                        'warranty_months' => 1,
                    ],
                    [
                        'model' => 'MIN-FSH-04',
                        'category' => 'bags-accessories',
                        'brand' => 'nike',
                        'name_ar' => 'حقيبة ظهر رياضية مقاومة للماء سعة 24 لتر',
                        'name_en' => 'Water-Resistant Everyday Sport Backpack 24L',
                        'desc_ar' => 'حقيبة ظهر عملية بجيوب منظمة وجيب مبطن للابتوب مناسبة للجامعة والعمل.',
                        'desc_en' => 'Durable water-resistant backpack with padded laptop compartment and organizer pockets.',
                        'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80',
                        'price' => 1350,
                        'compare_price' => 1650,
                        'stock' => 25,
                        'warranty_months' => 3,
                    ],
                ],
            ],
            [
                'root_category' => 'furniture-home-decor',
                'slug' => 'manasra-home-decor',
                'store_type' => 'home-furniture',
                'market' => 'souq-el-manasra',
                'district' => 'سوق المناصرة - العتبة',
                'email' => 'merchant.furniture@shoppingstreets.eg',
                'owner_first' => 'Waleed',
                'owner_last' => 'El-Mansour',
                'phone' => '+201020000004',
                'merchant_name' => 'معارض المناصرة للأثاث (Manasra Home Furniture)',
                'legal_name' => 'شركة المناصرة للأثاث والديكور المنزلي',
                'name_ar' => 'معارض المناصرة للأثاث',
                'name_en' => 'Manasra Home Furniture',
                'description_ar' => 'أثاث منزلي مودرن وكلاسيك، غرف معيشة ونوم ووحدات إضاءة وديكور من سوق المناصرة.',
                'products' => [
                    [
                        'model' => 'MIN-FRN-01',
                        'category' => 'sofas-living-room',
                        'brand' => 'ikea',
                        'name_ar' => 'كنبة مودرن 3 مقاعد قماش قطيفة مع أرجل خشب زان',
                        'name_en' => 'Modern 3-Seater Velvet Sofa with Beech Legs',
                        'desc_ar' => 'كنبة مريحة بإسفنج عالي الكثافة وتنجيد قطيفة فاخر مقاوم للبقع.',
                        'desc_en' => 'Plush high-density foam seating upholstered in stain-resistant velvet on solid beech legs.',
                        'image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=800&auto=format&fit=crop&q=80',
                        'price' => 14500,
                        'compare_price' => 17000,
                        'stock' => 6,
                        'warranty_months' => 24,
                    ],
                    [
                        'model' => 'MIN-FRN-02',
                        'category' => 'bedroom-furniture',
                        'name_ar' => 'كومود خشبي بدرجين لغرفة النوم لون أوف وايت',
                        'name_en' => 'Two-Drawer Minimalist Wooden Nightstand',
                        'desc_ar' => 'تصميم عصري هادئ بمفصلات ناعمة الإغلاق وسطح مقاوم للخدش.',
                        'desc_en' => 'Clean minimalist nightstand with soft-close drawers and scratch-resistant finish.',
                        'image' => 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=800&auto=format&fit=crop&q=80',
                        'price' => 2450,
                        'compare_price' => 2900,
                        'stock' => 14,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-FRN-03',
                        'category' => 'lighting-lamps',
                        'name_ar' => 'نجفة سقف معلقة 3 كرات زجاجية مودرن',
                        'name_en' => '3-Globe Modern Pendant Chandelier',
                        'desc_ar' => 'إضاءة دافئة وأنيقة لغرف المعيشة والطعام بقاعدة معدنية ذهبية.',
                        'desc_en' => 'Architectural brass pendant light with three frosted glass globes for warm ambiance.',
                        'image' => 'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?w=800&auto=format&fit=crop&q=80',
                        'price' => 2650,
                        'compare_price' => 3100,
                        'stock' => 18,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-FRN-04',
                        'category' => 'wall-decor-mirrors',
                        'name_ar' => 'مرآة حائط دائرية بإطار معدني أسود 80 سم',
                        'name_en' => '80cm Matte Black Frame Round Wall Mirror',
                        'desc_ar' => 'مرآة عالية النقاء بإطار معدني مطفي تضيف اتساعاً وأناقة للمدخل أو الصالة.',
                        'desc_en' => 'Crystal-clear round wall mirror framed in powder-coated matte black aluminum.',
                        'image' => 'https://images.unsplash.com/photo-1618220179428-22790b461013?w=800&auto=format&fit=crop&q=80',
                        'price' => 1450,
                        'compare_price' => 1800,
                        'stock' => 20,
                        'warranty_months' => 6,
                    ],
                ],
            ],
            [
                'root_category' => 'textiles-fabrics',
                'slug' => 'ghouriya-textiles-house',
                'store_type' => 'home-furniture',
                'market' => 'al-ghouriya',
                'district' => 'حي الغورية - الأزهر',
                'email' => 'merchant.textiles@shoppingstreets.eg',
                'owner_first' => 'Mostafa',
                'owner_last' => 'El-Ghouri',
                'phone' => '+201020000005',
                'merchant_name' => 'بيت الغورية للأقمشة والمفروشات (Ghouriya Textiles)',
                'legal_name' => 'شركة بيت الغورية للمنسوجات والمفروشات',
                'name_ar' => 'بيت الغورية للأقمشة والمفروشات',
                'name_en' => 'Ghouriya Textiles House',
                'description_ar' => 'أرقى المنسوجات القطنية المصرية، أطقم السرير الفندقية، الستائر والسجاد والفوط.',
                'products' => [
                    [
                        'model' => 'MIN-TEX-01',
                        'category' => 'bedding-sheets',
                        'brand' => 'el-araby-home',
                        'name_ar' => 'طقم ملاية سرير قطن مصري 100% 4 قطع كينج',
                        'name_en' => '100% Egyptian Cotton 4-Piece King Sheet Set',
                        'desc_ar' => 'نسيج ساتان ناعم 400 فتلة فائق التهوية وثابت الألوان مع الغسيل المتكرر.',
                        'desc_en' => '400-thread-count Egyptian cotton sateen sheet set for hotel-grade softness.',
                        'image' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=800&auto=format&fit=crop&q=80',
                        'price' => 1350,
                        'compare_price' => 1650,
                        'stock' => 28,
                        'warranty_months' => 3,
                    ],
                    [
                        'model' => 'MIN-TEX-02',
                        'category' => 'curtains-drapes',
                        'name_ar' => 'طقم ستائر بلاك أوت عازل للضوء قطعتين',
                        'name_en' => 'Thermal Blackout Grommet Curtains (2 Panels)',
                        'desc_ar' => 'تحجب 95% من الضوء وتساعد في عزل الحرارة مع حلقات معدنية سهلة التركيب.',
                        'desc_en' => 'Blocks 95% of sunlight and insulates room temperature with rust-free grommets.',
                        'image' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?w=800&auto=format&fit=crop&q=80',
                        'price' => 1250,
                        'compare_price' => 1500,
                        'stock' => 22,
                        'warranty_months' => 3,
                    ],
                    [
                        'model' => 'MIN-TEX-03',
                        'category' => 'carpets-rugs',
                        'name_ar' => 'سجادة مودرن ناعمة مقاس 160×230 سم',
                        'name_en' => 'Soft Geometric Area Rug 160x230cm',
                        'desc_ar' => 'وبرة ناعمة سهلة التنظيف بتصميم هندسي هادئ يلائم غرف المعيشة العصرية.',
                        'desc_en' => 'Low-pile stain-resistant area rug with subtle geometric pattern.',
                        'image' => 'https://images.unsplash.com/photo-1600166898405-da9535204843?w=800&auto=format&fit=crop&q=80',
                        'price' => 2950,
                        'compare_price' => 3500,
                        'stock' => 12,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-TEX-04',
                        'category' => 'towels-bath-linens',
                        'name_ar' => 'طقم فوط حمام قطن مصري فاخر 6 قطع',
                        'name_en' => '6-Piece Luxury Egyptian Cotton Bath Towel Set',
                        'desc_ar' => 'قدرة امتصاص عالية وملمس فائق النعومة مناسبة للاستخدام اليومي وللعرائس.',
                        'desc_en' => 'Ultra-absorbent plush Turkish-hemmed Egyptian cotton towels.',
                        'image' => 'https://images.unsplash.com/photo-1616627561839-074385245ff6?w=800&auto=format&fit=crop&q=80',
                        'price' => 1150,
                        'compare_price' => 1400,
                        'stock' => 35,
                        'warranty_months' => 3,
                    ],
                ],
            ],
            [
                'root_category' => 'automotive-parts',
                'slug' => 'tawfiqia-auto-parts',
                'store_type' => 'automotive-parts',
                'market' => 'el-tawfiqia',
                'district' => 'سوق التوفيقية - وسط البلد',
                'email' => 'merchant.auto@shoppingstreets.eg',
                'owner_first' => 'Amr',
                'owner_last' => 'Salah',
                'phone' => '+201020000006',
                'merchant_name' => 'التوفيقية أوتو بارتس (Tawfiqia Auto Parts)',
                'legal_name' => 'مؤسسة التوفيقية لقطع غيار السيارات',
                'name_ar' => 'التوفيقية أوتو بارتس',
                'name_en' => 'Tawfiqia Auto Parts',
                'description_ar' => 'قطع غيار السيارات الأصلية، الزيوت، البطاريات، الإضاءة وإكسسوارات السيارات بوسط البلد.',
                'products' => [
                    [
                        'model' => 'MIN-AUT-01',
                        'category' => 'car-batteries-tires',
                        'name_ar' => 'بطارية سيارة جافة 70 أمبير بضمان عام',
                        'name_en' => '12V 70Ah Maintenance-Free Car Battery',
                        'desc_ar' => 'قوة تشغيل عالية في مختلف درجات الحرارة مع ضمان استبدال ضد عيوب الصناعة.',
                        'desc_en' => 'Reliable cold-cranking power in a sealed maintenance-free casing.',
                        'image' => 'https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?w=800&auto=format&fit=crop&q=80',
                        'price' => 3650,
                        'compare_price' => 4100,
                        'stock' => 15,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-AUT-02',
                        'category' => 'engine-oils-filters',
                        'brand' => 'castrol',
                        'name_ar' => 'زيت محرك تخليقي بالكامل 5W-30 عبوة 4 لتر',
                        'name_en' => 'Castrol Full Synthetic 5W-30 Motor Oil 4L',
                        'desc_ar' => 'حماية فائقة للمحرك حتى 10,000 كم مع تقليل الاحتكاك وتحسين استهلاك الوقود.',
                        'desc_en' => 'Advanced synthetic engine protection engineered for up to 10,000 km intervals.',
                        'image' => 'https://images.unsplash.com/photo-1635784063388-1ff609731d7d?w=800&auto=format&fit=crop&q=80',
                        'price' => 1450,
                        'compare_price' => 1650,
                        'stock' => 40,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-AUT-03',
                        'category' => 'car-accessories',
                        'name_ar' => 'طقم دواسات سيارة مطاطية 4 قطع عازلة للأتربة',
                        'name_en' => 'All-Weather Heavy Duty Rubber Floor Mats (4 pcs)',
                        'desc_ar' => 'مطاط مرن عديم الرائحة سهل الغسيل يحمي أرضية السيارة من السوائل والأتربة.',
                        'desc_en' => 'Odorless heavy-duty rubber mats contoured to trap dirt, mud, and spills.',
                        'image' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=800&auto=format&fit=crop&q=80',
                        'price' => 750,
                        'compare_price' => 920,
                        'stock' => 30,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-AUT-04',
                        'category' => 'car-lighting',
                        'name_ar' => 'طقم لمبات LED أمامية للسيارة إضاءة بيضاء 6000K',
                        'name_en' => 'H7 Ultra-Bright 6000K LED Headlight Bulbs Pair',
                        'desc_ar' => 'رؤية ليلية واضحة مع تبريد مدمج وعمر افتراضي طويل ومقاومة للماء.',
                        'desc_en' => 'IP68 waterproof H7 LED headlight pair delivering crisp 6000K daylight output.',
                        'image' => 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?w=800&auto=format&fit=crop&q=80',
                        'price' => 890,
                        'compare_price' => 1100,
                        'stock' => 26,
                        'warranty_months' => 12,
                    ],
                ],
            ],
            [
                'root_category' => 'books-literature',
                'slug' => 'azbakeya-heritage-books',
                'store_type' => 'books-stationery',
                'market' => 'azbakeya-book-market',
                'district' => 'سور الأزبكية - العتبة',
                'email' => 'merchant.books@shoppingstreets.eg',
                'owner_first' => 'Yehia',
                'owner_last' => 'El-Rashidi',
                'phone' => '+201020000007',
                'merchant_name' => 'مكتبة الأزبكية التراثية (Azbakeya Heritage Books)',
                'legal_name' => 'دار ومكتبة الأزبكية للنشر والتوزيع',
                'name_ar' => 'مكتبة الأزبكية التراثية',
                'name_en' => 'Azbakeya Heritage Books',
                'description_ar' => 'أشهر الروايات العربية والعالمية، المراجع التعليمية، كتب تطوير الذات وقصص الأطفال.',
                'products' => [
                    [
                        'model' => 'MIN-BOK-01',
                        'category' => 'arabic-novels',
                        'brand' => 'dar-el-shorouk',
                        'name_ar' => 'ثلاثية القاهرة - نجيب محفوظ (طبعة فاخرة مجلدة)',
                        'name_en' => 'The Cairo Trilogy - Naguib Mahfouz (Hardcover)',
                        'desc_ar' => 'بين القصرين وقصر الشوق والسكرية في مجلد فاخر بطباعة عالية الجودة.',
                        'desc_en' => 'Collected hardcover edition of Naguib Mahfouz’s iconic Cairo Trilogy.',
                        'image' => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=800&auto=format&fit=crop&q=80',
                        'price' => 450,
                        'compare_price' => 540,
                        'stock' => 25,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BOK-02',
                        'category' => 'educational-textbooks',
                        'name_ar' => 'المرجع الشامل في هندسة البرمجيات وتصميم الأنظمة',
                        'name_en' => 'Clean Architecture & Software Engineering Guide',
                        'desc_ar' => 'دليل عملي للمطورين والمهندسين لفهم المبادئ المعمارية وبناء أنظمة قابلة للتوسع.',
                        'desc_en' => 'Practical software architecture handbook for building maintainable systems.',
                        'image' => 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=800&auto=format&fit=crop&q=80',
                        'price' => 490,
                        'compare_price' => 580,
                        'stock' => 18,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BOK-03',
                        'category' => 'self-development',
                        'name_ar' => 'كتاب العادات الذرية - النسخة العربية المترجمة',
                        'name_en' => 'Atomic Habits - Arabic Paperback Edition',
                        'desc_ar' => 'منهج عملي لبناء العادات الجيدة والتخلص من العادات السلبية بخطوات صغيرة يومية.',
                        'desc_en' => 'Proven framework for improving every day through small, compounding habits.',
                        'image' => 'https://images.unsplash.com/photo-1589829085413-56de8ae18c73?w=800&auto=format&fit=crop&q=80',
                        'price' => 220,
                        'compare_price' => 270,
                        'stock' => 50,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BOK-04',
                        'category' => 'childrens-books',
                        'name_ar' => 'موسوعة المعرفة المصورة للأطفال 4 مجلدات',
                        'name_en' => 'Illustrated Knowledge Encyclopedia for Kids (4 Vols)',
                        'desc_ar' => 'رسوم ملونة ومعلومات مبسطة عن الفضاء والعلوم والطبيعة والتاريخ.',
                        'desc_en' => 'Full-color 4-volume illustrated encyclopedia covering science, space, nature, and history.',
                        'image' => 'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=800&auto=format&fit=crop&q=80',
                        'price' => 380,
                        'compare_price' => 460,
                        'stock' => 20,
                        'warranty_months' => 0,
                    ],
                ],
            ],
            [
                'root_category' => 'stationery-office',
                'slug' => 'fagala-stationery-hub',
                'store_type' => 'books-stationery',
                'market' => 'fagala',
                'district' => 'شارع الفجالة - رمسيس',
                'email' => 'merchant.stationery@shoppingstreets.eg',
                'owner_first' => 'Mina',
                'owner_last' => 'Gerges',
                'phone' => '+201020000008',
                'merchant_name' => 'مؤسسة الفجالة للأدوات المكتبية (Fagala Stationery)',
                'legal_name' => 'مؤسسة الفجالة للتجارة والأدوات المدرسية',
                'name_ar' => 'مؤسسة الفجالة للأدوات المكتبية',
                'name_en' => 'Fagala Stationery Hub',
                'description_ar' => 'الأدوات المكتبية والمدرسية والورق والأقلام والشنط المدرسية بأسعار الجملة من الفجالة.',
                'products' => [
                    [
                        'model' => 'MIN-STN-01',
                        'category' => 'notebooks-paper',
                        'name_ar' => 'طقم 5 كشاكيل سلك A4 غلاف صلب 120 ورقة',
                        'name_en' => '5-Pack Hardcover A4 Spiral Notebooks 120 Sheets',
                        'desc_ar' => 'ورق أبيض ناعم لا يسمح بتسرب الحبر ومثالي للطلاب والاجتماعات اليومية.',
                        'desc_en' => 'Bleed-resistant bright white paper bound in durable hardcover spiral notebooks.',
                        'image' => 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=800&auto=format&fit=crop&q=80',
                        'price' => 310,
                        'compare_price' => 375,
                        'stock' => 60,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-STN-02',
                        'category' => 'pens-writing',
                        'brand' => 'faber-castell',
                        'name_ar' => 'علبة 12 قلم جاف جل أزرق سن 0.7 مم',
                        'name_en' => 'Box of 12 Smooth Gel Ink Pens 0.7mm Blue',
                        'desc_ar' => 'كتابة سلسة وجفاف سريع مع قبضة مريحة للاستخدام الطويل.',
                        'desc_en' => 'Quick-drying smooth gel ink with ergonomic grip for extended writing.',
                        'image' => 'https://images.unsplash.com/photo-1583485088034-697b5bc54ccd?w=800&auto=format&fit=crop&q=80',
                        'price' => 145,
                        'compare_price' => 180,
                        'stock' => 80,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-STN-03',
                        'category' => 'office-desk-supplies',
                        'name_ar' => 'منظم مكتب شبكي معدني 5 أقسام للأدوات المكتبية',
                        'name_en' => '5-Compartment Metal Mesh Desk Organizer',
                        'desc_ar' => 'هيكل معدني متين مطلي ضد الصدأ للحفاظ على ترتيب المكتب والأدوات.',
                        'desc_en' => 'Sturdy powder-coated steel mesh organizer for pens, notes, and office essentials.',
                        'image' => 'https://images.unsplash.com/photo-1497032628192-86f99bcd76bc?w=800&auto=format&fit=crop&q=80',
                        'price' => 275,
                        'compare_price' => 340,
                        'stock' => 35,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-STN-04',
                        'category' => 'school-bags',
                        'name_ar' => 'شنطة مدرسة طبية مبطنة للظهر مع جيب لابتوب',
                        'name_en' => 'Ergonomic Padded School Backpack with Laptop Sleeve',
                        'desc_ar' => 'حمالات مريحة لتوزيع الوزن وجيوب متعددة للكتب وزجاجة المياه.',
                        'desc_en' => 'Lightweight ergonomic backpack designed for students with padded laptop protection.',
                        'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80',
                        'price' => 690,
                        'compare_price' => 850,
                        'stock' => 24,
                        'warranty_months' => 6,
                    ],
                ],
            ],
            [
                'root_category' => 'crafts-jewelry-gifts',
                'slug' => 'khan-el-khalili-artisans',
                'store_type' => 'crafts-gifts',
                'market' => 'khan-el-khalili',
                'district' => 'خان الخليلي - الحسين',
                'email' => 'merchant.crafts@shoppingstreets.eg',
                'owner_first' => 'Hussein',
                'owner_last' => 'El-Baz',
                'phone' => '+201020000009',
                'merchant_name' => 'تحف خان الخليلي (Khan El-Khalili Artisans)',
                'legal_name' => 'بازار تحف خان الخليلي للمشغولات اليدوية',
                'name_ar' => 'تحف خان الخليلي للمشغولات والهدايا',
                'name_en' => 'Khan El-Khalili Artisans',
                'description_ar' => 'مشغولات نحاسية وخشبية يدوية، فضيات، فوانيس شرقية وأطقم هدايا تراثية أصيلة.',
                'products' => [
                    [
                        'model' => 'MIN-CRF-01',
                        'category' => 'handmade-copper-wood',
                        'brand' => 'khan-heritage',
                        'name_ar' => 'صينية نحاس منقوشة يدوياً من خان الخليلي 40 سم',
                        'name_en' => 'Hand-Engraved Khan El-Khalili Brass Serving Tray',
                        'desc_ar' => 'قطعة فنية يدوية بزخارف إسلامية دقيقة مناسبة للضيافة والديكور.',
                        'desc_en' => 'Artisan-engraved 40cm brass tray featuring traditional geometric motifs.',
                        'image' => 'https://images.unsplash.com/photo-1513519245088-0e12902e5a38?w=800&auto=format&fit=crop&q=80',
                        'price' => 1150,
                        'compare_price' => 1400,
                        'stock' => 15,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-CRF-02',
                        'category' => 'silver-jewelry',
                        'name_ar' => 'خاتم فضة عيار 925 بحجر عقيق يماني طبيعي',
                        'name_en' => '925 Sterling Silver Ring with Natural Agate',
                        'desc_ar' => 'صياغة يدوية متقنة من الفضة الإسترليني الأصلية بحجر طبيعي مميز.',
                        'desc_en' => 'Handcrafted 925 sterling silver ring set with a natural polished agate stone.',
                        'image' => 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?w=800&auto=format&fit=crop&q=80',
                        'price' => 1450,
                        'compare_price' => 1750,
                        'stock' => 18,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-CRF-03',
                        'category' => 'gift-sets',
                        'name_ar' => 'بوكس هدية فاخر (شمعة معطرة + كوب سيراميك يدوي)',
                        'name_en' => 'Artisan Gift Box (Scented Candle & Ceramic Mug)',
                        'desc_ar' => 'مغلف بعناية وجاهز للإهداء في المناسبات الخاصة والأعياد.',
                        'desc_en' => 'Curated keepsake gift box with hand-poured scented candle and stoneware mug.',
                        'image' => 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?w=800&auto=format&fit=crop&q=80',
                        'price' => 580,
                        'compare_price' => 720,
                        'stock' => 30,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-CRF-04',
                        'category' => 'oriental-lanterns',
                        'name_ar' => 'فانوس نحاس وزجاج ملون ارتفاع 45 سم صناعة يدوية',
                        'name_en' => 'Handcrafted Stained Glass & Brass Oriental Lantern',
                        'desc_ar' => 'يضفي إضاءة شرقية دافئة وأصيلة على الشرفات والمداخل والمجالس.',
                        'desc_en' => 'Traditional 45cm Egyptian lantern crafted with antique brass and colored glass.',
                        'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=800&auto=format&fit=crop&q=80',
                        'price' => 650,
                        'compare_price' => 820,
                        'stock' => 22,
                        'warranty_months' => 6,
                    ],
                ],
            ],
            [
                'root_category' => 'footwear-leather',
                'slug' => 'el-ameed-leather-ataba',
                'store_type' => 'footwear-leather',
                'market' => 'el-ataba',
                'district' => 'ميدان العتبة - القاهرة',
                'email' => 'merchant.leather@shoppingstreets.eg',
                'owner_first' => 'Kareem',
                'owner_last' => 'Abdelhamid',
                'phone' => '+201020000010',
                'merchant_name' => 'العميد للأحذية والجلود (El-Ameed Leather)',
                'legal_name' => 'مصنع ومعارض العميد للمصنوعات الجلدية',
                'name_ar' => 'العميد للأحذية والجلود',
                'name_en' => 'El-Ameed Leather',
                'description_ar' => 'أحذية رجالية ونسائية من الجلد الطبيعي، محافظ، حقائب وأحزمة مصنوعة يدوياً.',
                'products' => [
                    [
                        'model' => 'MIN-FTW-01',
                        'category' => 'mens-shoes',
                        'brand' => 'clarks',
                        'name_ar' => 'حذاء رجالي جلد طبيعي كلاسيك بنعل طبي مريح',
                        'name_en' => 'Genuine Leather Classic Men Dress Shoes',
                        'desc_ar' => 'جلد بقري طبيعي 100% مع بطانة ناعمة ونعل مرن مقاوم للانزلاق.',
                        'desc_en' => 'Handcrafted full-grain leather Oxford shoes with cushioned comfort insole.',
                        'image' => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?w=800&auto=format&fit=crop&q=80',
                        'price' => 1850,
                        'compare_price' => 2300,
                        'stock' => 24,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-FTW-02',
                        'category' => 'womens-shoes',
                        'brand' => 'nike',
                        'name_ar' => 'حذاء جري حريمي نعل مبطن للرياضة والمشي',
                        'name_en' => 'Women Cushioned Running & Walking Sneakers',
                        'desc_ar' => 'خفيف الوزن بسطح شبكي يسمح بالتهوية ونعل يمتص الصدمات.',
                        'desc_en' => 'Breathable mesh running sneakers with responsive shock-absorbing midsole.',
                        'image' => 'https://images.unsplash.com/photo-1560769629-975ec94e6a86?w=800&auto=format&fit=crop&q=80',
                        'price' => 1950,
                        'compare_price' => 2350,
                        'stock' => 20,
                        'warranty_months' => 3,
                    ],
                    [
                        'model' => 'MIN-FTW-03',
                        'category' => 'leather-bags-wallets',
                        'name_ar' => 'محفظة رجالي جلد بقري طبيعي 8 جيوب بطاقات',
                        'name_en' => 'Full-Grain Leather Men Bifold Wallet',
                        'desc_ar' => 'تصميم أنيق ورفيع بحياكة يدوية دقيقة ومقاومة للتآكل.',
                        'desc_en' => 'Slim full-grain leather wallet with eight card slots and bill compartment.',
                        'image' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=800&auto=format&fit=crop&q=80',
                        'price' => 380,
                        'compare_price' => 480,
                        'stock' => 45,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-FTW-04',
                        'category' => 'belts-accessories',
                        'name_ar' => 'حزام رجالي جلد طبيعي وجهين أسود وبني',
                        'name_en' => 'Reversible Black & Brown Genuine Leather Belt',
                        'desc_ar' => 'إبزيم دوار عملي يمنحك لونين في حزام واحد للاستخدام الكلاسيك والكاجوال.',
                        'desc_en' => 'Two-in-one reversible genuine leather belt with brushed metal swivel buckle.',
                        'image' => 'https://images.unsplash.com/photo-1624222247344-550fb60583dc?w=800&auto=format&fit=crop&q=80',
                        'price' => 340,
                        'compare_price' => 420,
                        'stock' => 38,
                        'warranty_months' => 6,
                    ],
                ],
            ],
            [
                'root_category' => 'beauty-personal-care',
                'slug' => 'royal-beauty-mosky',
                'store_type' => 'beauty-fragrance',
                'market' => 'el-mosky-market',
                'district' => 'سوق الموسكي - القاهرة',
                'email' => 'merchant.beauty@shoppingstreets.eg',
                'owner_first' => 'Nadia',
                'owner_last' => 'Farid',
                'phone' => '+201020000011',
                'merchant_name' => 'رويال بيوتي للعطور والتجميل (Royal Beauty)',
                'legal_name' => 'شركة رويال بيوتي لمستحضرات التجميل والعطور',
                'name_ar' => 'رويال بيوتي للعطور والتجميل',
                'name_en' => 'Royal Beauty & Fragrances',
                'description_ar' => 'منتجات العناية بالبشرة والشعر والعطور الأصلية ومستحضرات التجميل من أشهر الماركات.',
                'products' => [
                    [
                        'model' => 'MIN-BTY-01',
                        'category' => 'skincare',
                        'brand' => 'nivea',
                        'name_ar' => 'غسول مرطب للبشرة العادية والجافة 236 مل',
                        'name_en' => 'Hydrating Facial Cleanser 236ml',
                        'desc_ar' => 'ينظف البشرة بلطف ويحافظ على حاجز الترطيب الطبيعي دون جفاف.',
                        'desc_en' => 'Gentle daily cleanser formulated to hydrate and support the skin barrier.',
                        'image' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80',
                        'price' => 495,
                        'compare_price' => 590,
                        'stock' => 35,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BTY-02',
                        'category' => 'perfumes-oud',
                        'name_ar' => 'عطر أو دو بارفان شرقي بالعود والعنبر 100 مل',
                        'name_en' => 'Oriental Oud & Amber Eau de Parfum 100ml',
                        'desc_ar' => 'ثبات طويل وفوحان راقي بمزيج فاخر من العود والعنبر والفانيليا.',
                        'desc_en' => 'Long-lasting luxury fragrance blending rich oud, warm amber, and subtle spice.',
                        'image' => 'https://images.unsplash.com/photo-1541643600914-78b084683601?w=800&auto=format&fit=crop&q=80',
                        'price' => 1250,
                        'compare_price' => 1550,
                        'stock' => 24,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BTY-03',
                        'category' => 'hair-care',
                        'brand' => 'loreal',
                        'name_ar' => 'سيروم الأرجان لإصلاح وتنعيم الشعر 100 مل',
                        'name_en' => 'Argan Oil Repair & Shine Hair Serum 100ml',
                        'desc_ar' => 'يقلل الهيشان ويمنح الشعر لمعاناً صحياً وحماية من حرارة التصفيف.',
                        'desc_en' => 'Frizz-control hair serum enriched with Moroccan argan oil for silky shine.',
                        'image' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=800&auto=format&fit=crop&q=80',
                        'price' => 360,
                        'compare_price' => 450,
                        'stock' => 40,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BTY-04',
                        'category' => 'makeup-cosmetics',
                        'name_ar' => 'باليت ظلال عيون 12 لون نود مطفي ولامع',
                        'name_en' => '12-Shade Matte & Shimmer Nude Eyeshadow Palette',
                        'desc_ar' => 'ألوان غنية سهلة الدمج وثابتة طوال اليوم لإطلالة نهارية ومسائية.',
                        'desc_en' => 'Highly pigmented blendable nude shades in matte and shimmer finishes.',
                        'image' => 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=800&auto=format&fit=crop&q=80',
                        'price' => 490,
                        'compare_price' => 600,
                        'stock' => 28,
                        'warranty_months' => 0,
                    ],
                ],
            ],
            [
                'root_category' => 'tools-hardware',
                'slug' => 'el-warsha-tools-ataba',
                'store_type' => 'tools-hardware',
                'market' => 'el-ataba',
                'district' => 'شارع الجمهورية - العتبة',
                'email' => 'merchant.tools@shoppingstreets.eg',
                'owner_first' => 'Sameh',
                'owner_last' => 'Nabil',
                'phone' => '+201020000012',
                'merchant_name' => 'الورشة للعدد والأدوات (El-Warsha Tools)',
                'legal_name' => 'شركة الورشة للمعدات والعدد الهندسية',
                'name_ar' => 'الورشة للعدد والأدوات',
                'name_en' => 'El-Warsha Tools & Hardware',
                'description_ar' => 'عدد كهربائية ويدوية ومستلزمات كهرباء وسباكة للورش والاستخدام المنزلي.',
                'products' => [
                    [
                        'model' => 'MIN-TLS-01',
                        'category' => 'power-tools',
                        'brand' => 'bosch',
                        'name_ar' => 'شنيور لاسلكي 18 فولت مع بطاريتين وشنطة عدد',
                        'name_en' => 'Bosch 18V Cordless Hammer Drill Kit',
                        'desc_ar' => 'عزم دوران قوي ومناسب للخرسانة والخشب والمعادن مع بطاريتين ليثيوم.',
                        'desc_en' => 'Heavy-duty 18V cordless hammer drill with two lithium batteries and carry case.',
                        'image' => 'https://images.unsplash.com/photo-1504148455328-c376907d081c?w=800&auto=format&fit=crop&q=80',
                        'price' => 3850,
                        'compare_price' => 4400,
                        'stock' => 14,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-TLS-02',
                        'category' => 'hand-tools',
                        'brand' => 'total-tools',
                        'name_ar' => 'شنطة عدد يدوية 46 قطعة مفكات وبنس ومفاتيح',
                        'name_en' => '46-Piece Mechanic Socket & Screwdriver Set',
                        'desc_ar' => 'مصنوعة من الكروم فاناديوم المقاوم للصدأ في حقيبة تخزين منظمة.',
                        'desc_en' => 'Chrome-vanadium steel socket and bit set housed in a rugged blow-molded case.',
                        'image' => 'https://images.unsplash.com/photo-1581147036324-c17ac41dfa6c?w=800&auto=format&fit=crop&q=80',
                        'price' => 950,
                        'compare_price' => 1150,
                        'stock' => 25,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-TLS-03',
                        'category' => 'electrical-supplies',
                        'name_ar' => 'جهاز أفوميتر ديجيتال لقياس الجهد والتيار',
                        'name_en' => 'Digital Multimeter Auto-Ranging AC/DC Tester',
                        'desc_ar' => 'شاشة LCD بإضاءة خلفية ودقة عالية لأعمال الصيانة والفحص الكهربائي.',
                        'desc_en' => 'Compact auto-ranging multimeter with backlit LCD for electrical diagnostics.',
                        'image' => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=800&auto=format&fit=crop&q=80',
                        'price' => 540,
                        'compare_price' => 680,
                        'stock' => 30,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-TLS-04',
                        'category' => 'plumbing-hardware',
                        'name_ar' => 'مفتاح إنجليزي ومفك مواسير فولاذي عالي التحمل',
                        'name_en' => 'Heavy-Duty Adjustable Steel Pipe Wrench',
                        'desc_ar' => 'فكوك مسننة قوية لإحكام الفك والتركيب في أعمال السباكة والصيانة.',
                        'desc_en' => 'Forged steel adjustable wrench engineered for tough plumbing repairs.',
                        'image' => 'https://images.unsplash.com/photo-1530124566582-a618bc2615dc?w=800&auto=format&fit=crop&q=80',
                        'price' => 420,
                        'compare_price' => 520,
                        'stock' => 32,
                        'warranty_months' => 12,
                    ],
                ],
            ],
            [
                'root_category' => 'sports-outdoors',
                'slug' => 'champions-sports-ataba',
                'store_type' => 'sports-outdoors',
                'market' => 'el-ataba',
                'district' => 'وسط البلد - العتبة',
                'email' => 'merchant.sports@shoppingstreets.eg',
                'owner_first' => 'Sherif',
                'owner_last' => 'Ramzy',
                'phone' => '+201020000013',
                'merchant_name' => 'أبطال الرياضة (Champions Sports & Outdoors)',
                'legal_name' => 'شركة أبطال الرياضة للمعدات والملابس الرياضية',
                'name_ar' => 'أبطال الرياضة',
                'name_en' => 'Champions Sports & Outdoors',
                'description_ar' => 'أدوات اللياقة البدنية، كرات القدم، معدات التخييم والملابس الرياضية الأصلية.',
                'products' => [
                    [
                        'model' => 'MIN-SPT-01',
                        'category' => 'fitness-weights',
                        'name_ar' => 'طقم دمبلز قابل للتعديل 20 كجم للتمارين المنزلية',
                        'name_en' => 'Adjustable Dumbbell Weight Set 20kg',
                        'desc_ar' => 'قبضة مانعة للانزلاق وأقراص متينة لتدرج الأوزان بسهولة في المنزل.',
                        'desc_en' => 'Versatile 20kg home gym dumbbell set with anti-slip textured grip handles.',
                        'image' => 'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?w=800&auto=format&fit=crop&q=80',
                        'price' => 1650,
                        'compare_price' => 1950,
                        'stock' => 18,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-SPT-02',
                        'category' => 'football-team-sports',
                        'brand' => 'adidas',
                        'name_ar' => 'كرة قدم احترافية مقاس 5 مقاومة للماء',
                        'name_en' => 'Adidas Match Quality Size 5 Football',
                        'desc_ar' => 'توازن مثالي وتصميم حراري يمنع امتصاص المياه للملاعب العشبية والصناعية.',
                        'desc_en' => 'Thermally bonded seamless match football built for true flight and control.',
                        'image' => 'https://images.unsplash.com/photo-1614632537423-1e6c2e7e0aab?w=800&auto=format&fit=crop&q=80',
                        'price' => 780,
                        'compare_price' => 950,
                        'stock' => 36,
                        'warranty_months' => 3,
                    ],
                    [
                        'model' => 'MIN-SPT-03',
                        'category' => 'camping-outdoors',
                        'name_ar' => 'خيمة تخييم سهلة الفك لعدد 4 أشخاص مقاومة للمطر',
                        'name_en' => '4-Person Waterproof Pop-Up Camping Tent',
                        'desc_ar' => 'تهوية جيدة، حقيبة حمل خفيفة وتركيب خلال دقائق للرحلات والسفاري.',
                        'desc_en' => 'Quick-pitch weatherproof camping tent with mesh ventilation windows.',
                        'image' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=800&auto=format&fit=crop&q=80',
                        'price' => 2450,
                        'compare_price' => 2900,
                        'stock' => 10,
                        'warranty_months' => 6,
                    ],
                    [
                        'model' => 'MIN-SPT-04',
                        'category' => 'sportswear',
                        'brand' => 'nike',
                        'name_ar' => 'تيشيرت رياضي سريع الجفاف للتمارين والجري',
                        'name_en' => 'Nike Dri-FIT Training T-Shirt',
                        'desc_ar' => 'خامة خفيفة طاردة للعرق تمنحك حرية حركة كاملة أثناء التمرين.',
                        'desc_en' => 'Moisture-wicking athletic tee engineered to keep you cool and dry.',
                        'image' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=800&auto=format&fit=crop&q=80',
                        'price' => 690,
                        'compare_price' => 850,
                        'stock' => 42,
                        'warranty_months' => 1,
                    ],
                ],
            ],
            [
                'root_category' => 'baby-toys',
                'slug' => 'toybox-baby-mosky',
                'store_type' => 'baby-toys',
                'market' => 'el-mosky-market',
                'district' => 'سوق الموسكي - العتبة',
                'email' => 'merchant.baby@shoppingstreets.eg',
                'owner_first' => 'Heba',
                'owner_last' => 'Tarek',
                'phone' => '+201020000014',
                'merchant_name' => 'عالم الطفولة والألعاب (ToyBox & Baby Care)',
                'legal_name' => 'مؤسسة عالم الطفولة لمستلزمات الأطفال والألعاب',
                'name_ar' => 'عالم الطفولة والألعاب',
                'name_en' => 'ToyBox & Baby Care',
                'description_ar' => 'عربات أطفال، مستلزمات تغذية الرضع، ألعاب تركيبية ودراجات أطفال آمنة.',
                'products' => [
                    [
                        'model' => 'MIN-BBY-01',
                        'category' => 'strollers-car-seats',
                        'brand' => 'chicco',
                        'name_ar' => 'عربة أطفال قابلة للطي بيد واحدة مع مظلة شمسية',
                        'name_en' => 'One-Hand Fold Lightweight Baby Stroller',
                        'desc_ar' => 'هيكل ألمنيوم خفيف، حزام أمان خماسي وعجلات دوارة مريحة للتنقل.',
                        'desc_en' => 'Compact aluminum stroller featuring five-point harness and UV canopy.',
                        'image' => 'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=800&auto=format&fit=crop&q=80',
                        'price' => 4200,
                        'compare_price' => 4900,
                        'stock' => 10,
                        'warranty_months' => 12,
                    ],
                    [
                        'model' => 'MIN-BBY-02',
                        'category' => 'building-blocks-puzzles',
                        'brand' => 'lego',
                        'name_ar' => 'مجموعة مكعبات تركيب تعليمية 500 قطعة ملونة',
                        'name_en' => 'LEGO Classic 500-Piece Creative Building Set',
                        'desc_ar' => 'تنمي الإبداع والمهارات الحركية للأطفال بخامات آمنة وخالية من المواد الضارة.',
                        'desc_en' => 'Encourages imaginative play and fine motor skills with safe BPA-free bricks.',
                        'image' => 'https://images.unsplash.com/photo-1587654780291-39c9404d746b?w=800&auto=format&fit=crop&q=80',
                        'price' => 1150,
                        'compare_price' => 1390,
                        'stock' => 28,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BBY-03',
                        'category' => 'baby-feeding-care',
                        'brand' => 'chicco',
                        'name_ar' => 'طقم زجاجات رضاعة ضد المغص خالية من BPA 3 قطع',
                        'name_en' => 'Anti-Colic BPA-Free Baby Bottle Set (3 pcs)',
                        'desc_ar' => 'صمام ذكي لتقليل ابتلاع الهواء وحلمة سيليكون ناعمة تحاكي الرضاعة الطبيعية.',
                        'desc_en' => 'Vented anti-colic bottles with ultra-soft silicone nipples for comfortable feeding.',
                        'image' => 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=800&auto=format&fit=crop&q=80',
                        'price' => 640,
                        'compare_price' => 780,
                        'stock' => 32,
                        'warranty_months' => 0,
                    ],
                    [
                        'model' => 'MIN-BBY-04',
                        'category' => 'kids-bicycles',
                        'name_ar' => 'دراجة أطفال مقاس 16 بوصة مع عجلات اتزان مساعدة',
                        'name_en' => '16-Inch Kids Bicycle with Training Wheels',
                        'desc_ar' => 'هيكل فولاذي آمن، فرامل مزدوجة ومقعد قابل للتعديل لينمو مع طفلك.',
                        'desc_en' => 'Sturdy steel-frame kids bike with removable training wheels and adjustable seat.',
                        'image' => 'https://images.unsplash.com/photo-1532298229144-0ec0c57515c7?w=800&auto=format&fit=crop&q=80',
                        'price' => 2850,
                        'compare_price' => 3300,
                        'stock' => 12,
                        'warranty_months' => 12,
                    ],
                ],
            ],
        ];
    }

    /**
     * Seeds the 12 named retail stores mapped to the existing taxonomy.
     *
     * @param  mixed  $cairo
     * @param  mixed  $cairoCity
     * @param  mixed  $markets
     * @param  mixed  $fallbackMarket
     * @param  mixed  $storeTypes
     * @param  mixed  $categories
     */
    private function seedNamedStores($cairo, $cairoCity, $markets, $fallbackMarket, $storeTypes, $categories): void
    {
        $stores = [
            [
                'name_en' => 'Tech Hub',
                'name_ar' => 'تك هب',
                'slug' => 'tech-hub-retail',
                'email' => 'techhub@shoppingstreets.eg',
                'owner_first' => 'Tarek',
                'owner_last' => 'Nasser',
                'phone' => '+201030000001',
                'category' => 'electronics',
                'store_type' => 'mobiles-computers',
                'market' => 'abdel-aziz-street',
                'district' => 'شارع عبد العزيز - وسط البلد',
                'description' => 'Electronics retailer — أجهزة إلكترونية وشاشات ومنتجات ذكية أصلية.',
                'cover' => 'images/stores/store-tech.jpg',
                'plus_code' => '8G2H26XW+22',
            ],
            [
                'name_en' => 'Mobile Zone',
                'name_ar' => 'موبايل زون',
                'slug' => 'mobile-zone-retail',
                'email' => 'mobilezone@shoppingstreets.eg',
                'owner_first' => 'Youssef',
                'owner_last' => 'Adel',
                'phone' => '+201030000002',
                'category' => 'mobile-phones',
                'store_type' => 'mobiles-computers',
                'market' => 'abdel-aziz-street',
                'district' => 'شارع عبد العزيز - القاهرة',
                'description' => 'Mobile phone retailer — هواتف ذكية وإكسسوارات وشواحن أصلية.',
                'cover' => 'images/stores/store-mobile.jpg',
                'plus_code' => '8G2H26XW+23',
            ],
            [
                'name_en' => 'PC Masters',
                'name_ar' => 'بي سي ماسترز',
                'slug' => 'pc-masters-retail',
                'email' => 'pcmasters@shoppingstreets.eg',
                'owner_first' => 'Rami',
                'owner_last' => 'Fawzy',
                'phone' => '+201030000003',
                'category' => 'laptops-computers',
                'store_type' => 'mobiles-computers',
                'market' => 'el-bustan-mall',
                'district' => 'مول البستان - وسط البلد',
                'description' => 'Computer hardware retailer — لابتوب وأجهزة كمبيوتر وملحقات احترافية.',
                'cover' => 'images/stores/store-tech.jpg',
                'plus_code' => '8G2H26WQ+24',
            ],
            [
                'name_en' => 'El Bait Appliances',
                'name_ar' => 'البيت للأجهزة المنزلية',
                'slug' => 'el-bait-appliances',
                'email' => 'elbait@shoppingstreets.eg',
                'owner_first' => 'Hassan',
                'owner_last' => 'Salem',
                'phone' => '+201030000004',
                'category' => 'home-appliances',
                'store_type' => 'appliances-electronics',
                'market' => 'abdel-aziz-street',
                'district' => 'شارع عبد العزيز - عابدين',
                'description' => 'Home appliance retailer — ثلاجات، غسالات، تكييفات وأجهزة كهربائية للمنزل.',
                'cover' => 'images/stores/store-appliances.jpg',
                'plus_code' => '8G2H26XW+25',
            ],
            [
                'name_en' => 'HomeStyle Egypt',
                'name_ar' => 'هوم ستايل مصر',
                'slug' => 'homestyle-egypt',
                'email' => 'homestyle@shoppingstreets.eg',
                'owner_first' => 'Mona',
                'owner_last' => 'El-Masry',
                'phone' => '+201030000005',
                'category' => 'furniture-home-decor',
                'store_type' => 'home-furniture',
                'market' => 'souq-el-manasra',
                'district' => 'سوق المناصرة - العتبة',
                'description' => 'Furniture & home goods — أثاث منزلي وديكورات ومستلزمات المطبخ والمعيشة.',
                'cover' => 'images/stores/store-flagship.jpg',
                'plus_code' => '8G2H3722+26',
            ],
            [
                'name_en' => 'Urban Closet',
                'name_ar' => 'أوربان كلوزيت',
                'slug' => 'urban-closet',
                'email' => 'urbancloset@shoppingstreets.eg',
                'owner_first' => 'Laila',
                'owner_last' => 'Hossam',
                'phone' => '+201030000006',
                'category' => 'fashion-clothing',
                'store_type' => 'fashion-boutique',
                'market' => 'wekalet-el-balah',
                'district' => 'وكالة البلح - القاهرة',
                'description' => 'Clothing & fashion — ملابس رجالية ونسائية وأطفال بأحدث التصميمات.',
                'cover' => 'images/stores/store-flagship.jpg',
                'plus_code' => '8G2H365J+27',
            ],
            [
                'name_en' => 'Beauty Corner',
                'name_ar' => 'بيوتي كورنر',
                'slug' => 'beauty-corner',
                'email' => 'beautycorner@shoppingstreets.eg',
                'owner_first' => 'Salma',
                'owner_last' => 'Mahmoud',
                'phone' => '+201030000007',
                'category' => 'beauty-personal-care',
                'store_type' => 'beauty-fragrance',
                'market' => 'el-mosky-market',
                'district' => 'سوق الموسكي - وسط البلد',
                'description' => 'Beauty & personal care — عطور ومنتجات عناية بالبشرة والشعر ومكياج.',
                'cover' => 'images/stores/store-flagship.jpg',
                'plus_code' => '8G2H3724+28',
            ],
            [
                'name_en' => 'Little Steps',
                'name_ar' => 'ليتل ستيبس',
                'slug' => 'little-steps',
                'email' => 'littlesteps@shoppingstreets.eg',
                'owner_first' => 'Noha',
                'owner_last' => 'Khaled',
                'phone' => '+201030000008',
                'category' => 'baby-toys',
                'store_type' => 'baby-toys',
                'market' => 'el-mosky-market',
                'district' => 'سوق الموسكي - العتبة',
                'description' => 'Baby products retailer — مستلزمات الرضع وعربات الأطفال والأمان اليومي.',
                'cover' => 'images/stores/store-mobile.jpg',
                'plus_code' => '8G2H3724+29',
            ],
            [
                'name_en' => 'Toy Kingdom',
                'name_ar' => 'توي كينجدم',
                'slug' => 'toy-kingdom',
                'email' => 'toykingdom@shoppingstreets.eg',
                'owner_first' => 'Omar',
                'owner_last' => 'Zaki',
                'phone' => '+201030000009',
                'category' => 'baby-toys',
                'store_type' => 'baby-toys',
                'market' => 'el-ataba',
                'district' => 'ميدان العتبة - القاهرة',
                'description' => 'Toys & games retailer — ألعاب تعليمية وتركيبية ودراجات أطفال لجميع الأعمار.',
                'cover' => 'images/stores/store-mobile.jpg',
                'plus_code' => '8G2H3722+30',
            ],
            [
                'name_en' => 'Active Sports',
                'name_ar' => 'أكتيف سبورتس',
                'slug' => 'active-sports',
                'email' => 'activesports@shoppingstreets.eg',
                'owner_first' => 'Seif',
                'owner_last' => 'El-Banna',
                'phone' => '+201030000010',
                'category' => 'sports-outdoors',
                'store_type' => 'sports-outdoors',
                'market' => 'el-ataba',
                'district' => 'وسط البلد - العتبة',
                'description' => 'Sports equipment retailer — أدوات لياقة بدنية ومعدات رياضية وملابس تمارين.',
                'cover' => 'images/stores/store-mobile.jpg',
                'plus_code' => '8G2H3722+31',
            ],
            [
                'name_en' => 'AutoZone Egypt',
                'name_ar' => 'أوتو زون مصر',
                'slug' => 'autozone-egypt',
                'email' => 'autozone@shoppingstreets.eg',
                'owner_first' => 'Khaled',
                'owner_last' => 'Mansour',
                'phone' => '+201030000011',
                'category' => 'automotive-parts',
                'store_type' => 'automotive-parts',
                'market' => 'el-tawfiqia',
                'district' => 'سوق التوفيقية - وسط البلد',
                'description' => 'Automotive accessories — إكسسوارات السيارات وزيوت المحرك والبطاريات والإضاءة.',
                'cover' => 'images/stores/store-tech.jpg',
                'plus_code' => '8G2H363Q+32',
            ],
            [
                'name_en' => 'Office Point',
                'name_ar' => 'أوفيس بوينت',
                'slug' => 'office-point',
                'email' => 'officepoint@shoppingstreets.eg',
                'owner_first' => 'Hany',
                'owner_last' => 'Gad',
                'phone' => '+201030000012',
                'category' => 'stationery-office',
                'store_type' => 'books-stationery',
                'market' => 'fagala',
                'district' => 'شارع الفجالة - رمسيس',
                'description' => 'Office & stationery retailer — أدوات مكتبية ومدرسية وورق طباعة ومستلزمات تنظيم.',
                'cover' => 'images/stores/store-flagship.jpg',
                'plus_code' => '8G2H3742+33',
            ],
        ];

        foreach ($stores as $def) {
            $category = $categories->get($def['category']);
            if (! $category) {
                continue;
            }

            $market = $markets->get($def['market']) ?? $fallbackMarket;
            $storeType = $storeTypes->get($def['store_type']);

            $user = User::query()->firstOrCreate(
                ['email' => $def['email']],
                [
                    'public_id' => (string) Str::ulid(),
                    'first_name' => $def['owner_first'],
                    'last_name' => $def['owner_last'],
                    'phone' => $def['phone'],
                    'password_hash' => Hash::make('Merchant123!'),
                    'locale' => 'ar',
                    'status' => 'active',
                ]
            );

            if (! $user->hasRole('merchant')) {
                $user->assignRole('merchant');
            }

            $merchant = Merchant::query()->firstOrCreate(
                ['display_name' => $def['name_en']],
                [
                    'public_id' => (string) Str::ulid(),
                    'legal_name' => $def['name_en'].' LLC',
                    'business_type' => BusinessType::Retail,
                    'description' => $def['description'],
                    'logo_key' => $def['cover'],
                    'verification_status' => VerificationStatus::Approved,
                    'status' => MerchantStatus::Active,
                ]
            );

            DB::table('merchant_members')->updateOrInsert(
                ['merchant_id' => $merchant->id, 'user_id' => $user->id],
                ['role' => 'owner', 'status' => 'active', 'updated_at' => now(), 'created_at' => now()]
            );

            $store = Store::query()->firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'public_id' => (string) Str::ulid(),
                    'merchant_id' => $merchant->id,
                    'market_id' => $market?->id,
                    'store_type_id' => $storeType?->id,
                    'governorate_id' => $cairo?->id,
                    'city_id' => $cairoCity?->id,
                    'district' => $def['district'],
                    'name_ar' => $def['name_ar'],
                    'name_en' => $def['name_en'],
                    'description' => $def['description'],
                    'contact_phone' => $def['phone'],
                    'logo_key' => $def['cover'],
                    'storefront_photo_key' => $def['cover'],
                    'status' => StoreStatus::Active,
                    'verification_status' => StoreVerificationStatus::Verified,
                    'visibility' => StoreVisibility::Public,
                    'category_scope' => 'preset',
                ]
            );

            $store->categories()->sync([
                $category->id => ['is_primary' => true],
            ]);

            DB::table('store_locations')->updateOrInsert(
                ['store_id' => $store->id],
                [
                    'address_text' => $def['district'].' - '.$def['name_ar'],
                    'plus_code' => $def['plus_code'],
                    'latitude' => $market?->latitude ?? 30.0489,
                    'longitude' => $market?->longitude ?? 31.2465,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            for ($day = 0; $day <= 6; $day++) {
                DB::table('store_hours')->updateOrInsert(
                    ['store_id' => $store->id, 'weekday' => $day],
                    [
                        'opens_at' => '10:00:00',
                        'closes_at' => '22:30:00',
                        'is_closed' => ($day === 5),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }
}
