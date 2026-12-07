<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAndListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
    }

    public function test_merchant_can_search_canonical_catalog(): void
    {
        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Galaxy Store Merchant',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر جلاكسي',
            nameEn: 'Galaxy Store',
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('model', 'SM-A556E'))->firstOrFail();
        Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 18500,
            'stock_quantity' => 5,
            'condition' => 'new',
            'status' => 'active',
            'visibility' => ListingVisibility::Public,
        ]);

        $response = $this->getJson('/api/v1/catalog/search?q=Galaxy');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.model', 'SM-A556E');

        // Search by barcode / GTIN
        $barcodeResponse = $this->getJson('/api/v1/catalog/search?q=8806095384123');
        $barcodeResponse->assertStatus(200)
            ->assertJsonPath('data.0.model', 'SM-A556E');
    }

    public function test_merchant_can_create_listing_for_canonical_variant(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Delta Store',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'دلتا ستور عبد العزيز',
            addressText: '١٢ شارع عبد العزيز'
        ));

        $variant = ProductVariant::firstOrFail();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/merchant/stores/{$store->public_id}/listings", [
                'product_variant_id' => $variant->id,
                'price' => 17999.00,
                'compare_at_price' => 18999.00,
                'condition' => 'new',
                'stock_quantity' => 10,
                'seller_sku' => 'DELTA-A55-01',
                'warranty_type' => 'seller',
                'warranty_months' => 12,
                'submit_for_review' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.price', '17999.0000')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.visibility', 'public')
            ->assertJsonPath('data.warranty.type', 'seller')
            ->assertJsonPath('data.warranty.months', 12);

        $this->assertDatabaseHas('listings', [
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'status' => 'active',
            'visibility' => 'public',
        ]);

        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'first_listing_submitted' => true,
        ]);
    }

    public function test_merchant_can_propose_new_product_when_not_in_catalog(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Delta Store',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $category = Category::where('slug', 'kitchen-appliances')->first()
            ?? Category::where('is_assignable', true)->firstOrFail();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/merchant/businesses/{$merchant->public_id}/catalog/proposals", [
                'name_ar' => 'خلاط تورنيدو 1.5 لتر 500 وات مع مطحنة',
                'name_en' => 'Tornado Blender 1.5L 500W',
                'primary_category_id' => $category->id,
                'model' => 'MX-500',
                'description_ar' => 'خلاط منزلي سريع وعملي مزود بشفرات من الفولاذ المقاوم للصدأ.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name_ar', 'خلاط تورنيدو 1.5 لتر 500 وات مع مطحنة')
            ->assertJsonPath('data.catalog_status', 'provisional');

        $proposedProduct = Product::where('model', 'MX-500')->first();
        $this->assertNotNull($proposedProduct);
        $this->assertEquals('provisional', $proposedProduct->catalog_status->value);

        // Product match request created
        $this->assertDatabaseHas('product_match_requests', [
            'merchant_id' => $merchant->id,
            'source_product_id' => $proposedProduct->id,
            'status' => 'pending',
        ]);
    }
}
