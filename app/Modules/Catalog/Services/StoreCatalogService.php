<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Category;
use Illuminate\Support\Facades\Log;

class StoreCatalogService
{
    /**
     * Get all primary department categories with their subcategories and stats.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAllCategories(): array
    {
        return [
            'electronics' => [
                'slug' => 'electronics',
                'name' => 'Electronics',
                'name_ar' => 'إلكترونيات',
                'icon' => 'devices',
                'image' => 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=800&auto=format&fit=crop&q=80',
                'item_count' => 1420,
                'featured_deal' => 'Save up to 35% on Apple, Dell & Sony',
                'featured_deal_ar' => 'وفّر حتى 35% على منتجات أبل، ديل وسوني',
                'subcategories' => [
                    'laptops-computers' => [
                        'slug' => 'laptops-computers',
                        'name' => 'Laptops & Computers',
                        'name_ar' => 'حواسيب وأجهزة كمبيوتر',
                        'item_count' => 380,
                        'image' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=600&auto=format&fit=crop&q=80',
                    ],
                    'audio-headphones' => [
                        'slug' => 'audio-headphones',
                        'name' => 'Audio & Headphones',
                        'name_ar' => 'صوتيات وسماعات',
                        'item_count' => 245,
                        'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80',
                    ],
                    'gaming-consoles' => [
                        'slug' => 'gaming-consoles',
                        'name' => 'Gaming & Consoles',
                        'name_ar' => 'ألعاب وأجهزة تحكم',
                        'item_count' => 190,
                        'image' => 'https://images.unsplash.com/photo-1606813907291-d86efa9b94db?w=600&auto=format&fit=crop&q=80',
                    ],
                    'cameras-photography' => [
                        'slug' => 'cameras-photography',
                        'name' => 'Cameras & Optics',
                        'name_ar' => 'كاميرات وتصوير',
                        'item_count' => 135,
                        'image' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=600&auto=format&fit=crop&q=80',
                    ],
                    'pc-accessories' => [
                        'slug' => 'pc-accessories',
                        'name' => 'PC Accessories',
                        'name_ar' => 'ملحقات الكمبيوتر',
                        'item_count' => 470,
                        'image' => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'mobiles-tablets' => [
                'slug' => 'mobiles-tablets',
                'name' => 'Mobiles & Tablets',
                'name_ar' => 'موبايلات وتابلت',
                'icon' => 'smartphone',
                'image' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=800&auto=format&fit=crop&q=80',
                'item_count' => 1890,
                'featured_deal' => '0% Bank Installments up to 24 Months',
                'featured_deal_ar' => 'تقسيط بنكي 0% فوائد حتى 24 شهر',
                'subcategories' => [
                    'smartphones' => [
                        'slug' => 'smartphones',
                        'name' => 'Smartphones',
                        'name_ar' => 'هواتف ذكية',
                        'item_count' => 840,
                        'image' => 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=600&auto=format&fit=crop&q=80',
                    ],
                    'tablets-accessories' => [
                        'slug' => 'tablets-accessories',
                        'name' => 'Tablets & iPads',
                        'name_ar' => 'تابلت وآيباد',
                        'item_count' => 310,
                        'image' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=600&auto=format&fit=crop&q=80',
                    ],
                    'smartwatches' => [
                        'slug' => 'smartwatches',
                        'name' => 'Smartwatches & Bands',
                        'name_ar' => 'ساعات ذكية',
                        'item_count' => 290,
                        'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=80',
                    ],
                    'power-banks' => [
                        'slug' => 'power-banks',
                        'name' => 'Power Banks & Chargers',
                        'name_ar' => 'شواحن وبطاريات متنقلة',
                        'item_count' => 450,
                        'image' => 'https://images.unsplash.com/photo-1609592424364-44a60c07c1b5?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'womens-fashion' => [
                'slug' => 'womens-fashion',
                'name' => "Women's Fashion",
                'name_ar' => 'أزياء نسائية',
                'icon' => 'checkroom',
                'image' => 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80',
                'item_count' => 3240,
                'featured_deal' => 'Spring 2025 Egyptian Cotton Collection',
                'featured_deal_ar' => 'مجموعة ربيع 2025 من القطن المصري',
                'subcategories' => [
                    'apparel' => [
                        'slug' => 'apparel',
                        'name' => 'Dresses & Apparel',
                        'name_ar' => 'فساتين وملابس',
                        'item_count' => 1420,
                        'image' => 'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=600&auto=format&fit=crop&q=80',
                    ],
                    'shoes-bags' => [
                        'slug' => 'shoes-bags',
                        'name' => 'Shoes & Bags',
                        'name_ar' => 'أحذية وحقائب',
                        'item_count' => 880,
                        'image' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=600&auto=format&fit=crop&q=80',
                    ],
                    'modest-wear' => [
                        'slug' => 'modest-wear',
                        'name' => 'Abayas & Modest Wear',
                        'name_ar' => 'عبايات وملابس محتشمة',
                        'item_count' => 540,
                        'image' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&auto=format&fit=crop&q=80',
                    ],
                    'jewelry-watches' => [
                        'slug' => 'jewelry-watches',
                        'name' => 'Jewelry & Accessories',
                        'name_ar' => 'إكسسوارات ومجوهرات',
                        'item_count' => 400,
                        'image' => 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'mens-fashion' => [
                'slug' => 'mens-fashion',
                'name' => "Men's Fashion",
                'name_ar' => 'أزياء رجالية',
                'icon' => 'man',
                'image' => 'https://images.unsplash.com/photo-1490578474895-699cd4e2cf59?w=800&auto=format&fit=crop&q=80',
                'item_count' => 2450,
                'featured_deal' => 'Town Team & Defacto Up to 50% OFF',
                'featured_deal_ar' => 'خصومات تاون تيم وديفاكتو حتى 50%',
                'subcategories' => [
                    'clothing' => [
                        'slug' => 'clothing',
                        'name' => 'Shirts & Polos',
                        'name_ar' => 'قمصان وتيشرتات',
                        'item_count' => 1120,
                        'image' => 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=600&auto=format&fit=crop&q=80',
                    ],
                    'footwear' => [
                        'slug' => 'footwear',
                        'name' => 'Sneakers & Shoes',
                        'name_ar' => 'أحذية رياضية ورسمية',
                        'item_count' => 740,
                        'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=80',
                    ],
                    'suits-formal' => [
                        'slug' => 'suits-formal',
                        'name' => 'Suits & Formal Wear',
                        'name_ar' => 'بدل وملابس رسمية',
                        'item_count' => 590,
                        'image' => 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'appliances' => [
                'slug' => 'appliances',
                'name' => 'Appliances',
                'name_ar' => 'أجهزة منزلية',
                'icon' => 'kitchen',
                'image' => 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?w=800&auto=format&fit=crop&q=80',
                'item_count' => 1100,
                'featured_deal' => 'Free Doorstep Delivery & Professional Installation',
                'featured_deal_ar' => 'توصيل مجاني للباب مع تركيب احترافي معتمد',
                'subcategories' => [
                    'air-fryers' => [
                        'slug' => 'air-fryers',
                        'name' => 'Air Fryers & Grills',
                        'name_ar' => 'قلايات هوائية وشوايات',
                        'item_count' => 180,
                        'image' => 'https://images.unsplash.com/photo-1585515320310-259814833e62?w=600&auto=format&fit=crop&q=80',
                    ],
                    'coffee-makers' => [
                        'slug' => 'coffee-makers',
                        'name' => 'Espresso & Coffee Makers',
                        'name_ar' => 'ماكينات تحضير القهوة',
                        'item_count' => 165,
                        'image' => 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?w=600&auto=format&fit=crop&q=80',
                    ],
                    'major-appliances' => [
                        'slug' => 'major-appliances',
                        'name' => 'Refrigerators & Washers',
                        'name_ar' => 'ثلاجات وغسالات ملابس',
                        'item_count' => 450,
                        'image' => 'https://images.unsplash.com/photo-1584269600464-37b1b58a9fe7?w=600&auto=format&fit=crop&q=80',
                    ],
                    'air-conditioners' => [
                        'slug' => 'air-conditioners',
                        'name' => 'Air Conditioners & Fans',
                        'name_ar' => 'تكييفات ومراوح',
                        'item_count' => 305,
                        'image' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'home-appliances' => [
                'slug' => 'home-appliances',
                'name' => 'Home Appliances',
                'name_ar' => 'الأجهزة المنزلية',
                'icon' => 'tv',
                'image' => 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=800&auto=format&fit=crop&q=80',
                'item_count' => 3120,
                'featured_deal' => 'Official Brand Warranties up to 10 Years',
                'featured_deal_ar' => 'ضمان وكلاء رسمي يصل إلى 10 سنوات على الموتور والشاشات',
                'subcategories' => [
                    'televisions' => [
                        'slug' => 'televisions',
                        'name' => 'Smart TVs & Theaters',
                        'name_ar' => 'شاشات وتلفزيونات ذكية',
                        'item_count' => 840,
                        'image' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=600&auto=format&fit=crop&q=80',
                    ],
                    'washing-machines' => [
                        'slug' => 'washing-machines',
                        'name' => 'Washing Machines',
                        'name_ar' => 'غسالات ملابس متطورة',
                        'item_count' => 620,
                        'image' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=600&auto=format&fit=crop&q=80',
                    ],
                    'refrigerators' => [
                        'slug' => 'refrigerators',
                        'name' => 'Refrigerators & Freezers',
                        'name_ar' => 'ثلاجات وديب فريزر',
                        'item_count' => 710,
                        'image' => 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=600&auto=format&fit=crop&q=80',
                    ],
                    'air-conditioners' => [
                        'slug' => 'air-conditioners',
                        'name' => 'Air Conditioners',
                        'name_ar' => 'تكييفات وأجهزة تبريد',
                        'item_count' => 450,
                        'image' => 'https://images.unsplash.com/photo-1614633833026-06204c3e8ec0?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'beauty-fragrance' => [
                'slug' => 'beauty-fragrance',
                'name' => 'Beauty & Fragrance',
                'name_ar' => 'الجمال والعطور',
                'icon' => 'spa',
                'image' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=800&auto=format&fit=crop&q=80',
                'item_count' => 1780,
                'featured_deal' => '100% Authentic Designer Fragrance Bar',
                'featured_deal_ar' => 'عطور أصلية 100% من دور الأزياء العالمية',
                'subcategories' => [
                    'skincare' => [
                        'slug' => 'skincare',
                        'name' => 'Skincare & Sunscreen',
                        'name_ar' => 'عناية بالبشرة وحماية من الشمس',
                        'item_count' => 740,
                        'image' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=600&auto=format&fit=crop&q=80',
                    ],
                    'fragrance' => [
                        'slug' => 'fragrance',
                        'name' => 'Designer Perfumes',
                        'name_ar' => 'عطور عالمية فاخرة',
                        'item_count' => 610,
                        'image' => 'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?w=600&auto=format&fit=crop&q=80',
                    ],
                    'makeup' => [
                        'slug' => 'makeup',
                        'name' => 'Makeup & Cosmetics',
                        'name_ar' => 'مكياج ومستحضرات تجميل',
                        'item_count' => 430,
                        'image' => 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
            'sports' => [
                'slug' => 'sports',
                'name' => 'Sports & Fitness',
                'name_ar' => 'رياضة ولياقة',
                'icon' => 'fitness_center',
                'image' => 'https://images.unsplash.com/photo-1517838277536-f5f99be501cd?w=800&auto=format&fit=crop&q=80',
                'item_count' => 1250,
                'featured_deal' => 'Padel Rackets & Running Gear Up to 40% OFF',
                'featured_deal_ar' => 'مضارب بادل ومعدات جري بخصومات تصل إلى 40%',
                'subcategories' => [
                    'padel-football' => [
                        'slug' => 'padel-football',
                        'name' => 'Padel & Football Gear',
                        'name_ar' => 'معدات بادل وكرة قدم',
                        'item_count' => 420,
                        'image' => 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=600&auto=format&fit=crop&q=80',
                    ],
                    'gym-equipment' => [
                        'slug' => 'gym-equipment',
                        'name' => 'Gym & Treadmills',
                        'name_ar' => 'أجهزة رياضية وجري',
                        'item_count' => 380,
                        'image' => 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?w=600&auto=format&fit=crop&q=80',
                    ],
                    'activewear' => [
                        'slug' => 'activewear',
                        'name' => 'Performance Sportswear',
                        'name_ar' => 'ملابس رياضية عالية الأداء',
                        'item_count' => 450,
                        'image' => 'https://images.unsplash.com/photo-1483721074574-e3a5160935d2?w=600&auto=format&fit=crop&q=80',
                    ],
                ],
            ],
        ];
    }

    /**
     * Get a specific category by slug.
     *
     * @return array<string, mixed>|null
     */
    public function getCategoryBySlug(string $slug): ?array
    {
        $categories = $this->getAllCategories();

        return $categories[$slug] ?? null;
    }

    /**
     * Get a specific subcategory.
     *
     * @return array<string, mixed>|null
     */
    public function getSubcategory(string $categorySlug, string $subcategorySlug): ?array
    {
        $category = $this->getCategoryBySlug($categorySlug);
        if (! $category) {
            return null;
        }

        return $category['subcategories'][$subcategorySlug] ?? null;
    }

    /**
     * Get raw catalog sample products.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogProducts(): array
    {
        return [
            // Laptops & Computers
            [
                'id' => 1,
                'title' => 'Apple MacBook Air 13.6-inch M3 Chip, 16GB RAM, 512GB SSD - Space Gray',
                'title_ar' => 'أبل ماك بوك إير 13.6 بوصة شريحة M3، 16 جيجابايت، 512 جيجابايت SSD - رمادي فلكي',
                'category' => 'electronics',
                'subcategory' => 'laptops-computers',
                'brand' => 'Apple',
                'price' => 58999,
                'original_price' => 64999,
                'discount_pct' => 9,
                'rating' => 4.9,
                'review_count' => 142,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 2458,
                'image' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Best Seller',
                'badge_ar' => 'الأكثر مبيعاً',
            ],
            [
                'id' => 2,
                'title' => 'Dell G15 5530 Gaming Laptop Intel Core i7-13650HX, RTX 4060 8GB, 16GB RAM, 1TB SSD',
                'title_ar' => 'لابتوب ديل للألعاب G15 5530 معالج i7، كارت شاشة RTX 4060، 16 جيجابايت، 1 تيرابايت SSD',
                'category' => 'electronics',
                'subcategory' => 'laptops-computers',
                'brand' => 'Dell',
                'price' => 46499,
                'original_price' => 52999,
                'discount_pct' => 12,
                'rating' => 4.7,
                'review_count' => 89,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 1937,
                'image' => 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Mega Deal',
                'badge_ar' => 'عرض قوي',
            ],
            [
                'id' => 3,
                'title' => 'Lenovo Legion Pro 5 16IRX8, Intel i9-13900HX, RTX 4070, 32GB RAM, 1TB SSD, 240Hz',
                'title_ar' => 'لينوفو ليجن برو 5، معالج i9، كارت شاشة RTX 4070، 32 جيجابايت، 1 تيرابايت، شاشة 240 هرتز',
                'category' => 'electronics',
                'subcategory' => 'laptops-computers',
                'brand' => 'Lenovo',
                'price' => 69999,
                'original_price' => 77999,
                'discount_pct' => 10,
                'rating' => 4.8,
                'review_count' => 64,
                'in_stock' => true,
                'express_delivery' => false,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 2916,
                'image' => 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&auto=format&fit=crop&q=80',
                'badge' => null,
            ],
            [
                'id' => 4,
                'title' => 'ASUS ROG Zephyrus G14 OLED, AMD Ryzen 9 8945HS, RTX 4060, 16GB RAM, 1TB SSD',
                'title_ar' => 'أسوس روج زيفيروس G14 شاشة أوليد، رايزن 9، كارت شاشة RTX 4060، 16 جيجابايت',
                'category' => 'electronics',
                'subcategory' => 'laptops-computers',
                'brand' => 'ASUS',
                'price' => 59500,
                'original_price' => 65000,
                'discount_pct' => 8,
                'rating' => 4.9,
                'review_count' => 45,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 2479,
                'image' => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Editor Pick',
                'badge_ar' => 'اختيار الخبراء',
            ],
            [
                'id' => 5,
                'title' => 'HP Victus 15-fa1093dx Intel Core i5-13420H, RTX 3050 6GB, 8GB RAM, 512GB SSD',
                'title_ar' => 'إتش بي فيكتوس 15، معالج i5 الجيل 13، كارت شاشة RTX 3050، 8 جيجابايت، 512 جيجابايت',
                'category' => 'electronics',
                'subcategory' => 'laptops-computers',
                'brand' => 'HP',
                'price' => 28499,
                'original_price' => 32000,
                'discount_pct' => 11,
                'rating' => 4.5,
                'review_count' => 112,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 1187,
                'image' => 'https://images.unsplash.com/photo-1525547719571-a2d4ac8945e2?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Value Deal',
                'badge_ar' => 'أفضل قيمة',
            ],
            [
                'id' => 6,
                'title' => 'Apple MacBook Pro 16-inch M3 Pro Chip, 36GB Unified RAM, 512GB SSD - Space Black (Certified Refurbished)',
                'title_ar' => 'أبل ماك بوك برو 16 بوصة شريحة M3 Pro، 36 جيجابايت رام، 512 جيجابايت SSD (مجدد معتمد)',
                'category' => 'electronics',
                'subcategory' => 'laptops-computers',
                'brand' => 'Apple',
                'price' => 84999,
                'original_price' => 99999,
                'discount_pct' => 15,
                'rating' => 4.6,
                'review_count' => 28,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'refurbished',
                'warranty' => 'seller',
                'installment_monthly' => 3541,
                'image' => 'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Refurbished',
                'badge_ar' => 'مجدد معتمد',
            ],

            // Audio & Headphones
            [
                'id' => 7,
                'title' => 'Sony WH-1000XM5 Wireless Noise-Cancelling Headphones - Silver',
                'title_ar' => 'سماعات سوني WH-1000XM5 اللاسلكية العازلة للضوضاء - فضي',
                'category' => 'electronics',
                'subcategory' => 'audio-headphones',
                'brand' => 'Sony',
                'price' => 15999,
                'original_price' => 18500,
                'discount_pct' => 14,
                'rating' => 4.9,
                'review_count' => 310,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 666,
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Top Rated',
                'badge_ar' => 'الأعلى تقييماً',
            ],
            [
                'id' => 8,
                'title' => 'Apple AirPods Pro (2nd Generation) with USB-C MagSafe Case',
                'title_ar' => 'سماعات أبل إيربودز برو الجيل الثاني بمنفذ تايب سي وحافظة ماج سيف',
                'category' => 'electronics',
                'subcategory' => 'audio-headphones',
                'brand' => 'Apple',
                'price' => 10999,
                'original_price' => 12500,
                'discount_pct' => 12,
                'rating' => 4.9,
                'review_count' => 520,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 458,
                'image' => 'https://images.unsplash.com/photo-1600294037681-c80b4cb5b434?w=800&auto=format&fit=crop&q=80',
                'badge' => 'NileExpress',
                'badge_ar' => 'توصيل سريع',
            ],

            // Smartphones
            [
                'id' => 9,
                'title' => 'Apple iPhone 16 Pro Max 256GB - Desert Titanium (Egypt Official Warranty)',
                'title_ar' => 'أبل آيفون 16 برو ماكس 256 جيجابايت - تيتانيوم صحراوي (ضمان محلي معتمد)',
                'category' => 'mobiles-tablets',
                'subcategory' => 'smartphones',
                'brand' => 'Apple',
                'price' => 67999,
                'original_price' => 74999,
                'discount_pct' => 9,
                'rating' => 4.9,
                'review_count' => 420,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 2833,
                'image' => 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Hot Flagship',
                'badge_ar' => 'الهاتف الأقوى',
            ],
            [
                'id' => 10,
                'title' => 'Samsung Galaxy S24 Ultra 5G, 12GB RAM, 512GB - Titanium Gray + Galaxy Buds FE',
                'title_ar' => 'سامسونج جلاكسي S24 ألترا الجيل الخامس، 12 جيجابايت رام، 512 جيجابايت + سماعات هدية',
                'category' => 'mobiles-tablets',
                'subcategory' => 'smartphones',
                'brand' => 'Samsung',
                'price' => 54999,
                'original_price' => 62000,
                'discount_pct' => 11,
                'rating' => 4.8,
                'review_count' => 295,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 2291,
                'image' => 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Bundle Deal',
                'badge_ar' => 'عرض حصري',
            ],
            [
                'id' => 11,
                'title' => 'Xiaomi Redmi Note 13 Pro+ 5G, 12GB RAM, 512GB - Midnight Black, 200MP Camera',
                'title_ar' => 'شاومي ريدمي نوت 13 برو بلس 5G، 12 جيجابايت، 512 جيجابايت، كاميرا 200 ميجابكسل',
                'category' => 'mobiles-tablets',
                'subcategory' => 'smartphones',
                'brand' => 'Xiaomi',
                'price' => 18499,
                'original_price' => 21000,
                'discount_pct' => 12,
                'rating' => 4.7,
                'review_count' => 188,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 770,
                'image' => 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Mega Value',
                'badge_ar' => 'قيمة خيالية',
            ],

            // Air Fryers & Appliances
            [
                'id' => 12,
                'title' => 'Philips Connected Airfryer XXL 7.2L, Rapid Air Tech, 16 Functions - Black',
                'title_ar' => 'قلاية فيليبس هوائية كونكتد XXL سعة 7.2 لتر، تقنية رابيد إير، 16 وظيفة - أسود',
                'category' => 'appliances',
                'subcategory' => 'air-fryers',
                'brand' => 'Philips',
                'price' => 8499,
                'original_price' => 10999,
                'discount_pct' => 23,
                'rating' => 4.8,
                'review_count' => 380,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 354,
                'image' => 'https://images.unsplash.com/photo-1585515320310-259814833e62?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Kitchen Hit',
                'badge_ar' => 'الأكثر طلباً',
            ],
            [
                'id' => 13,
                'title' => 'DeLonghi Dedica Deluxe Pump Espresso Machine with Frother - Stainless Steel',
                'title_ar' => 'ماكينة تحضير إسبريسو ديلونجي ديديكا ديلوكس مع مضخة تبخير - ستانلس ستيل',
                'category' => 'appliances',
                'subcategory' => 'coffee-makers',
                'brand' => 'DeLonghi',
                'price' => 9799,
                'original_price' => 12200,
                'discount_pct' => 20,
                'rating' => 4.8,
                'review_count' => 175,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 408,
                'image' => 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Barista Choice',
                'badge_ar' => 'اختيار الباريستا',
            ],

            // Major Home Appliances: Televisions
            [
                'id' => 14,
                'title' => 'Samsung 55-inch Neo QLED 4K Smart TV, 120Hz, Quantum HDR, Neural Quantum Processor',
                'title_ar' => 'شاشة سامسونج 55 بوصة سمارت 4K نيو كيو ليد، 120 هرتز، معالج كوانتوم العصبي',
                'category' => 'home-appliances',
                'subcategory' => 'televisions',
                'brand' => 'Samsung',
                'price' => 32999,
                'original_price' => 38999,
                'discount_pct' => 15,
                'rating' => 4.9,
                'review_count' => 112,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 1374,
                'image' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Top Rated TV',
                'badge_ar' => 'الأعلى تقييماً',
                'attributes' => [
                    'screen_size' => '55',
                    'resolution' => '4K UHD',
                    'display_tech' => 'Neo QLED',
                    'smart_tv' => '1',
                    'refresh_rate' => '120',
                ],
            ],
            [
                'id' => 15,
                'title' => 'LG 65-inch OLED evo 4K Smart TV with Dolby Vision, AI ThinQ & Magic Remote',
                'title_ar' => 'شاشة إل جي 65 بوصة سمارت 4K أوليد إيفو مع دولبي فيجن وريموت سحري',
                'category' => 'home-appliances',
                'subcategory' => 'televisions',
                'brand' => 'LG',
                'price' => 54999,
                'original_price' => 64999,
                'discount_pct' => 15,
                'rating' => 5.0,
                'review_count' => 84,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 2291,
                'image' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Cinema Master',
                'badge_ar' => 'سينما منزلية',
                'attributes' => [
                    'screen_size' => '65',
                    'resolution' => '4K UHD',
                    'display_tech' => 'OLED',
                    'smart_tv' => '1',
                    'refresh_rate' => '120',
                ],
            ],
            // Major Home Appliances: Washing Machines
            [
                'id' => 16,
                'title' => 'LG 9kg AI DD Front Load Washing Machine with Steam & TurboWash - Silver',
                'title_ar' => 'غسالة ملابس إل جي تحميل أمامي 9 كجم بالذكاء الاصطناعي وتقنية البخار - فضي',
                'category' => 'home-appliances',
                'subcategory' => 'washing-machines',
                'brand' => 'LG',
                'price' => 26499,
                'original_price' => 29999,
                'discount_pct' => 11,
                'rating' => 4.8,
                'review_count' => 96,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 1104,
                'image' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Best Seller',
                'badge_ar' => 'الأكثر طلباً',
                'attributes' => [
                    'capacity' => '9',
                    'loading_type' => 'front_load',
                    'spin_speed' => '1400',
                    'inverter_tech' => '1',
                ],
            ],
            // Major Home Appliances: Refrigerators
            [
                'id' => 17,
                'title' => 'Sharp 450 Liters No-Frost Digital Inverter Refrigerator - Stainless Steel',
                'title_ar' => 'ثلاجة شارب 450 لتر ديجيتال إنفرتر نوفروست مع بلازما كلاستر - ستانلس',
                'category' => 'home-appliances',
                'subcategory' => 'refrigerators',
                'brand' => 'Sharp',
                'price' => 34500,
                'original_price' => 38000,
                'discount_pct' => 9,
                'rating' => 4.7,
                'review_count' => 64,
                'in_stock' => true,
                'express_delivery' => true,
                'free_shipping' => true,
                'condition' => 'new',
                'warranty' => 'brand',
                'installment_monthly' => 1437,
                'image' => 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=800&auto=format&fit=crop&q=80',
                'badge' => 'Energy Saver',
                'badge_ar' => 'توفير طاقة A+',
                'attributes' => [
                    'total_capacity' => '450',
                    'refrigerator_type' => 'top_mount',
                    'inverter_tech' => '1',
                ],
            ],
        ];
    }

    /**
     * Filter, sort, and paginate products.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     products: array<int, array<string, mixed>>,
     *     total: int,
     *     current_page: int,
     *     per_page: int,
     *     last_page: int,
     *     from: int,
     *     to: int
     * }
     */
    public function getProducts(array $filters = [], string $sort = 'featured', int $page = 1, int $perPage = 12): array
    {
        $products = $this->getCatalogProducts();

        // 1. Filter by category
        if (! empty($filters['category'])) {
            $cat = $filters['category'];
            $products = array_filter($products, fn ($p) => $p['category'] === $cat);
        }

        // 2. Filter by subcategory
        if (! empty($filters['subcategory'])) {
            $sub = $filters['subcategory'];
            $products = array_filter($products, fn ($p) => $p['subcategory'] === $sub);
        }

        // 3. Filter by search query
        if (! empty($filters['q'])) {
            $q = mb_strtolower(trim($filters['q']));
            $products = array_filter($products, function ($p) use ($q) {
                return str_contains(mb_strtolower($p['title']), $q)
                    || str_contains(mb_strtolower($p['title_ar']), $q)
                    || str_contains(mb_strtolower($p['brand']), $q);
            });
        }

        // 4. Filter by brands (array or comma-delimited)
        if (! empty($filters['brands'])) {
            $brands = is_array($filters['brands']) ? $filters['brands'] : explode(',', (string) $filters['brands']);
            $brands = array_map('trim', $brands);
            $products = array_filter($products, fn ($p) => in_array($p['brand'], $brands, true));
        }

        // 5. Filter by price range
        if (! empty($filters['min_price'])) {
            $min = (float) $filters['min_price'];
            $products = array_filter($products, fn ($p) => $p['price'] >= $min);
        }
        if (! empty($filters['max_price'])) {
            $max = (float) $filters['max_price'];
            $products = array_filter($products, fn ($p) => $p['price'] <= $max);
        }

        // 6. Filter by customer rating
        if (! empty($filters['min_rating'])) {
            $minRating = (float) $filters['min_rating'];
            $products = array_filter($products, fn ($p) => $p['rating'] >= $minRating);
        }

        // 7. Filter by in_stock
        if (! empty($filters['in_stock'])) {
            $products = array_filter($products, fn ($p) => ! empty($p['in_stock']));
        }

        // 8. Filter by express delivery
        if (! empty($filters['express_delivery'])) {
            $products = array_filter($products, fn ($p) => ! empty($p['express_delivery']));
        }

        // 9. Filter by condition
        if (! empty($filters['condition'])) {
            $cond = $filters['condition'];
            $products = array_filter($products, fn ($p) => $p['condition'] === $cond);
        }

        // 10. Filter by warranty
        if (! empty($filters['warranty'])) {
            $warr = $filters['warranty'];
            $products = array_filter($products, fn ($p) => $p['warranty'] === $warr);
        }

        // 11. Dynamic Category Attributes Filters
        if (! empty($filters['attrs']) && is_array($filters['attrs'])) {
            foreach ($filters['attrs'] as $attrCode => $attrVal) {
                if ($attrVal === null || $attrVal === '') {
                    continue;
                }
                $valArray = is_array($attrVal) ? $attrVal : explode(',', (string) $attrVal);
                $valArray = array_map('trim', $valArray);

                $products = array_filter($products, function ($p) use ($attrCode, $valArray) {
                    if (empty($p['attributes'][$attrCode])) {
                        return false;
                    }
                    $productVal = (string) $p['attributes'][$attrCode];

                    return in_array($productVal, $valArray, true);
                });
            }
        }

        // Re-index array
        $products = array_values($products);

        // Sorting
        switch ($sort) {
            case 'price_asc':
                usort($products, fn ($a, $b) => $a['price'] <=> $b['price']);
                break;
            case 'price_desc':
                usort($products, fn ($a, $b) => $b['price'] <=> $a['price']);
                break;
            case 'rating_desc':
                usort($products, fn ($a, $b) => $b['rating'] <=> $a['rating']);
                break;
            case 'discount_desc':
                usort($products, fn ($a, $b) => $b['discount_pct'] <=> $a['discount_pct']);
                break;
            case 'newest':
                usort($products, fn ($a, $b) => $b['id'] <=> $a['id']);
                break;
            case 'featured':
            default:
                // default sort preserves priority
                break;
        }

        $total = count($products);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));
        $offset = ($page - 1) * $perPage;
        $items = array_slice($products, $offset, $perPage);

        return [
            'products' => $items,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];
    }

    /**
     * Get facet counts (brands, price min/max) for a category or subcategory context.
     *
     * @return array<string, mixed>
     */
    public function getFacets(?string $categorySlug = null, ?string $subcategorySlug = null): array
    {
        $all = $this->getCatalogProducts();

        if ($categorySlug) {
            $all = array_filter($all, fn ($p) => $p['category'] === $categorySlug);
        }
        if ($subcategorySlug) {
            $all = array_filter($all, fn ($p) => $p['subcategory'] === $subcategorySlug);
        }

        $brands = [];
        $minPrice = 0;
        $maxPrice = 100000;

        if (! empty($all)) {
            $prices = array_column($all, 'price');
            $minPrice = (int) min($prices);
            $maxPrice = (int) max($prices);

            foreach ($all as $item) {
                $b = $item['brand'];
                $brands[$b] = ($brands[$b] ?? 0) + 1;
            }
            arsort($brands);
        }

        $dynamicAttributes = [];
        try {
            $catModel = null;
            if ($subcategorySlug) {
                $catModel = Category::where('slug', $subcategorySlug)->first();
            }
            if (! $catModel && $categorySlug) {
                $catModel = Category::where('slug', $categorySlug)->first();
            }

            if ($catModel) {
                $attrs = $catModel->allCustomAttributes()->where('is_filter', true)->sortBy('filter_order');
                foreach ($attrs as $attr) {
                    $options = [];
                    if (! empty($attr->options_json) && is_array($attr->options_json)) {
                        foreach ($attr->options_json as $opt) {
                            $val = $opt['value'] ?? '';
                            $count = 0;
                            foreach ($all as $item) {
                                if (! empty($item['attributes'][$attr->code]) && (string) $item['attributes'][$attr->code] === (string) $val) {
                                    $count++;
                                }
                            }
                            $options[] = [
                                'value' => $val,
                                'label_ar' => $opt['label_ar'] ?? $val,
                                'label_en' => $opt['label_en'] ?? $val,
                                'count' => $count,
                            ];
                        }
                    }
                    $dynamicAttributes[] = [
                        'id' => $attr->id,
                        'code' => $attr->code,
                        'name_ar' => $attr->name_ar,
                        'name_en' => $attr->name_en,
                        'name' => $attr->name,
                        'type' => $attr->type->value,
                        'unit' => $attr->unit,
                        'filter_type' => $attr->filter_type ?: 'checkbox',
                        'options' => $options,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed computing catalog attribute facets: '.$e->getMessage(), ['exception' => $e]);
        }

        return [
            'brands' => $brands,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'total_items' => count($all),
            'attributes' => $dynamicAttributes,
        ];
    }
}
