<?php

namespace Tests\Feature\Api;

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
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiTest extends TestCase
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

    /**
     * @return array{store: Store, product: Product, variant: ProductVariant, listing: Listing}
     */
    private function createMobileFixture(): array
    {
        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Mobile Tech Store',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::first();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل التكنولوجيا للموبايل',
            nameEn: 'Mobile Tech Shop',
            description: 'Top electronics shop',
            contactPhone: '+201011112222',
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::whereNotNull('parent_id')->first() ?? Category::first();

        $product = Product::create([
            'name_ar' => 'هاتف محمول تجريبي',
            'name_en' => 'Test Mobile Phone',
            'slug' => 'test-mobile-phone-pro',
            'model' => 'TMP-2026',
            'description_ar' => 'مواصفات الهاتف المحمول',
            'description_en' => 'Mobile phone specifications',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TMP-PRO-BLACK-128',
            'barcode' => '6221234567890',
        ]);

        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 15000.00,
            'stock_quantity' => 10,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        return [
            'store' => $store,
            'product' => $product,
            'variant' => $variant,
            'listing' => $listing,
        ];
    }

    public function test_mobile_home_feed_endpoint(): void
    {
        $this->createMobileFixture();

        $response = $this->getJson(route('api.v1.home'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'banners',
                    'districts',
                    'categories',
                    'featured_products',
                    'brands',
                ],
                'message',
            ]);

        $this->assertNotEmpty($response->json('data.districts'));
        $this->assertNotEmpty($response->json('data.categories'));
    }

    public function test_mobile_catalog_suggestions_endpoint(): void
    {
        $fixture = $this->createMobileFixture();

        $response = $this->getJson(route('api.v1.catalog.suggestions', ['q' => 'Mobile']));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'products',
                    'categories',
                    'brands',
                ],
                'message',
            ]);
    }

    public function test_mobile_product_detail_endpoint_success(): void
    {
        $fixture = $this->createMobileFixture();

        $response = $this->getJson(route('api.v1.products.show', ['slug' => $fixture['product']->slug]));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'slug',
                    'name_ar',
                    'name_en',
                    'model',
                    'brand',
                    'category',
                    'gallery',
                    'lowest_price',
                    'offers_count',
                    'offers' => [
                        '*' => [
                            'listing_id',
                            'price',
                            'stock_quantity',
                            'is_buy_box',
                            'store' => [
                                'id',
                                'name',
                                'slug',
                                'logo_url',
                            ],
                        ],
                    ],
                ],
                'message',
            ]);

        $this->assertEquals(15000.00, $response->json('data.lowest_price'));
        $this->assertEquals(1, $response->json('data.offers_count'));
    }

    public function test_mobile_product_detail_returns_404_for_unknown_slug(): void
    {
        $response = $this->getJson(route('api.v1.products.show', ['slug' => 'non-existent-product']));

        $response->assertStatus(404);
    }

    public function test_mobile_public_store_profile_endpoint(): void
    {
        $fixture = $this->createMobileFixture();

        $response = $this->getJson(route('api.v1.stores.public', ['slug' => $fixture['store']->slug]));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'store' => [
                        'id',
                        'name',
                        'slug',
                        'district',
                    ],
                    'listings_count',
                    'listings',
                ],
                'message',
            ]);

        $this->assertEquals(1, $response->json('data.listings_count'));
    }
}
