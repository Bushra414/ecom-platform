<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Negotiations\Enums\NegotiationStatus;
use App\Modules\Negotiations\Events\NegotiationMessageSent;
use App\Modules\Negotiations\Events\NegotiationUpdated;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantNegotiationBroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function seedNegotiation(): array
    {
        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Nile Tech',
            legalName: 'Nile Tech LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع النيل',
            'name_en' => 'Nile Branch',
            'slug' => 'nile-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::create([
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'slug' => 'elec-'.uniqid(),
            'is_active' => true,
            'is_assignable' => true,
        ]);
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'سماعة',
            'name_en' => 'Headset',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => 'standard',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $variant->id,
            'price' => 1000,
            'condition' => 'new',
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 1000,
            'shipping_fee' => 30,
            'total_amount' => 1030,
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'pending',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 1000,
            'shipping_fee' => 30,
            'total_amount' => 1030,
        ]);

        $negotiation = Negotiation::create([
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'listing_id' => $listing->id,
            'product_id' => $product->id,
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'status' => NegotiationStatus::Pending,
            'last_offer_by' => 'customer',
            'quantity' => 1,
            'original_unit_price' => 1000,
            'proposed_unit_price' => 900,
            'expires_at' => now()->addHours(48),
        ]);

        return [$merchantUser, $customer, $merchant, $negotiation];
    }

    public function test_broadcasting_config_and_private_channel_authorization(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => '12345',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
        [$merchantUser, $customer, $merchant, $negotiation] = $this->seedNegotiation();
        $outsider = User::factory()->create();

        // Broadcasting config endpoint
        Sanctum::actingAs($merchantUser);
        $this->getJson('/api/v1/broadcasting/config')
            ->assertOk()
            ->assertJsonStructure(['data' => ['key', 'port', 'scheme']]);

        // Owning merchant authorized on negotiation & merchant inbox channels
        $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-negotiations.{$negotiation->public_id}",
        ])->assertOk();

        $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-merchant.{$merchant->public_id}.negotiations",
        ])->assertOk();

        // Owning customer authorized on negotiation channel
        Sanctum::actingAs($customer);
        $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-negotiations.{$negotiation->public_id}",
        ])->assertOk();

        // Outsider denied (403)
        Sanctum::actingAs($outsider);
        $this->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-negotiations.{$negotiation->public_id}",
        ])->assertStatus(403);
    }

    public function test_negotiation_actions_dispatch_broadcast_events(): void
    {
        [$merchantUser, , , $negotiation] = $this->seedNegotiation();
        Sanctum::actingAs($merchantUser);

        Event::fake([NegotiationMessageSent::class, NegotiationUpdated::class]);

        $this->postJson("/api/v1/merchant/negotiations/{$negotiation->public_id}/messages", [
            'body' => 'We can meet at 950 EGP',
        ])->assertStatus(201);

        Event::assertDispatched(NegotiationMessageSent::class);
        Event::assertDispatched(NegotiationUpdated::class);

        $this->postJson("/api/v1/merchant/negotiations/{$negotiation->public_id}/offers", [
            'offered_unit_price' => 950,
        ])->assertOk();

        Event::assertDispatched(NegotiationUpdated::class);
    }
}
