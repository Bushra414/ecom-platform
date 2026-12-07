<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Delivery\Services\CustomerDeliveryPricingService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Services\Settings\PlatformSettingsService;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryPricingAndSubsidyTiersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        DeliverySubsidyRule::query()->delete();
    }

    public function test_gross_delivery_cost_and_percentage_subsidy_with_cap_and_half_open_boundaries(): void
    {
        $settings = app(PlatformSettingsService::class);
        $settings->set('delivery.rate_per_km', 11.00);
        $settings->set('delivery.max_weight_kg', 20.00);
        $settings->set('delivery.subsidies_enabled', true);

        DeliverySubsidyRule::create([
            'name_en' => 'Starter Tier',
            'name_ar' => 'الشريحة الأولى',
            'min_order_value' => 0,
            'max_order_value' => 1000,
            'subsidy_type' => 'percentage',
            'subsidy_value' => 25,
            'subsidy_percentage' => 25,
            'max_platform_subsidy' => 30,
            'priority' => 100,
            'is_active' => true,
            'is_legacy_fixed' => false,
        ]);

        DeliverySubsidyRule::create([
            'name_en' => 'Mid Tier',
            'name_ar' => 'الشريحة المتوسطة',
            'min_order_value' => 1000,
            'max_order_value' => 3000,
            'subsidy_type' => 'percentage',
            'subsidy_value' => 50,
            'subsidy_percentage' => 50,
            'max_platform_subsidy' => 60,
            'priority' => 100,
            'is_active' => true,
            'is_legacy_fixed' => false,
        ]);

        DeliverySubsidyRule::create([
            'name_en' => 'VIP Tier',
            'name_ar' => 'الشريحة العليا',
            'min_order_value' => 3000,
            'max_order_value' => null,
            'subsidy_type' => 'percentage',
            'subsidy_value' => 75,
            'subsidy_percentage' => 75,
            'max_platform_subsidy' => 100,
            'priority' => 100,
            'is_active' => true,
            'is_legacy_fixed' => false,
        ]);

        $pricing = app(CustomerDeliveryPricingService::class);

        // 10 km * 11 EGP = 110 EGP; subtotal 500 -> [0, 1000) 25% = 27.50 (< 30 cap)
        $res1 = $pricing->calculateForDistance(10, 500, 2.0);
        $this->assertEquals(110.00, $res1['gross_delivery_cost']);
        $this->assertEquals(27.50, $res1['subsidy_amount']);
        $this->assertEquals(82.50, $res1['customer_delivery_contribution']);
        $this->assertEquals('Starter Tier', $res1['subsidy_tier']['name_en']);
        $this->assertFalse($res1['cap_applied']);

        // Exact boundary 1000 -> [1000, 3000) 50% = 55.00 (< 60 cap)
        $res2 = $pricing->calculateForDistance(10, 1000, 2.0);
        $this->assertEquals('Mid Tier', $res2['subsidy_tier']['name_en']);
        $this->assertEquals(55.00, $res2['subsidy_amount']);
        $this->assertEquals(55.00, $res2['customer_delivery_contribution']);

        // Cap enforcement: 20 km * 11 = 220 EGP; 50% = 110 EGP -> capped at 60 EGP
        $res3 = $pricing->calculateForDistance(20, 1500, 2.0);
        $this->assertEquals(220.00, $res3['gross_delivery_cost']);
        $this->assertEquals(60.00, $res3['subsidy_amount']);
        $this->assertEquals(160.00, $res3['customer_delivery_contribution']);
        $this->assertTrue($res3['cap_applied']);

        // Exact boundary 3000 -> [3000, ∞) 75% = 82.50 (< 100 cap)
        $res4 = $pricing->calculateForDistance(10, 3000, 2.0);
        $this->assertEquals('VIP Tier', $res4['subsidy_tier']['name_en']);
        $this->assertEquals(82.50, $res4['subsidy_amount']);
        $this->assertEquals(27.50, $res4['customer_delivery_contribution']);

        // Zero distance -> 0 gross, 0 subsidy
        $resZero = $pricing->calculateForDistance(0, 1500, 1.0);
        $this->assertEquals(0.00, $resZero['gross_delivery_cost']);
        $this->assertEquals(0.00, $resZero['subsidy_amount']);
        $this->assertEquals(0.00, $resZero['customer_delivery_contribution']);
    }

    public function test_legacy_fixed_rules_are_excluded_and_read_only(): void
    {
        $legacy = DeliverySubsidyRule::create([
            'name_en' => 'Legacy Fixed',
            'name_ar' => 'قاعدة قديمة',
            'min_order_value' => 0,
            'max_order_value' => 5000,
            'subsidy_type' => 'fixed',
            'subsidy_value' => 50,
            'subsidy_percentage' => 0,
            'max_platform_subsidy' => 50,
            'priority' => 1,
            'is_active' => false,
            'is_legacy_fixed' => true,
            'archived_at' => now(),
        ]);

        $pricing = app(CustomerDeliveryPricingService::class);
        $res = $pricing->calculateForDistance(10, 500, 2.0);

        $this->assertEquals(0.00, $res['subsidy_amount']);
        $this->assertTrue($res['missing_tier']);
        $this->assertNull($res['subsidy_tier']);

        $admin = $this->createAdminUser();
        $this->actingAs($admin)
            ->put(route('admin.settings.subsidies.update', $legacy), [
                'name_en' => 'Hacked',
                'name_ar' => 'معدل',
                'min_order_value' => 0,
                'max_order_value' => 1000,
                'subsidy_percentage' => 50,
            ])
            ->assertSessionHasErrors('rule');

        $this->actingAs($admin)
            ->post(route('admin.settings.subsidies.toggle', $legacy))
            ->assertSessionHas('error');
    }

    public function test_admin_tier_validation_and_authorization(): void
    {
        $customer = $this->createCustomerUser();
        $this->actingAs($customer)
            ->post(route('admin.settings.subsidies.store'), [
                'name_en' => 'Blocked',
                'name_ar' => 'ممنوع',
                'min_order_value' => 0,
                'subsidy_percentage' => 10,
            ])
            ->assertNotFound();

        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->post(route('admin.settings.subsidies.store'), [
                'name_en' => 'Tier A',
                'name_ar' => 'أ',
                'min_order_value' => 0,
                'max_order_value' => 1000,
                'subsidy_percentage' => 25,
                'max_platform_subsidy' => 30,
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors();

        // Overlapping [500, 1500) must fail
        $this->actingAs($admin)
            ->post(route('admin.settings.subsidies.store'), [
                'name_en' => 'Overlap',
                'name_ar' => 'متداخل',
                'min_order_value' => 500,
                'max_order_value' => 1500,
                'subsidy_percentage' => 40,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('min_order_value');

        // Adjacent [1000, null) must succeed
        $this->actingAs($admin)
            ->post(route('admin.settings.subsidies.store'), [
                'name_en' => 'Tier B',
                'name_ar' => 'ب',
                'min_order_value' => 1000,
                'max_order_value' => null,
                'subsidy_percentage' => 50,
                'max_platform_subsidy' => 80,
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors();

        // Second unlimited tier must fail
        $this->actingAs($admin)
            ->post(route('admin.settings.subsidies.store'), [
                'name_en' => 'Second Unlimited',
                'name_ar' => 'ثاني غير محدود',
                'min_order_value' => 5000,
                'max_order_value' => null,
                'subsidy_percentage' => 80,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('max_order_value');
    }

    public function test_multi_merchant_checkout_quote_token_and_order_snapshot_immutability(): void
    {
        Notification::fake();

        $tier = DeliverySubsidyRule::create([
            'name_en' => 'Gold 50%',
            'name_ar' => 'الذهبية 50%',
            'min_order_value' => 1000,
            'max_order_value' => null,
            'subsidy_type' => 'percentage',
            'subsidy_value' => 50,
            'subsidy_percentage' => 50,
            'max_platform_subsidy' => 60,
            'priority' => 100,
            'is_active' => true,
            'is_legacy_fixed' => false,
        ]);

        $customer = $this->createCustomerUser();
        $address = $this->createCustomerAddress($customer, 30.0561, 31.2394);
        $listing1 = $this->createMerchantListing('Store One', 750.0, 1.5, 30.0444, 31.2357);
        $listing2 = $this->createMerchantListing('Store Two', 750.0, 1.5, 30.0500, 31.2400);

        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/customer/cart/items', ['listing_id' => $listing1->public_id, 'quantity' => 1])->assertSuccessful();
        $this->postJson('/api/v1/customer/cart/items', ['listing_id' => $listing2->public_id, 'quantity' => 1])->assertSuccessful();

        $quoteResponse = $this->postJson('/api/v1/customer/checkout/quote', [
            'address_id' => $address->id,
        ])
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'quote_token',
                    'merchandise_subtotal',
                    'delivery_distance_km',
                    'delivery_rate_per_km',
                    'gross_delivery_cost',
                    'subsidy_applied',
                    'subsidy_tier',
                    'subsidy_percentage',
                    'subsidy_amount',
                    'customer_delivery_contribution',
                    'total_payable',
                ],
            ]);

        $quoteData = $quoteResponse->json('data');
        $quoteToken = $quoteData['quote_token'];
        $this->assertEquals(1500.0, (float) $quoteData['merchandise_subtotal']);
        $this->assertEquals(50.0, (float) $quoteData['subsidy_percentage']);
        $this->assertLessThanOrEqual(60.0, (float) $quoteData['subsidy_amount']);

        // Invalid/expired quote_token must fail
        $this->postJson('/api/v1/customer/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
            'quote_token' => 'expired-or-fake-token',
        ])->assertStatus(422)->assertJsonValidationErrors(['quote_token']);

        // Valid quote_token places order
        $orderRes = $this->postJson('/api/v1/customer/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
            'quote_token' => $quoteToken,
        ])->assertCreated();

        $order = Order::query()->firstOrFail();
        $this->assertEquals($tier->id, $order->applied_subsidy_rule_id);
        $originalSubsidy = (float) $order->platform_delivery_subsidy;
        $this->assertEquals(50.0, (float) $order->delivery_pricing_snapshot_json['subsidy_percentage']);

        // Mutating tier afterward must NOT affect historical order
        $tier->update(['subsidy_percentage' => 10, 'subsidy_value' => 10, 'max_platform_subsidy' => 5]);
        $orderShow = $this->getJson('/api/v1/customer/orders/'.$order->public_id)
            ->assertOk()
            ->assertJsonPath('data.subsidy_percentage', 50);

        $this->assertEquals($originalSubsidy, (float) $orderShow->json('data.platform_delivery_subsidy'));

        // Referenced tier cannot be deleted
        $admin = $this->createAdminUser();
        $this->actingAs($admin)
            ->delete(route('admin.settings.subsidies.destroy', $tier))
            ->assertSessionHas('error');

        // Finance overview renders Delivery Subsidy Budget Monitor
        $this->actingAs($admin)
            ->get(route('admin.finance.overview'))
            ->assertOk()
            ->assertSee('Delivery Subsidy Budget Monitor')
            ->assertSee('Gold 50%');
    }

    public function test_over_weight_blocks_courier_checkout(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createCustomerAddress($customer, 30.0561, 31.2394);
        $heavyListing = $this->createMerchantListing('Heavy Store', 500.0, 25.0, 30.0444, 31.2357);

        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/customer/cart/items', ['listing_id' => $heavyListing->public_id, 'quantity' => 1])->assertSuccessful();

        $this->postJson('/api/v1/customer/checkout/quote', [
            'address_id' => $address->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.weight_eligible', false);

        $this->postJson('/api/v1/customer/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
        ])->assertStatus(422)->assertJsonValidationErrors(['weight']);
    }

    private function createAdminUser(): User
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin-'.uniqid().'@shaabyati.test',
            'phone' => '010'.random_int(10000000, 99999999),
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $user->assignRole('admin');

        return $user;
    }

    private function createCustomerUser(): User
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'customer-'.uniqid().'@shaabyati.test',
            'phone' => '011'.random_int(10000000, 99999999),
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $user->assignRole('customer');

        return $user;
    }

    private function createCustomerAddress(User $customer, float $lat, float $lng): CustomerAddress
    {
        $gov = Governorate::query()->firstOrFail();
        $city = City::query()->where('governorate_id', $gov->id)->firstOrFail();

        return CustomerAddress::create([
            'user_id' => $customer->id,
            'title' => 'Home',
            'recipient_name' => $customer->name,
            'phone' => $customer->phone,
            'governorate_id' => $gov->id,
            'city_id' => $city->id,
            'street_address' => '12 Tahrir St',
            'latitude' => $lat,
            'longitude' => $lng,
            'is_default' => true,
        ]);
    }

    private function createMerchantListing(string $storeName, float $price, float $weightKg, float $lat, float $lng): Listing
    {
        $merchantUser = User::create([
            'name' => $storeName.' Owner',
            'email' => 'merchant-'.uniqid().'@shaabyati.test',
            'phone' => '012'.random_int(10000000, 99999999),
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        $merchantUser->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: $storeName.' Co',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: $storeName,
            nameEn: $storeName,
            governorateId: $market->governorate_id,
            cityId: $market->city_id,
            latitude: $lat,
            longitude: $lng,
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::query()->firstOrFail();
        $brand = Brand::query()->firstOrFail();

        $product = Product::create([
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => 'منتج '.$storeName,
            'name_en' => 'Product '.$storeName,
            'slug' => 'product-'.uniqid(),
            'catalog_status' => CatalogStatus::Active,
            'weight_kg' => $weightKg,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SKU-'.uniqid(),
            'option_signature' => 'Standard',
            'status' => 'active',
        ]);

        return Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $variant->id,
            'price' => $price,
            'stock_quantity' => 10,
            'condition' => 'new',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
            'published_at' => now(),
        ]);
    }
}
