<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Services\StoreCatalogService;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaxonomyClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    public function test_admin_can_access_taxonomy_hub_and_view_metrics(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/taxonomy');

        $response->assertStatus(200)
            ->assertSee('Marketplace Taxonomy & Classification')
            ->assertSee('Store Types')
            ->assertSee('Root Categories');

        // Also test Arabic locale
        $responseAr = $this->actingAs($admin)->get('/ar/admin/taxonomy');
        $responseAr->assertStatus(200)
            ->assertSee('منظومة التصنيفات والخصائص وفلاتر البحث')
            ->assertSee('أنواع المتاجر');
    }

    public function test_admin_can_create_store_type_and_sync_categories(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $cat1 = Category::where('slug', 'home-appliances')->first();
        $cat2 = Category::where('slug', 'electronics')->first();

        $response = $this->actingAs($admin)->post('/admin/taxonomy/store-types', [
            'name_ar' => 'أجهزة ذكية متطورة',
            'name_en' => 'Smart Advanced Gadgets',
            'slug' => 'smart-gadgets',
            'description_ar' => 'متجر للأجهزة الذكية الحديثة',
            'description_en' => 'Store for modern smart devices',
            'icon' => 'devices',
            'sort_order' => 10,
            'is_active' => true,
            'category_ids' => [$cat1->id, $cat2->id],
        ]);

        $response->assertRedirect('/admin/taxonomy/store-types');

        $this->assertDatabaseHas('store_types', [
            'slug' => 'smart-gadgets',
            'name_ar' => 'أجهزة ذكية متطورة',
        ]);

        $storeType = StoreType::where('slug', 'smart-gadgets')->first();
        $this->assertCount(2, $storeType->categories);
    }

    public function test_admin_can_create_category_hierarchy_and_associate_store_types(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $root = Category::where('slug', 'home-appliances')->first();
        $storeType = StoreType::where('slug', 'appliances-electronics')->first();

        $response = $this->actingAs($admin)->post('/admin/taxonomy/categories', [
            'parent_id' => $root->id,
            'name_ar' => 'غسالات أطباق ذكية',
            'name_en' => 'Smart Dishwashers',
            'slug' => 'dishwashers',
            'sort_order' => 5,
            'is_active' => true,
            'store_type_ids' => [$storeType->id],
        ]);

        $response->assertRedirect('/admin/taxonomy/categories');

        $this->assertDatabaseHas('categories', [
            'slug' => 'dishwashers',
            'parent_id' => $root->id,
        ]);

        $sub = Category::where('slug', 'dishwashers')->first();
        $this->assertEquals($root->id, $sub->parent_id);
        $this->assertTrue($sub->storeTypes->contains($storeType->id));
    }

    public function test_admin_can_create_and_manage_category_attributes_with_rich_types(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $tvSubcat = Category::where('slug', 'televisions')->first();

        $response = $this->actingAs($admin)->post('/admin/taxonomy/attributes', [
            'category_id' => $tvSubcat->id,
            'code' => 'hdr_tech',
            'name_ar' => 'تقنية المدى الديناميكي HDR',
            'name_en' => 'HDR Technology',
            'type' => 'multi_select',
            'unit' => null,
            'is_required' => false,
            'is_filter' => true,
            'filter_type' => 'checkbox',
            'filter_order' => 6,
            'options_raw' => "hdr10|HDR10|HDR10\ndolby_vision|دولبي فيجن|Dolby Vision",
        ]);

        $response->assertRedirect('/admin/taxonomy/attributes');

        $this->assertDatabaseHas('category_attributes', [
            'category_id' => $tvSubcat->id,
            'code' => 'hdr_tech',
            'type' => AttributeInputType::MultiSelect->value,
            'filter_type' => 'checkbox',
        ]);

        $attr = CategoryAttribute::where('category_id', $tvSubcat->id)->where('code', 'hdr_tech')->first();
        $this->assertCount(2, $attr->options_json);
        $this->assertEquals('dolby_vision', $attr->options_json[1]['value']);
    }

    public function test_merchant_category_options_respect_active_store_type(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Appliances Pro Store',
            legalName: 'Appliances Pro LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $appliancesStoreType = StoreType::where('slug', 'appliances-electronics')->first();

        $market = Market::first();

        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $appliancesStoreType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'luxury-appliances-store',
            'name_ar' => 'متجر الأجهزة الفاخرة',
            'name_en' => 'Luxury Appliances Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        // Merchant visiting create product in Arabic
        $response = $this->actingAs($user)->get('/ar/merchant/products/create');
        $response->assertStatus(200);

        // Allowed categories for Appliances Store Type must be present in view data
        $response->assertViewHas('categories');
        $cats = $response->viewData('categories');
        $this->assertTrue($cats->contains('slug', 'home-appliances'));
        $this->assertFalse($cats->contains('slug', 'fashion-clothing'));
    }

    public function test_merchant_subcategories_and_attributes_ajax_endpoints(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $appliancesCat = Category::where('slug', 'home-appliances')->first();
        $electronicsCat = Category::where('slug', 'electronics')->first();
        $tvSubcat = Category::where('slug', 'televisions')->first();

        // Subcategories endpoint
        $subcatRes = $this->actingAs($user)->getJson("/merchant/products/subcategories/{$appliancesCat->id}");
        $subcatRes->assertStatus(200)
            ->assertJsonFragment(['slug' => 'refrigerators'])
            ->assertJsonFragment(['slug' => 'washing-machines']);

        $electronicsSubcatRes = $this->actingAs($user)->getJson("/merchant/products/subcategories/{$electronicsCat->id}");
        $electronicsSubcatRes->assertStatus(200)
            ->assertJsonFragment(['slug' => 'televisions']);

        // Attributes endpoint for TV subcategory
        $attrsRes = $this->actingAs($user)->getJson("/merchant/products/category-attributes/{$tvSubcat->id}");
        $attrsRes->assertStatus(200)
            ->assertJsonFragment(['code' => 'screen_size'])
            ->assertJsonFragment(['unit' => 'inch'])
            ->assertJsonFragment(['code' => 'smart_tv']);
    }

    public function test_merchant_can_propose_product_with_measurement_and_multiselect_attributes(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Smart TVs Egypt',
            legalName: 'Smart TVs Egypt LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $tvSubcat = Category::where('slug', 'televisions')->first();
        $screenSizeAttr = CategoryAttribute::where('category_id', $tvSubcat->id)->where('code', 'screen_size')->first();
        $smartTvAttr = CategoryAttribute::where('category_id', $tvSubcat->id)->where('code', 'smart_tv')->first();

        $proposeAction = app(ProposeProduct::class);

        $product = $proposeAction->execute($merchant, $user, [
            'primary_category_id' => $tvSubcat->id,
            'name_ar' => 'تلفزيون سامسونج سمارت 55 بوصة',
            'name_en' => 'Samsung 55 Smart 4K TV',
            'model' => 'CU7000',
            'attributes' => [
                $screenSizeAttr->id => '55',
                $smartTvAttr->id => '1',
            ],
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name_ar' => 'تلفزيون سامسونج سمارت 55 بوصة',
        ]);

        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => $product->id,
            'category_attribute_id' => $screenSizeAttr->id,
            'value_number' => 55,
        ]);

        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => $product->id,
            'category_attribute_id' => $smartTvAttr->id,
            'value_boolean' => true,
        ]);
    }

    public function test_storefront_returns_dynamic_attributes_facets_and_filters_results(): void
    {
        $service = app(StoreCatalogService::class);

        // Get facets for Televisions
        $facets = $service->getFacets('home-appliances', 'televisions');

        $this->assertArrayHasKey('attributes', $facets);
        $attrCodes = array_column($facets['attributes'], 'code');
        $this->assertContains('screen_size', $attrCodes);
        $this->assertContains('resolution', $attrCodes);

        // Filter products by dynamic attribute screen_size = 55
        $results55 = $service->getProducts([
            'category' => 'home-appliances',
            'subcategory' => 'televisions',
            'attrs' => [
                'screen_size' => '55',
            ],
        ]);

        $this->assertGreaterThanOrEqual(1, $results55['total']);
        foreach ($results55['products'] as $p) {
            $this->assertEquals('55', $p['attributes']['screen_size']);
        }
    }

    public function test_zero_grocery_references_exist_in_database_and_storefront(): void
    {
        // 1. Zero grocery in store types
        $this->assertDatabaseMissing('store_types', [
            'slug' => 'groceries-supermarket',
        ]);
        $this->assertDatabaseMissing('store_types', [
            'slug' => 'supermarket',
        ]);

        // 2. Zero grocery categories in database
        $this->assertDatabaseMissing('categories', [
            'slug' => 'groceries',
        ]);
        $this->assertDatabaseMissing('categories', [
            'slug' => 'pantry-staples',
        ]);

        // 3. Storefront homepage returns 200 and has no grocery links
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('local_grocery_store');
        $response->assertDontSee('Shaabyati Supermarket');
        $response->assertSee('Home Appliances');
    }
}
