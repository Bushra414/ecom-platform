<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Models\Order;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewPortalsUiRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    public function test_admin_new_ui_pages_are_protected_and_accessible_to_super_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $routes = [
            'admin.work_queue.index',
            'admin.markets.index',
            'admin.catalog_proposals.index',
            'admin.orders.index',
            'admin.refunds.index',
            'admin.settlements.index',
            'admin.settings.index',
        ];

        // 1. Guests receive 404
        foreach ($routes as $route) {
            $this->get(route($route))->assertStatus(404);
        }

        // 2. Super admin can access all pages
        foreach ($routes as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_merchant_new_ui_pages_are_accessible_to_merchant(): void
    {
        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Al-Bustan Shop',
            legalName: 'Al-Bustan Electronics',
            businessType: BusinessType::Retail
        ));

        $routes = [
            'merchant.products.index',
            'merchant.products.create',
            'merchant.inventory.index',
            'merchant.orders.index',
            'merchant.stores.index',
            'merchant.finance.index',
        ];

        // 1. Guests redirected to login
        foreach ($routes as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        // 2. Authenticated merchant can access
        foreach ($routes as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_customer_storefront_new_ui_pages_render_successfully(): void
    {
        // 1. Markets directory
        $this->get(route('markets.index'))->assertOk();

        // 2. Specific market hub
        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        $this->get(route('markets.show', $market->slug))->assertOk();

        // 3. Cart and Checkout
        $this->get(route('cart.index'))->assertOk();
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->get(route('checkout.confirmation', 'ORD-TEST-999'))->assertRedirect(route('login'));

        // 4. Product Show with Store Offers
        $brand = Brand::create(['name' => 'Apple', 'slug' => 'apple']);
        $category = Category::create(['name_ar' => 'هواتف', 'name_en' => 'Phones', 'slug' => 'phones']);
        $product = Product::create([
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_ar' => 'آيفون 15 برو',
            'name_en' => 'iPhone 15 Pro',
            'model' => 'A3102',
            'catalog_status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'gtin' => '195949038234',
            'canonical_sku' => 'IPH15P-256',
            'status' => 'active',
        ]);

        $this->get(route('products.show', $product->public_id))->assertOk();

        // 5. Customer Dashboard, Orders & Settings
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.orders.index'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.addresses.index'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.wishlist.index'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.reviews.index'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.settings.index'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'));

        $order = Order::create([
            'order_number' => 'ORD-UI-1001',
            'customer_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cash_on_delivery',
            'subtotal' => 100.00,
            'shipping_fee' => 25.00,
            'discount_amount' => 0,
            'total_amount' => 125.00,
        ]);

        $this->actingAs($customer)
            ->get(route('checkout.confirmation', $order->public_id))
            ->assertOk();
    }
}
