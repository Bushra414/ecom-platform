<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Http\Resources\MarketResource;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\MarketAdditionRequest;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class MarketDistrictCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_admin_can_view_markets_index_and_search(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.markets.index', ['search' => 'Abdel Aziz']));
        $response->assertOk();
        $response->assertSee('Abdel Aziz');
    }

    public function test_admin_can_render_create_market_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.markets.create'));
        $response->assertOk();
        $response->assertSee('name_ar');
    }

    public function test_admin_can_store_new_market_with_categories_and_coordinates(): void
    {
        $city = City::first();
        $category = Category::create([
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'is_active' => true,
        ]);

        $payload = [
            'name_ar' => 'سوق العتبة التجاري',
            'name_en' => 'El Attaba Market',
            'city_id' => $city->id,
            'status' => 'active',
            'description_ar' => 'أشهر أسواق التجارة وتجارة الجملة بالقاهرة.',
            'description_en' => 'Famous wholesale physical market in Cairo.',
            'latitude' => 30.0522,
            'longitude' => 31.2501,
            'boundary_coordinates' => json_encode([[30.052, 31.250], [30.053, 31.251]]),
            'opening_hours_note' => '10 AM - 11 PM',
            'category_ids' => [$category->id],
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.markets.store'), $payload);
        $response->assertRedirect();

        $market = Market::where('name_ar', 'سوق العتبة التجاري')->first();
        $this->assertNotNull($market);
        $this->assertEquals('El Attaba Market', $market->name_en);
        $this->assertEquals(30.0522, (float) $market->latitude);
        $this->assertCount(1, $market->categories);
    }

    public function test_admin_can_view_market_details(): void
    {
        $market = Market::first();
        $response = $this->actingAs($this->admin)->get(route('admin.markets.show', $market));
        $response->assertOk();
        $response->assertSee($market->slug);
    }

    public function test_admin_can_render_edit_market_page(): void
    {
        $market = Market::first();
        $response = $this->actingAs($this->admin)->get(route('admin.markets.edit', $market));
        $response->assertOk();
        $response->assertSee($market->slug);
    }

    public function test_admin_can_update_market(): void
    {
        $market = Market::first();

        $response = $this->actingAs($this->admin)->put(route('admin.markets.update', $market), [
            'name_ar' => 'شارع عبد العزيز المحدث',
            'name_en' => 'Abdel Aziz Updated',
            'city_id' => $market->city_id,
            'status' => 'inactive',
            'latitude' => 30.0450,
            'longitude' => 31.2400,
        ]);

        $response->assertRedirect(route('admin.markets.show', $market));
        $market->refresh();

        $this->assertEquals('شارع عبد العزيز المحدث', $market->name_ar);
        $this->assertEquals('inactive', $market->status);
    }

    public function test_admin_can_toggle_market_status(): void
    {
        $market = Market::first();
        $initialStatus = $market->status;

        $response = $this->actingAs($this->admin)->post(route('admin.markets.toggle-status', $market));
        $response->assertRedirect();

        $market->refresh();
        $this->assertNotEquals($initialStatus, $market->status);
    }

    public function test_admin_cannot_delete_market_with_stores(): void
    {
        $market = Market::first();
        $merchant = Merchant::create([
            'display_name' => 'Test Store Owner',
            'legal_name' => 'Test Store Owner Legal',
            'business_type' => BusinessType::Retail,
        ]);

        Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'محل إلكترونيات',
            'name_en' => 'Electronics Shop',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.markets.destroy', $market));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('markets', ['id' => $market->id]);
    }

    public function test_admin_can_delete_empty_market(): void
    {
        $city = City::first();
        $market = Market::create([
            'city_id' => $city->id,
            'name_ar' => 'سوق مؤقت للحذف',
            'name_en' => 'Temporary Market',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.markets.destroy', $market));
        $response->assertRedirect(route('admin.markets.index'));
        $this->assertDatabaseMissing('markets', ['id' => $market->id]);
    }

    public function test_admin_can_view_market_addition_requests(): void
    {
        $user = User::factory()->create();
        MarketAdditionRequest::create([
            'user_id' => $user->id,
            'requested_market_name' => 'سوق الرويعي',
            'city_name' => 'القاهرة',
            'notes' => 'سوق متخصص في الدهانات والأدوات',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.markets.requests.index'));
        $response->assertOk();
        $response->assertSee('سوق الرويعي');
    }

    public function test_admin_can_approve_market_addition_request_and_create_market(): void
    {
        $user = User::factory()->create();
        $city = City::first();

        $req = MarketAdditionRequest::create([
            'user_id' => $user->id,
            'requested_market_name' => 'مول البستان للكمبيوتر',
            'city_name' => $city->name_ar,
            'notes' => 'أكبر مول للأجهزة',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.markets.requests.approve', $req), [
            'name_ar' => 'مول البستان المعتمد',
            'name_en' => 'El Bustan Approved Mall',
            'city_id' => $city->id,
        ]);

        $response->assertRedirect();
        $req->refresh();
        $this->assertEquals('approved', $req->status);

        $newMarket = Market::where('name_ar', 'مول البستان المعتمد')->first();
        $this->assertNotNull($newMarket);
        $this->assertEquals('El Bustan Approved Mall', $newMarket->name_en);
    }

    public function test_admin_can_reject_market_addition_request_with_reason(): void
    {
        $user = User::factory()->create();
        $req = MarketAdditionRequest::create([
            'user_id' => $user->id,
            'requested_market_name' => 'سوق غير مطابق',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.markets.requests.reject', $req), [
            'rejection_reason' => 'المنطقة غير مؤهلة كسوق تجاري متخصص.',
        ]);

        $response->assertRedirect(route('admin.markets.requests.index'));
        $req->refresh();
        $this->assertEquals('rejected', $req->status);
        $this->assertEquals('المنطقة غير مؤهلة كسوق تجاري متخصص.', $req->notes);
    }

    public function test_market_resource_includes_geographic_and_district_fields(): void
    {
        $city = City::first();
        $market = Market::create([
            'city_id' => $city->id,
            'name_ar' => 'سوق اختبار الموارد',
            'name_en' => 'Resource Test Market',
            'status' => 'active',
            'latitude' => 30.1234567,
            'longitude' => 31.7654321,
            'boundary_coordinates' => [[30.1, 31.7]],
            'banner_image_key' => 'markets/banners/banner.jpg',
            'opening_hours_note' => 'Everyday 9-9',
        ]);

        $resourceArray = (new MarketResource($market))->toArray(new Request);

        $this->assertArrayHasKey('latitude', $resourceArray);
        $this->assertArrayHasKey('longitude', $resourceArray);
        $this->assertArrayHasKey('boundary_coordinates', $resourceArray);
        $this->assertArrayHasKey('banner_image_key', $resourceArray);
        $this->assertArrayHasKey('opening_hours_note', $resourceArray);
        $this->assertEquals('Everyday 9-9', $resourceArray['opening_hours_note']);
    }
}
