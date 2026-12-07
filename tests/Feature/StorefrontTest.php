<?php

namespace Tests\Feature;

use App\Services\ProductImageResolver;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    public function test_storefront_homepage_renders_successfully(): void
    {
        $response = $this->get('/store');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('Shaabyati');
        $response->assertSee("Discover More. Shop Your City's Best Stores.");
        $response->assertSee('Shop by Category');
        $response->assertSee('Mega Deals');
        $response->assertSee('Official Brand Stores');
        $response->assertSee('Discover Verified Stores');
    }

    public function test_storefront_homepage_renders_in_arabic_with_rtl(): void
    {
        $response = $this->get('/ar/store');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('اكتشف المزيد. تسوق من أفضل متاجر مدينتك.');
        $response->assertSee('تسوق حسب القسم');
        $response->assertSee('English');
    }

    public function test_categories_directory_route_renders_all_categories(): void
    {
        $this->get('/categories')
            ->assertStatus(200)
            ->assertSee('All Categories');

        $this->get('/ar/categories')
            ->assertStatus(200)
            ->assertSee('جميع الأقسام');
    }

    public function test_category_hub_renders_subcategories_and_deals(): void
    {
        $response = $this->get('/categories/electronics');

        $response->assertStatus(200);
        $response->assertDontSee('Browse by Subcategory');
        $response->assertSee('Mobiles and Accessories');
        $response->assertSee('Best Selling Mobiles');
        $response->assertSee('Laptops and Accessories');
    }

    public function test_electronics_hub_renders_in_arabic_with_rtl(): void
    {
        $response = $this->get('/ar/categories/electronics');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('باور بانك');
        $response->assertSee('أجهزة كبيرة');
        $response->assertSee('الموبايلات وملحقاتها');
        $response->assertSee('أفضل الموبايلات مبيعاً');
        $response->assertSee('اللابتوب وملحقاته');

        $this->get('/ar/categories/home-appliances')
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee('ارتقِ بمساحة منزلك')
            ->assertSee('ضمان الوكيل المعتمد');

        $this->get('/ar/categories/mens-clothing')
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تفصيل عملي وقطن مصري فاخر');

        $this->get('/ar/categories/womens-clothing')
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تشكيلة المرأة العصرية والمحتشمة');

        $this->get('/ar/categories/kids-clothing')
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee('ملابس الأطفال — قطن ناعم مصمم للعب');
    }

    public function test_category_hub_returns_404_for_unknown_category(): void
    {
        $response = $this->get('/categories/non-existent-category-slug');

        $response->assertStatus(404);
    }

    public function test_mobiles_tablets_route_is_removed(): void
    {
        $this->get('/categories/mobiles-tablets')->assertStatus(404);
    }

    public function test_clothing_and_home_appliances_hubs_render_unique_designs(): void
    {
        $this->get('/categories/mens-clothing')
            ->assertStatus(200)
            ->assertSee('Tailored Utility &amp; Egyptian Giza Cotton', false);

        $this->get('/categories/womens-clothing')
            ->assertStatus(200)
            ->assertSee('The Warm Atelier Edit');

        $this->get('/categories/kids-clothing')
            ->assertStatus(200)
            ->assertSee('Kids Clothing — Soft Cotton, Built for Play');

        $this->get('/categories/home-appliances')
            ->assertStatus(200)
            ->assertSee('UPGRADE YOUR')
            ->assertSee('Everyday')
            ->assertSee('elevate your space')
            ->assertSee('Ovens &amp; Ranges', false)
            ->assertSee('Cooling &amp; Laundry Essentials', false)
            ->assertSee('Authorized Agent Warranty');
    }

    public function test_subcategory_plp_renders_shopping_controls_and_products(): void
    {
        $response = $this->get('/categories/electronics/laptops-computers');

        $response->assertStatus(200);
        $response->assertSee('Shopping Filters');
        $response->assertSee('Price Range (EGP)');
        $response->assertSee('Brand');
        $response->assertSee('Apple');
        $response->assertSee('Dell');
        $response->assertSee('MacBook Air');
        $response->assertSee('Add to Cart');
    }

    public function test_subcategory_plp_filters_by_brand(): void
    {
        $response = $this->get('/categories/electronics/laptops-computers?brands[]=Apple');

        $response->assertStatus(200);
        $response->assertSee('MacBook Air');
        $response->assertDontSee('Dell G15');
    }

    public function test_subcategory_plp_filters_by_price_range(): void
    {
        // Dell G15 is 46,499. MacBook Pro Refurbished is 84,999.
        $response = $this->get('/categories/electronics/laptops-computers?min_price=40000&max_price=50000');

        $response->assertStatus(200);
        $response->assertSee('Dell G15');
        $response->assertDontSee('Apple MacBook Pro 16-inch');
    }

    public function test_subcategory_plp_supports_list_view_and_sorting(): void
    {
        $response = $this->get('/categories/electronics/laptops-computers?sort=price_asc&view=list');

        $response->assertStatus(200);
        $response->assertSee('store-card-list');
    }

    public function test_subcategory_plp_renders_in_arabic(): void
    {
        $response = $this->get('/ar/categories/electronics/laptops-computers');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('أبل ماك بوك');
        $response->assertSee('أضف إلى العربة');
    }

    public function test_explore_categories_links_to_categories_index_and_strip_is_scrollable(): void
    {
        $response = $this->get('/store');

        $response->assertStatus(200);
        $response->assertSee('href="'.route('categories.index').'"', false);
        $response->assertSee('data-carousel-wrapper', false);
    }

    public function test_category_breadcrumbs_do_not_duplicate_home(): void
    {
        $response = $this->get('/categories/electronics');
        $response->assertStatus(200);

        $html = $response->getContent();
        preg_match('/<nav aria-label="Breadcrumb".*?<\/nav>/s', $html, $matches);
        $this->assertNotEmpty($matches);
        $this->assertSame(1, substr_count($matches[0], '<span>Home</span>'));
    }

    public function test_appliance_and_root_category_images_do_not_use_placeholder(): void
    {
        $placeholder = ProductImageResolver::defaultPlaceholder();

        $slugs = [
            'refrigerators',
            'washing-machines',
            'air-conditioners',
            'vacuum-cleaners',
            'furniture-home-decor',
            'textiles-fabrics',
            'automotive-parts',
            'books-literature',
            'stationery-office',
            'crafts-jewelry-gifts',
            'footwear-leather',
            'beauty-personal-care',
            'tools-hardware',
            'sports-outdoors',
            'baby-toys',
        ];

        foreach ($slugs as $slug) {
            $resolved = ProductImageResolver::resolveCategoryImage(null, $slug);
            $this->assertNotSame($placeholder, $resolved, "Category '{$slug}' fell back to placeholder.");
        }
    }
}
