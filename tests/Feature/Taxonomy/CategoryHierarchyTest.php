<?php

namespace Tests\Feature\Taxonomy;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryHierarchyTest extends TestCase
{
    use RefreshDatabase;

    protected CategoryHierarchyService $hierarchyService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
        $this->hierarchyService = app(CategoryHierarchyService::class);
    }

    public function test_multi_level_descendants_resolution(): void
    {
        $electronics = Category::where('slug', 'electronics')->firstOrFail();
        $mobiles = Category::where('slug', 'mobile-phones')->firstOrFail();
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        $descendantIds = $this->hierarchyService->getDescendantCategoryIds($electronics->id, true);

        $this->assertContains($electronics->id, $descendantIds);
        $this->assertContains($mobiles->id, $descendantIds);
        $this->assertContains($smartphones->id, $descendantIds);
    }

    public function test_breadcrumbs_generation_from_leaf_to_root(): void
    {
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();
        $breadcrumbs = $this->hierarchyService->getBreadcrumbs($smartphones->id);

        $this->assertNotEmpty($breadcrumbs);
        $slugs = array_column($breadcrumbs, 'slug');

        $this->assertEquals('electronics', $slugs[0]);
        $this->assertContains('mobile-phones', $slugs);
        $this->assertEquals('smartphones', end($slugs));
    }

    public function test_cycle_prevention_rejects_parent_being_descendant(): void
    {
        $electronics = Category::where('slug', 'electronics')->firstOrFail();
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        // Making electronics (root) a child of smartphones (leaf) would cause a cycle
        $isValid = $this->hierarchyService->validateNoCycle($electronics->id, $smartphones->id);
        $this->assertFalse($isValid);

        // Making a category its own parent would cause a cycle
        $isSelfValid = $this->hierarchyService->validateNoCycle($electronics->id, $electronics->id);
        $this->assertFalse($isSelfValid);

        // A valid assignment (e.g. setting smartphones parent to electronics directly)
        $isValidMove = $this->hierarchyService->validateNoCycle($smartphones->id, $electronics->id);
        $this->assertTrue($isValidMove);
    }

    public function test_parent_and_assignable_flag_distinction(): void
    {
        $electronics = Category::where('slug', 'electronics')->firstOrFail();
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        $this->assertFalse((bool) $electronics->is_assignable, 'Root department should not be directly assignable');
        $this->assertTrue((bool) $smartphones->is_assignable, 'Leaf category must be assignable');
    }
}
