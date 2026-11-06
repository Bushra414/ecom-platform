<?php

namespace Tests\Feature;

use Tests\TestCase;

class StorefrontTest extends TestCase
{
    public function test_storefront_homepage_renders_successfully(): void
    {
        $response = $this->get('/store');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('Shaabyati');
        $response->assertSee('Ramadan &amp; Spring Mega', false);
        $response->assertSee('hero-countdown');
        $response->assertSee('More Reasons to Shop');
        $response->assertSee('Mega Deals');
        $response->assertSee('Official Brand Stores');
    }

    public function test_storefront_homepage_renders_in_arabic_with_rtl(): void
    {
        $response = $this->get('/ar/store');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('Shaabyati');
        $response->assertSee('English');
    }

    public function test_categories_directory_renders_all_departments(): void
    {
        $response = $this->get('/categories');

        $response->assertStatus(200);
        $response->assertSee('Browse All Departments &amp; Categories', false);
        $response->assertSee('Electronics');
        $response->assertSee('Mobiles &amp; Tablets', false);
        $response->assertSee("Women's Fashion");
        $response->assertSee('Appliances');
        $response->assertSee('Home Appliances');
    }

    public function test_categories_directory_renders_in_arabic(): void
    {
        $response = $this->get('/ar/categories');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('إلكترونيات');
        $response->assertSee('موبايلات وتابلت');
        $response->assertSee('أجهزة منزلية');
    }

    public function test_category_hub_renders_subcategories_and_deals(): void
    {
        $response = $this->get('/categories/electronics');

        $response->assertStatus(200);
        $response->assertSee('Browse by Subcategory');
        $response->assertSee('Laptops &amp; Computers', false);
        $response->assertSee('Audio &amp; Headphones', false);
        $response->assertSee('Gaming &amp; Consoles', false);
    }

    public function test_category_hub_returns_404_for_unknown_category(): void
    {
        $response = $this->get('/categories/non-existent-category-slug');

        $response->assertStatus(404);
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
}
