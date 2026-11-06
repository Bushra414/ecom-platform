<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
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

class ProductColorsAutoGenerationTest extends TestCase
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

    private function createMerchantWithStore(string $merchantName = 'Demo Merchant', string $storeName = 'فرع شارع عبد العزيز'): array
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
            addressText: 'شارع عبد العزيز، وسط البلد'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        return [$user, $merchant, $store];
    }

    public function test_product_colors_engine_script_and_live_swatches_are_rendered_on_merchant_pages(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف اختبار الألوان التلقائية',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'created_by' => $user->id,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'TEST-AUTO-COLOR',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 50000.00,
            'stock_quantity' => 15,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // 1. Check Create Page
        $createRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get('/merchant/products/create');

        $createRes->assertStatus(200);
        $createRes->assertSee('product-color-engine.js');
        $createRes->assertSee('onColorNameInput');
        $createRes->assertSee('newColorHex');
        $createRes->assertSee('searchColorPizza');
        $createRes->assertSee('colorPizzaSuggestions');
        $createRes->assertDontSee('thecolorapi.com');
        $createRes->assertDontSee('color.pizza:');

        // 2. Check Edit Page
        $editRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/{$listing->public_id}/edit");

        $editRes->assertStatus(200);
        $editRes->assertSee('product-color-engine.js');
        $editRes->assertSee('onColorNameInput');
        $editRes->assertSee('newColorHex');
        $editRes->assertSee('searchColorPizza');
        $editRes->assertSee('colorPizzaSuggestions');
        $editRes->assertDontSee('thecolorapi.com');
        $editRes->assertDontSee('color.pizza:');
    }

    public function test_merchant_can_save_auto_generated_arabic_and_english_colors(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'سامسونج جالاكسي S24 ألترا',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'created_by' => $user->id,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SAM-S24U-TEST',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 55000.00,
            'stock_quantity' => 20,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Submit colors that include generated/matched Arabic & English colors
        $generatedColors = [
            ['name' => 'وردي', 'hex' => '#F472B6'],
            ['name' => 'Rose Gold', 'hex' => '#B76E79'],
            ['name' => 'سماوي ثلجي', 'hex' => '#A0C4E2'],
            ['name' => 'Navy Blue', 'hex' => '#0F172A'],
            ['name' => 'Cosmic Gold', 'hex' => '#E89725'],
        ];

        $updateData = [
            'store_id' => $store->id,
            'name_ar' => 'سامسونج جالاكسي S24 ألترا بألوان حية',
            'price' => 54000.00,
            'stock_quantity' => 18,
            'condition' => 'new',
            'colors' => json_encode($generatedColors),
        ];

        $res = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->put("/merchant/products/{$listing->public_id}", $updateData);

        $res->assertSessionHasNoErrors();
        $res->assertRedirect('/merchant/products');

        $product->refresh();
        $this->assertIsArray($product->colors);
        $this->assertCount(5, $product->colors);
        $this->assertEquals('وردي', $product->colors[0]['name']);
        $this->assertEquals('#F472B6', $product->colors[0]['hex']);
        $this->assertEquals('Rose Gold', $product->colors[1]['name']);
        $this->assertEquals('#B76E79', $product->colors[1]['hex']);

        // Check that variant has primary color synced
        $variant->refresh();
        $this->assertEquals('وردي', $variant->color_name_ar);
        $this->assertEquals('#F472B6', $variant->color_hex);

        // Edit page restores all 5 visual swatches
        $editRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/{$listing->public_id}/edit");

        $editRes->assertStatus(200);
        $editRes->assertSee('#F472B6');
        $editRes->assertSee('#B76E79');
        $editRes->assertSee('#A0C4E2');
        $editRes->assertSee('#0F172A');
        $editRes->assertSee('#E89725');
    }

    public function test_storefront_displays_product_colors_from_json(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف عرض المتجر بالألوان',
            'slug' => 'storefront-color-test-phone',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'colors' => [
                ['name' => 'Soft Pink', 'hex' => '#F472B6'],
                ['name' => 'Ice Blue', 'hex' => '#A0C4E2'],
            ],
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'TEST-STORE-SWATCH',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);
        Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 30000.00,
            'stock_quantity' => 5,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        $storeRes = $this->get("/products/{$product->public_id}");
        $storeRes->assertStatus(200);
        $storeRes->assertSee('#F472B6');
        $storeRes->assertSee('Soft Pink');
        $storeRes->assertSee('#A0C4E2');
        $storeRes->assertSee('Ice Blue');
    }
}
