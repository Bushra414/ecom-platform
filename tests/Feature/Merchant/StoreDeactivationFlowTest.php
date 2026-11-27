<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreDeactivationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    private function createMerchantWithStore(string $merchantName = 'Adham Electronics', string $storeName = 'متجر أدهم الرئيسي'): array
    {
        $user = User::factory()->create(['name' => $merchantName]);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: $merchantName,
            legalName: $merchantName.' LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: $storeName,
            addressText: 'شارع عبد العزيز، العتبة'
        ));
        $store->update([
            'verification_status' => StoreVerificationStatus::Verified,
            'status' => StoreStatus::Active,
            'visibility' => 'public',
        ]);

        return [$user, $merchant, $store];
    }

    private function createListing(Store $store, ListingStatus $status = ListingStatus::Active, int $stock = 10, float $price = 15000.00): Listing
    {
        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف شاومي ريدمي نوت 13',
            'name_en' => 'Xiaomi Redmi Note 13',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'XIAOMI-RN13-'.uniqid(),
            'option_signature' => '128gb-black-'.uniqid(),
            'color_name_ar' => 'أسود ليلي',
            'color_name_en' => 'Midnight Black',
            'color_hex' => '#1A1A1A',
            'status' => 'active',
        ]);

        return Listing::create([
            'merchant_id' => $store->merchant_id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'SKU-TEST-'.uniqid(),
            'price' => $price,
            'stock_quantity' => $stock,
            'condition' => ProductCondition::New,
            'status' => $status,
            'visibility' => $status === ListingStatus::Active ? ListingVisibility::Public : ListingVisibility::Hidden,
        ]);
    }

    public function test_merchant_can_deactivate_store_and_cascades_active_products_to_paused_in_single_batch(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        // Create 2 active listings, 1 draft, 1 pending review
        $active1 = $this->createListing($store, ListingStatus::Active);
        $active2 = $this->createListing($store, ListingStatus::Active);
        $draft = $this->createListing($store, ListingStatus::Draft);
        $pending = $this->createListing($store, ListingStatus::PendingReview);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post("/merchant/stores/{$store->public_id}/deactivate");

        $response->assertSessionHas('success');

        $store->refresh();
        $this->assertEquals(StoreStatus::Inactive, $store->status);
        $this->assertEquals(StoreVisibility::Hidden, $store->visibility);

        // Active listings must become Paused and Hidden
        $active1->refresh();
        $active2->refresh();
        $this->assertEquals(ListingStatus::Paused, $active1->status);
        $this->assertEquals(ListingVisibility::Hidden, $active1->visibility);
        $this->assertEquals(ListingStatus::Paused, $active2->status);
        $this->assertEquals(ListingVisibility::Hidden, $active2->visibility);

        // Draft and Pending listings must preserve their original status
        $draft->refresh();
        $pending->refresh();
        $this->assertEquals(ListingStatus::Draft, $draft->status);
        $this->assertEquals(ListingStatus::PendingReview, $pending->status);
    }

    public function test_deactivating_store_preserves_product_attributes_stock_and_pricing(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $listing = $this->createListing($store, ListingStatus::Active, stock: 42, price: 18500.50);
        $originalSku = $listing->seller_sku;
        $originalVariantId = $listing->product_variant_id;

        $this->actingAs($user)->post("/merchant/stores/{$store->public_id}/deactivate");

        $listing->refresh();
        $this->assertEquals(ListingStatus::Paused, $listing->status);
        $this->assertEquals(42, $listing->stock_quantity);
        $this->assertEquals(18500.50, (float) $listing->price);
        $this->assertEquals($originalSku, $listing->seller_sku);
        $this->assertEquals($originalVariantId, $listing->product_variant_id);
    }

    public function test_paused_products_do_not_appear_on_storefront_or_offers(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createListing($store, ListingStatus::Active);
        $product = $listing->variant->product;

        // Storefront initially displays the offer
        $response = $this->get("/products/{$product->public_id}");
        $response->assertStatus(200);
        $response->assertSee(number_format($listing->price, 2));

        // Merchant deactivates the store
        $this->actingAs($user)->post("/merchant/stores/{$store->public_id}/deactivate");

        // The product page must no longer list the paused offer in buy box
        $responseAfter = $this->get("/products/{$product->public_id}");
        $responseAfter->assertStatus(200);
        $this->assertFalse(
            $responseAfter->original->getData()['offers']->contains('id', $listing->id)
        );

        // The store profile page marks the store as temporarily inactive with 0 active listings
        $storeResponse = $this->get("/stores/{$store->slug}");
        $storeResponse->assertStatus(200);
        $this->assertEquals(0, $storeResponse->original->getData()['listings']->total());
    }

    public function test_reactivating_store_does_not_blindly_reactivate_products(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $listing1 = $this->createListing($store, ListingStatus::Active);
        $listing2 = $this->createListing($store, ListingStatus::Active);

        // Deactivate first
        $this->actingAs($user)->post("/merchant/stores/{$store->public_id}/deactivate");
        $this->assertEquals(ListingStatus::Paused, $listing1->fresh()->status);
        $this->assertEquals(ListingStatus::Paused, $listing2->fresh()->status);

        // Reactivate store
        $response = $this->actingAs($user)->post("/merchant/stores/{$store->public_id}/activate");

        // Asserts redirect to product inventory review with guidance
        $response->assertRedirect('/merchant/products?status=paused&reactivated=1&store_id='.$store->id);
        $response->assertSessionHas('success');

        $store->refresh();
        $this->assertEquals(StoreStatus::Active, $store->status);
        $this->assertEquals(StoreVisibility::Public, $store->visibility);

        // Crucial Option C Rule: listings must STILL be Paused for merchant review
        $this->assertEquals(ListingStatus::Paused, $listing1->fresh()->status);
        $this->assertEquals(ListingStatus::Paused, $listing2->fresh()->status);
    }

    public function test_merchant_can_selectively_activate_paused_product_when_store_is_active(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createListing($store, ListingStatus::Paused);

        // Toggle status from Paused to Active
        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post("/merchant/products/{$listing->public_id}/toggle-status");

        $response->assertSessionHas('success');
        $listing->refresh();
        $this->assertEquals(ListingStatus::Active, $listing->status);
        $this->assertEquals(ListingVisibility::Public, $listing->visibility);

        // Toggle status back from Active to Paused
        $response2 = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post("/merchant/products/{$listing->public_id}/toggle-status");

        $response2->assertSessionHas('success');
        $listing->refresh();
        $this->assertEquals(ListingStatus::Paused, $listing->status);
        $this->assertEquals(ListingVisibility::Hidden, $listing->visibility);
    }

    public function test_cannot_activate_product_if_parent_store_is_inactive(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $store->update(['status' => StoreStatus::Inactive, 'visibility' => 'hidden']);

        $listing = $this->createListing($store, ListingStatus::Paused);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post("/merchant/products/{$listing->public_id}/toggle-status");

        $response->assertSessionHas('error');

        $listing->refresh();
        // Listing must remain Paused because store is Inactive
        $this->assertEquals(ListingStatus::Paused, $listing->status);
    }
}
