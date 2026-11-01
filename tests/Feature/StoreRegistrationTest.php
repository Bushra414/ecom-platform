<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    public function test_merchant_can_create_physical_store_in_active_market(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Nile Mobiles',
            legalName: 'Nile Mobiles LLC',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/merchant/businesses/{$merchant->public_id}/stores", [
                'market_id' => $market->id,
                'name_ar' => 'محل نيل الموبايل — فرع عبد العزيز',
                'name_en' => 'Nile Mobiles Abdel Aziz',
                'description' => 'بيع وصيانة الهواتف الذكية والإكسسوارات الأصلية.',
                'address_text' => '١٥ شارع عبد العزيز، وسط البلد، القاهرة',
                'latitude' => 30.049444,
                'longitude' => 31.248611,
                'contact_phone' => '+20223910000',
                'whatsapp_phone' => '+201011112222',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name_ar', 'محل نيل الموبايل — فرع عبد العزيز')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.visibility', 'hidden')
            ->assertJsonPath('data.location.address_text', '١٥ شارع عبد العزيز، وسط البلد، القاهرة');

        $store = Store::where('merchant_id', $merchant->id)->first();
        $this->assertNotNull($store);
        $this->assertEquals('hidden', $store->visibility->value);
        $this->assertEquals('draft', $store->status->value);

        // Onboarding progress updated
        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'store_created' => true,
        ]);
    }

    public function test_cannot_create_store_in_inactive_market(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Cairo Tech',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $inactiveMarket = Market::create([
            'city_id' => 1,
            'name_ar' => 'سوق تجريبي غير مفعل',
            'name_en' => 'Inactive Market Demo',
            'slug' => 'inactive-market-demo',
            'status' => 'inactive',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/merchant/businesses/{$merchant->public_id}/stores", [
                'market_id' => $inactiveMarket->id,
                'name_ar' => 'فرع سوق غير مفعل',
                'address_text' => 'عنوان تجريبي',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['market_id']);
    }

    public function test_merchant_can_request_market_addition_when_market_unlisted(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/merchant/market-requests', [
                'requested_market_name' => 'سوق روكسي للأجهزة',
                'city_name' => 'مصر الجديدة، القاهرة',
                'notes' => 'سوق مشهور في روكسي للأجهزة الإلكترونية.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.requested_market_name', 'سوق روكسي للأجهزة')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('market_addition_requests', [
            'user_id' => $user->id,
            'requested_market_name' => 'سوق روكسي للأجهزة',
            'status' => 'pending',
        ]);
    }
}
