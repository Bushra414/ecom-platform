<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDuplicateOfferTest extends TestCase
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

    private function createMerchantWithStore(string $merchantName = 'Tarek Telecom'): array
    {
        $user = User::factory()->create(['name' => $merchantName]);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: $merchantName,
            legalName: $merchantName.' Co.',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع '.$merchantName,
            addressText: 'شارع عبد العزيز، العتبة'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        return [$user, $merchant, $store];
    }

    private function createSampleListing(Merchant $merchant, $store, array $overrides = []): Listing
    {
        $category = Category::where('slug', 'smartphones')->firstOrFail();

        $product = Product::create([
            'name_ar' => $overrides['name_ar'] ?? 'آيفون 15 برو 128 جيجا',
            'name_en' => $overrides['name_en'] ?? 'iPhone 15 Pro 128GB',
            'model' => $overrides['model'] ?? 'A2848',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'colors' => [
                ['name' => 'Natural Titanium', 'hex' => '#9A9895'],
                ['name' => 'Black Titanium', 'hex' => '#3C3B37'],
            ],
            'description_ar' => 'هاتف آبل المميز بمعالج A17 برو',
        ]);

        // Attach category attribute (e.g. storage)
        $storageAttr = CategoryAttribute::where('code', 'storage')->first();
        if ($storageAttr) {
            ProductAttributeValue::create([
                'product_id' => $product->id,
                'category_attribute_id' => $storageAttr->id,
                'value_text_ar' => '128 جيجابايت',
                'value_text_en' => '128GB',
            ]);
        }

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'APL-IP15P-128',
            'gtin' => '0195949038291',
            'color_name_ar' => 'تيتانيوم طبيعي',
            'color_name_en' => 'Natural Titanium',
            'color_hex' => '#9A9895',
            'option_signature' => '128gb-natural-titanium',
            'status' => 'active',
        ]);

        return Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => $overrides['price'] ?? 58000.00,
            'compare_at_price' => 62000.00,
            'stock_quantity' => 10,
            'seller_sku' => 'STORE-IP15P-128',
            'condition' => 'new',
            'status' => ListingStatus::Active,
        ]);
    }

    public function test_merchant_can_trigger_duplicate_from_route_and_is_redirected_to_create_page(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createSampleListing($merchant, $store);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/{$listing->public_id}/duplicate");

        $response->assertRedirect("/merchant/products/create?duplicate={$listing->public_id}");
    }

    public function test_duplicate_page_prefills_all_core_fields_categories_colors_and_specs(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createSampleListing($merchant, $store);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/create?duplicate={$listing->public_id}");

        $response->assertStatus(200);

        // Asserts duplication banner exists
        $response->assertSee('Duplicating Existing Offer');
        $response->assertSee('iPhone 15 Pro 128GB');

        // Asserts fields prefilled
        $response->assertSee('value="آيفون 15 برو 128 جيجا"', false);
        $response->assertSee('value="iPhone 15 Pro 128GB"', false);
        $response->assertSee('value="A2848"', false);
        $response->assertSee('value="58000.00"', false);
        $response->assertSee('value="STORE-IP15P-128-COPY"', false);

        // Asserts original GTIN note is shown for reference
        $response->assertSee('0195949038291');

        // Asserts colors prefilled
        $response->assertSee('Natural Titanium');
        $response->assertSee('#9A9895');

        // Asserts dynamic category specs initialized
        $response->assertSee('savedAttributes');
    }

    public function test_merchant_can_modify_duplicated_offer_specs_and_save_as_new_independent_product(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $originalListing = $this->createSampleListing($merchant, $store);
        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $storageAttr = CategoryAttribute::where('code', 'storage')->first();

        // Submit new offer based on duplicated data, changing name, price, and specs to 256GB
        $postData = [
            'name_ar' => 'آيفون 15 برو 256 جيجا',
            'name_en' => 'iPhone 15 Pro 256GB',
            'primary_category_id' => $category->id,
            'model' => 'A2848-256',
            'price' => 64000.00,
            'compare_at_price' => 68000.00,
            'stock_quantity' => 5,
            'condition' => 'new',
            'seller_sku' => 'STORE-IP15P-256',
            'gtin' => '0195949038292', // distinct new barcode
            'colors' => json_encode([
                ['name' => 'Blue Titanium', 'hex' => '#2F3C4D'],
            ]),
            'attributes' => [
                $storageAttr?->id => '256GB',
            ],
            'warranty_type' => 'seller',
            'warranty_months' => 12,
        ];

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post('/merchant/products/create', $postData);

        $response->assertRedirect('/merchant/products');

        // Original listing and product remain unchanged
        $this->assertDatabaseHas('products', [
            'name_ar' => 'آيفون 15 برو 128 جيجا',
        ]);
        $this->assertDatabaseHas('listings', [
            'id' => $originalListing->id,
            'price' => 58000.00,
        ]);

        // New product and listing are successfully created
        $this->assertDatabaseHas('products', [
            'name_ar' => 'آيفون 15 برو 256 جيجا',
            'model' => 'A2848-256',
        ]);
        $this->assertDatabaseHas('listings', [
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'price' => 64000.00,
            'seller_sku' => 'STORE-IP15P-256',
        ]);
    }

    public function test_merchant_cannot_duplicate_another_merchants_offer(): void
    {
        [$user1, $merchant1, $store1] = $this->createMerchantWithStore('Merchant 1');
        [$user2, $merchant2, $store2] = $this->createMerchantWithStore('Merchant 2');

        $listing1 = $this->createSampleListing($merchant1, $store1);

        // Merchant 2 tries to duplicate Merchant 1's listing via duplicate route
        $response = $this->actingAs($user2)
            ->withSession(['active_store_id' => $store2->id])
            ->get("/merchant/products/{$listing1->public_id}/duplicate");

        $response->assertStatus(404);

        // Merchant 2 tries to pass duplicate query parameter directly
        $createResponse = $this->actingAs($user2)
            ->withSession(['active_store_id' => $store2->id])
            ->get("/merchant/products/create?duplicate={$listing1->public_id}");

        $createResponse->assertStatus(200);
        // Ensure no data leaked from merchant 1
        $createResponse->assertDontSee('آيفون 15 برو 128 جيجا');
        $createResponse->assertDontSee('نسخ وتكرار عرض مسبق');
    }

    public function test_index_and_edit_pages_display_duplicate_offer_button(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createSampleListing($merchant, $store);

        // 1. Index page displays Duplicate Offer button
        $indexRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get('/merchant/products');

        $indexRes->assertStatus(200);
        $indexRes->assertSee("/merchant/products/{$listing->public_id}/duplicate");
        $indexRes->assertSee('Duplicate Offer');

        // 2. Edit page displays Duplicate Offer button
        $editRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/{$listing->public_id}/edit");

        $editRes->assertStatus(200);
        $editRes->assertSee("/merchant/products/{$listing->public_id}/duplicate");
        $editRes->assertSee('Duplicate Offer');

        // 3. Arabic locale displays localized label
        $arIndexRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get('/ar/merchant/products');

        $arIndexRes->assertStatus(200);
        $arIndexRes->assertSee('تكرار العرض');
    }
}
