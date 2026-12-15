<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantPhase3ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function createMerchantStore(): array
    {
        $user = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Cairo Tech Store',
            legalName: 'Cairo Tech LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع القاهرة للتقنية',
            'name_en' => 'Cairo Tech Branch',
            'slug' => 'cairo-tech-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        return [$user, $merchant, $store];
    }

    private function createCategoryWithAttributes(): Category
    {
        $category = Category::create([
            'name_ar' => 'هواتف ذكية',
            'name_en' => 'Smartphones',
            'slug' => 'smartphones-'.uniqid(),
            'is_active' => true,
            'is_assignable' => true,
            'is_nav_visible' => true,
        ]);

        CategoryAttribute::create([
            'category_id' => $category->id,
            'code' => 'storage_gb',
            'name_ar' => 'السعة التخزينية',
            'name_en' => 'Storage',
            'type' => AttributeInputType::Select,
            'is_required' => true,
            'requirement_level' => 'required',
            'spec_group' => 'hardware',
            'options_json' => [
                ['value' => '128GB', 'label_ar' => '128 جيجابايت', 'label_en' => '128GB'],
                ['value' => '256GB', 'label_ar' => '256 جيجابايت', 'label_en' => '256GB'],
            ],
        ]);

        return $category;
    }

    public function test_merchant_can_search_catalog_fetch_dynamic_attributes_and_propose_product(): void
    {
        [$user, $merchant, $store] = $this->createMerchantStore();
        $category = $this->createCategoryWithAttributes();
        $brand = Brand::create(['name' => 'Samsung', 'slug' => 'samsung-'.uniqid()]);

        $existing = Product::create([
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_ar' => 'سامسونج جالاكسي A55',
            'name_en' => 'Samsung Galaxy A55',
            'model' => 'SM-A556',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $existing->id,
            'option_signature' => '128GB-Black',
            'gtin' => '8806095512345',
            'canonical_sku' => 'SAM-A55-128',
            'status' => 'active',
        ]);

        Sanctum::actingAs($user);

        // 1. Catalog search returns variant integer ID for claiming
        $this->getJson('/api/v1/merchant/catalog/search?q=8806095512345')
            ->assertOk()
            ->assertJsonPath('data.0.variants.0.id', $variant->id)
            ->assertJsonPath('data.0.variants.0.option_signature', '128GB-Black');

        // 2. Dynamic category attributes
        $attr = CategoryAttribute::where('category_id', $category->id)->firstOrFail();
        $this->getJson("/api/v1/merchant/categories/{$category->id}/attributes")
            ->assertOk()
            ->assertJsonPath('data.groups.0.attributes.0.code', 'storage_gb');

        // 3. Propose new product with dynamic attributes
        $this->postJson("/api/v1/merchant/businesses/{$merchant->public_id}/catalog/proposals", [
            'name_ar' => 'هاتف شعبياتي برو',
            'name_en' => 'Shaabyati Pro Phone',
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'SHB-100',
            'attributes' => [
                (string) $attr->id => '256GB',
            ],
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.name_en', 'Shaabyati Pro Phone')
            ->assertJsonCount(1, 'data.variants');

        // 4. List proposals
        $this->getJson("/api/v1/merchant/businesses/{$merchant->public_id}/catalog/proposals")
            ->assertOk()
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.product.name_en', 'Shaabyati Pro Phone');
    }

    public function test_merchant_listing_actions_media_and_tenant_isolation(): void
    {
        Storage::fake('public');

        [$user, $merchant, $store] = $this->createMerchantStore();
        [$otherUser] = $this->createMerchantStore();

        $category = $this->createCategoryWithAttributes();
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'منتج تجريبي',
            'name_en' => 'Demo Product',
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
            'title' => 'Demo Listing',
            'price' => 1500,
            'condition' => 'new',
            'stock_quantity' => 4,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        Sanctum::actingAs($user);

        // Toggle active -> paused -> active
        $this->postJson("/api/v1/merchant/listings/{$listing->public_id}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.status', 'paused');

        // Duplicate as draft
        $this->postJson("/api/v1/merchant/listings/{$listing->public_id}/duplicate")
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'draft');

        // Upload & delete media (1x1 valid PNG without requiring GD extension)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $uploadResponse = $this->post("/api/v1/merchant/listings/{$listing->public_id}/media", [
            'images' => [UploadedFile::fake()->createWithContent('phone.png', $pngBytes)],
        ])->assertStatus(201);

        $mediaId = $uploadResponse->json('data.media.0.id');
        $this->assertNotNull($mediaId);

        $this->deleteJson("/api/v1/merchant/listings/{$listing->public_id}/media/{$mediaId}")
            ->assertOk()
            ->assertJsonCount(0, 'data.media');

        // Cross-merchant isolation
        Sanctum::actingAs($otherUser);
        $this->postJson("/api/v1/merchant/listings/{$listing->public_id}/toggle-status")
            ->assertStatus(403);
        $this->deleteJson("/api/v1/merchant/listings/{$listing->public_id}")
            ->assertStatus(403);

        // Owner can soft-delete listing
        Sanctum::actingAs($user);
        $this->deleteJson("/api/v1/merchant/listings/{$listing->public_id}")
            ->assertOk();
        $this->assertSoftDeleted('listings', ['id' => $listing->id]);
    }

    public function test_audited_inventory_adjustments_and_negative_stock_guard(): void
    {
        [$user, $merchant, $store] = $this->createMerchantStore();
        [$otherUser] = $this->createMerchantStore();

        $category = $this->createCategoryWithAttributes();
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'سماعة',
            'name_en' => 'Headphones',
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
            'title' => 'Headphones Listing',
            'price' => 500,
            'condition' => 'new',
            'stock_quantity' => 3,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        Sanctum::actingAs($user);

        // Overview shows low_stock = 1 (<= 5)
        $this->getJson("/api/v1/merchant/stores/{$store->public_id}/inventory")
            ->assertOk()
            ->assertJsonPath('data.summary.low_stock', 1)
            ->assertJsonPath('data.items.0.available_stock', 3);

        // Restock +7 => 10
        $this->postJson("/api/v1/merchant/inventory/{$listing->public_id}/adjust", [
            'change_type' => 'restock',
            'quantity_delta' => 7,
            'reason' => 'New supplier batch received',
        ])
            ->assertOk()
            ->assertJsonPath('data.available_stock', 10)
            ->assertJsonPath('data.movement.quantity_before', 3)
            ->assertJsonPath('data.movement.quantity_after', 10);

        // Damaged 20 => blocked (negative stock)
        $this->postJson("/api/v1/merchant/inventory/{$listing->public_id}/adjust", [
            'change_type' => 'damaged',
            'quantity_delta' => 20,
            'reason' => 'Damaged in warehouse',
        ])->assertStatus(422);

        // Movement history recorded
        $this->getJson("/api/v1/merchant/inventory/{$listing->public_id}/movements")
            ->assertOk()
            ->assertJsonPath('data.0.change_type', 'restock')
            ->assertJsonPath('data.0.quantity_delta', 7);

        // Cross-merchant isolation
        Sanctum::actingAs($otherUser);
        $this->postJson("/api/v1/merchant/inventory/{$listing->public_id}/adjust", [
            'change_type' => 'restock',
            'quantity_delta' => 5,
            'reason' => 'Unauthorized',
        ])->assertStatus(403);
    }

    public function test_merchant_promo_discounts_crud_and_customer_home_surfacing(): void
    {
        [$user, $merchant, $store] = $this->createMerchantStore();
        [$otherUser, , $otherStore] = $this->createMerchantStore();

        $category = $this->createCategoryWithAttributes();
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'لابتوب',
            'name_en' => 'Laptop',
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
            'title' => 'Pro Laptop',
            'price' => 20000,
            'condition' => 'new',
            'stock_quantity' => 8,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $otherListing = Listing::create([
            'store_id' => $otherStore->id,
            'merchant_id' => $otherStore->merchant_id,
            'product_variant_id' => $variant->id,
            'title' => 'Other Store Laptop',
            'price' => 21000,
            'condition' => 'new',
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        Sanctum::actingAs($user);

        // Reject cross-store listing IDs
        $this->postJson("/api/v1/merchant/stores/{$store->public_id}/discounts", [
            'title' => 'Weekend Flash Promo',
            'discount_percentage' => 15,
            'listing_ids' => [$otherListing->public_id],
        ])->assertStatus(422);

        // Create promo on own store listing
        $createRes = $this->postJson("/api/v1/merchant/stores/{$store->public_id}/discounts", [
            'title' => 'Weekend Flash Promo',
            'discount_percentage' => 15,
            'listing_ids' => [$listing->public_id],
        ])->assertStatus(201);

        $discountId = $createRes->json('data.id');
        $this->assertNotNull($discountId);

        // Customer home feed surfaces the active merchant promo banner & discounted product
        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonFragment(['target_type' => 'store', 'target_slug' => $store->slug])
            ->assertJsonFragment(['discount_percentage' => 15]);

        // Toggle off & delete
        $this->postJson("/api/v1/merchant/discounts/{$discountId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/v1/merchant/discounts/{$discountId}")
            ->assertOk();
    }
}
