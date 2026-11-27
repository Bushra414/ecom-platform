<?php

namespace Tests\Feature\Taxonomy;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttributeInheritanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    public function test_leaf_category_inherits_all_ancestor_attributes(): void
    {
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        $effectiveAttributes = $smartphones->effectiveAttributes();
        $attributeCodes = $effectiveAttributes->pluck('code')->all();

        // From root or group: warranty_duration, operating_system
        $this->assertContains('warranty_duration', $attributeCodes);
        $this->assertContains('operating_system', $attributeCodes);

        // From leaf: screen_size, ram, storage
        $this->assertContains('screen_size', $attributeCodes);
        $this->assertContains('ram', $attributeCodes);
        $this->assertContains('storage', $attributeCodes);

        // Ensure no duplicate codes
        $this->assertCount(count($attributeCodes), array_unique($attributeCodes));
    }

    public function test_child_category_can_override_ancestor_attribute_definition(): void
    {
        $mobiles = Category::where('slug', 'mobile-phones')->firstOrFail();
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        // Create an ancestor attribute on mobile-phones
        CategoryAttribute::create([
            'category_id' => $mobiles->id,
            'code' => 'warranty_period',
            'name_ar' => 'فترة الضمان العامة',
            'name_en' => 'General Warranty Period',
            'type' => AttributeInputType::Text,
            'unit' => 'Months',
            'is_required' => false,
            'is_active' => true,
        ]);

        // Child category overrides it with a more specific definition (e.g. required and dropdown)
        CategoryAttribute::create([
            'category_id' => $smartphones->id,
            'code' => 'warranty_period',
            'name_ar' => 'ضمان الهاتف الذكي',
            'name_en' => 'Smartphone Warranty',
            'type' => AttributeInputType::Select,
            'unit' => 'Years',
            'is_required' => true,
            'is_active' => true,
        ]);

        $effective = $smartphones->effectiveAttributes()->keyBy('code');

        $this->assertTrue($effective->has('warranty_period'));
        $this->assertEquals('Smartphone Warranty', $effective->get('warranty_period')->name_en);
        $this->assertEquals('Years', $effective->get('warranty_period')->unit);
        $this->assertTrue((bool) $effective->get('warranty_period')->is_required);
    }

    public function test_inactive_attributes_are_excluded_from_effective_inheritance(): void
    {
        $smartphones = Category::where('slug', 'smartphones')->firstOrFail();

        CategoryAttribute::create([
            'category_id' => $smartphones->id,
            'code' => 'legacy_spec',
            'name_ar' => 'مواصفة قديمة',
            'name_en' => 'Legacy Spec',
            'type' => AttributeInputType::Text,
            'is_required' => false,
            'is_active' => false,
        ]);

        $effective = $smartphones->effectiveAttributes();
        $this->assertFalse($effective->contains('code', 'legacy_spec'));
    }
}
