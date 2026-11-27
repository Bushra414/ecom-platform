<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Marketing\Models\MerchantDiscount;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantDiscountTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Store $store;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        $this->merchantUser = User::factory()->create([
            'phone' => '+201011223344',
            'phone_verified_at' => now(),
        ]);
        $this->merchantUser->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($this->merchantUser, new CreateMerchantData(
            displayName: 'Discount Hub',
            legalName: 'Discount Hub LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $market = Market::first();
        $storeType = StoreType::first();

        $this->store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'discount-hub-store',
            'name_ar' => 'متجر التخفيضات',
            'name_en' => 'Discount Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $category = Category::whereNotNull('parent_id')->first() ?? Category::first();
        $brand = Brand::first();

        $product = Product::create([
            'public_id' => (string) Str::ulid(),
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => 'هاتف ذكي للاختبار',
            'name_en' => 'Test Smartphone',
            'slug' => 'test-smartphone-disc',
        ]);

        $variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product->id,
            'sku' => 'TEST-DISC-SKU',
        ]);

        $this->listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'store_id' => $this->store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'SELLER-SKU-1',
            'price' => 1000.00,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'stock_quantity' => 10,
        ]);
    }

    public function test_merchant_can_create_discount(): void
    {
        $this->actingAs($this->merchantUser);

        $response = $this->post(route('merchant.discounts.store'), [
            'title_ar' => 'عرض الصيف',
            'title_en' => 'Summer Sale',
            'discount_percentage' => 20,
            'is_active' => '1',
            'listing_ids' => [$this->listing->id],
        ]);

        $response->assertRedirect(route('merchant.discounts.index'));
        $this->assertDatabaseHas('merchant_discounts', [
            'store_id' => $this->store->id,
            'discount_percentage' => 20,
        ]);
    }

    public function test_effective_price_reflects_discount(): void
    {
        $discount = MerchantDiscount::create([
            'merchant_id' => $this->store->merchant_id,
            'store_id' => $this->store->id,
            'public_id' => (string) Str::ulid(),
            'title_ar' => 'خصم 25%',
            'title_en' => '25% Discount',
            'discount_percentage' => 25,
            'is_active' => true,
        ]);

        $discount->listings()->attach($this->listing->id);

        $this->listing->refresh();
        $this->assertEquals(25.0, $this->listing->discount_percentage);
        $this->assertEquals(750.00, $this->listing->effective_price);
    }
}
