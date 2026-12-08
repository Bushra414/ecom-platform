<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Notifications\SuborderStatusUpdated;
use App\Services\Notifications\FcmService;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    /**
     * @return array{customer: User, merchantOwner: User, order: Order, suborder: Suborder}
     */
    private function createOrderFixture(): array
    {
        $merchantOwner = User::factory()->create();
        $merchantOwner->assignRole('merchant');

        $customer = User::factory()->create(['locale' => 'en']);
        $customer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($merchantOwner, new CreateMerchantData(
            displayName: 'Cairo Gadgets',
            legalName: 'Cairo Gadgets Co',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر القاهرة',
            nameEn: 'Cairo Gadgets Store',
            addressText: 'Tahrir Sq',
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'pending',
            'subtotal' => 1500,
            'shipping_total' => 50,
            'total_amount' => 1550,
            'currency' => 'EGP',
            'shipping_address_snapshot' => [
                'recipient_name' => $customer->name,
                'phone' => '01099999999',
                'street' => '12 Abdel Aziz St',
            ],
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'pending',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 1500,
            'shipping_fee' => 50,
            'total_amount' => 1550,
        ]);

        return compact('customer', 'merchantOwner', 'order', 'suborder');
    }

    public function test_suborder_status_transition_dispatches_database_notification_and_customer_can_manage_inbox(): void
    {
        $fixture = $this->createOrderFixture();
        $customer = $fixture['customer'];
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        app(OrderFulfillmentService::class)->transitionStatus(
            $fixture['suborder'],
            'confirmed',
            $fixture['merchantOwner'],
            'merchant',
            'Confirmed by store'
        );

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $customer->id,
            'type' => SuborderStatusUpdated::class,
        ]);

        Sanctum::actingAs($customer);

        $indexResponse = $this->getJson('/api/v1/customer/notifications');
        $indexResponse->assertOk()
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.type', 'order_status_updated')
            ->assertJsonPath('data.0.order_id', $fixture['order']->public_id)
            ->assertJsonPath('data.0.new_status', 'confirmed')
            ->assertJsonPath('data.0.is_read', false);

        $notificationId = $indexResponse->json('data.0.id');

        // Another customer cannot mark this notification as read
        Sanctum::actingAs($otherCustomer);
        $this->patchJson("/api/v1/customer/notifications/{$notificationId}/read")
            ->assertNotFound();

        // Owner marks notification as read
        Sanctum::actingAs($customer);
        $this->patchJson("/api/v1/customer/notifications/{$notificationId}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('meta.unread_count', 0);

        // Transition again and test mark-all-read
        app(OrderFulfillmentService::class)->transitionStatus(
            $fixture['suborder']->fresh(),
            'out_for_delivery',
            $fixture['merchantOwner'],
            'merchant'
        );

        $this->getJson('/api/v1/customer/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 1);

        $this->postJson('/api/v1/customer/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 0);

        $this->getJson('/api/v1/customer/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 0);

        $this->deleteJson('/api/v1/customer/notifications')
            ->assertOk()
            ->assertJsonPath('data.cleared', true)
            ->assertJsonPath('meta.unread_count', 0);

        $this->getJson('/api/v1/customer/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.unread_count', 0);
    }

    public function test_notification_fake_receives_suborder_status_updated(): void
    {
        Notification::fake();

        $fixture = $this->createOrderFixture();

        app(OrderFulfillmentService::class)->transitionStatus(
            $fixture['suborder'],
            'confirmed',
            $fixture['merchantOwner'],
            'merchant'
        );

        Notification::assertSentTo(
            $fixture['customer'],
            SuborderStatusUpdated::class,
            fn (SuborderStatusUpdated $notification): bool => $notification->oldStatus === 'pending'
                && $notification->newStatus === 'confirmed'
        );
    }

    public function test_fcm_service_sends_high_priority_channel_and_sound_payload(): void
    {
        config([
            'services.firebase.project_id' => 'test-project-id',
        ]);

        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test-project-id/messages/1'], 200),
        ]);

        $fcm = new class extends FcmService
        {
            protected function resolveAccessToken(): ?string
            {
                return 'fake-oauth-token';
            }
        };

        $fcm->sendToTokens(['device-token-123'], [
            'title' => 'Order #ORD-1 confirmed',
            'body' => 'Your shipment was confirmed.',
            'data' => ['order_id' => 'ord-1'],
        ]);

        Http::assertSent(function (Request $request): bool {
            $message = $request->data()['message'] ?? [];

            return ($message['android']['priority'] ?? null) === 'HIGH'
                && ($message['android']['notification']['channel_id'] ?? null) === 'shaabyati_order_updates'
                && ($message['android']['notification']['sound'] ?? null) === 'default'
                && ($message['apns']['headers']['apns-priority'] ?? null) === '10'
                && ($message['apns']['payload']['aps']['sound'] ?? null) === 'default';
        });
    }
}
