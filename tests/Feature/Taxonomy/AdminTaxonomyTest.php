<?php

namespace Tests\Feature\Taxonomy;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaxonomyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_admin_cannot_move_category_into_its_own_descendant(): void
    {
        $electronics = Category::where('slug', 'electronics')->firstOrFail();
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        // Attempt to set electronics' parent to smartphones (descendant)
        $response = $this->actingAs($this->admin)->put(route('admin.taxonomy.categories.update', $electronics->id), [
            'name_ar' => $electronics->name_ar,
            'name_en' => $electronics->name_en,
            'slug' => $electronics->slug,
            'parent_id' => $smartphones->id,
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors(['parent_id']);
        $electronics->refresh();
        $this->assertNull($electronics->parent_id);
    }

    public function test_admin_can_update_category_assignable_and_nav_flags(): void
    {
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        $response = $this->actingAs($this->admin)->put(route('admin.taxonomy.categories.update', $smartphones->id), [
            'name_ar' => 'هواتف ذكية معدلة',
            'name_en' => 'Updated Smartphones',
            'slug' => $smartphones->slug,
            'parent_id' => $smartphones->parent_id,
            'is_active' => true,
            'is_assignable' => true,
            'is_nav_visible' => false,
            'icon' => 'smartphone_icon',
            'description_ar' => 'وصف تجريبي',
            'description_en' => 'Test description',
        ]);

        $response->assertRedirect(route('admin.taxonomy.categories.index'));

        $smartphones->refresh();
        $this->assertEquals('Updated Smartphones', $smartphones->name_en);
        $this->assertTrue((bool) $smartphones->is_assignable);
        $this->assertFalse((bool) $smartphones->is_nav_visible);
        $this->assertEquals('smartphone_icon', $smartphones->icon);
    }

    public function test_admin_can_update_store_type_with_include_descendants(): void
    {
        $storeType = StoreType::firstOrFail();
        $electronics = Category::where('slug', 'electronics')->firstOrFail();

        $response = $this->actingAs($this->admin)->put(route('admin.taxonomy.store_types.update', $storeType->id), [
            'name_ar' => $storeType->name_ar,
            'name_en' => $storeType->name_en,
            'slug' => $storeType->slug,
            'category_ids' => [$electronics->id],
            'include_descendants_ids' => [$electronics->id],
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.taxonomy.store_types.index'));

        $pivot = $storeType->categories()->where('categories.id', $electronics->id)->first()->pivot;
        $this->assertTrue((bool) $pivot->include_descendants);
    }

    public function test_admin_attributes_index_displays_effective_inherited_attributes(): void
    {
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('admin.taxonomy.attributes.index', [
            'category_id' => $smartphones->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Effective Inherited Specifications for:');
        $response->assertSee('Smartphones');
    }
}
