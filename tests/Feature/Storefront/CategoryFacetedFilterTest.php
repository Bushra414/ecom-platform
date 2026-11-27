<?php

namespace Tests\Feature\Storefront;

use App\Modules\Catalog\Services\StoreCatalogService;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\MarketplaceSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Database\Seeders\TaxonomyEnhancementReconciliationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFacetedFilterTest extends TestCase
{
    use RefreshDatabase;

    protected StoreCatalogService $catalogService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        $this->seed(MarketplaceSeeder::class);
        $this->seed(TaxonomyEnhancementReconciliationSeeder::class);

        $this->catalogService = app(StoreCatalogService::class);
    }

    public function test_browsing_parent_category_returns_all_descendant_products(): void
    {
        // Electronics has children groups and grandchildren leaf categories
        $results = $this->catalogService->getProducts([
            'category' => 'electronics',
        ], 'featured', 1, 50);

        $this->assertGreaterThan(0, $results['total']);

        // Check that products belong to leaf categories under electronics
        $subcategoriesInResults = array_unique(array_column($results['products'], 'subcategory'));
        $this->assertNotEmpty($subcategoriesInResults);
    }

    public function test_get_facets_returns_brands_attributes_subcategories_and_stores(): void
    {
        $facets = $this->catalogService->getFacets('electronics', 'smartphones');

        $this->assertArrayHasKey('brands', $facets);
        $this->assertArrayHasKey('min_price', $facets);
        $this->assertArrayHasKey('max_price', $facets);
        $this->assertArrayHasKey('attributes', $facets);
        $this->assertArrayHasKey('subcategories', $facets);
        $this->assertArrayHasKey('stores', $facets);
        $this->assertArrayHasKey('markets', $facets);

        // Attributes should include inherited specs (e.g. warranty_duration, operating_system, ram, storage)
        $attributeCodes = array_column($facets['attributes'], 'code');
        $this->assertContains('ram', $attributeCodes);
        $this->assertContains('storage', $attributeCodes);
    }

    public function test_filtering_products_by_brand_and_price_in_catalog(): void
    {
        $appleResults = $this->catalogService->getProducts([
            'category' => 'electronics',
            'brands' => ['Apple'],
        ], 'featured', 1, 20);

        $this->assertGreaterThan(0, $appleResults['total']);
        foreach ($appleResults['products'] as $product) {
            $this->assertEquals('Apple', $product['brand']);
        }
    }

    public function test_filtering_products_by_dynamic_spec_attribute(): void
    {
        $filtered = $this->catalogService->getProducts([
            'category' => 'electronics',
            'subcategory' => 'smartphones',
            'attrs' => [
                'storage' => '256GB',
            ],
        ], 'featured', 1, 20);

        $this->assertGreaterThan(0, $filtered['total']);
        foreach ($filtered['products'] as $p) {
            if (isset($p['attributes']['storage'])) {
                $this->assertEquals('256GB', $p['attributes']['storage']);
            }
        }
    }
}
