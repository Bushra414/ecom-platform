<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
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

class ProductClaimAndCreateTest extends TestCase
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

    private function createMerchantUser(): array
    {
        $user = User::factory()->create(['name' => 'Tarek Merchant']);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Tarek Telecom',
            legalName: 'Tarek Telecom Co.',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع العتبة للتليفونات',
            addressText: 'شارع عبد العزيز، العتبة'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        return [$user, $merchant, $store];
    }

    public function test_merchant_can_claim_existing_product_from_catalog(): void
    {
        [$user, $merchant, $store] = $this->createMerchantUser();

        $category = Category::where('slug', 'smartphones')->first() ?? Category::where('slug', 'mobile-phones')->firstOrFail();
        $catalogProduct = Product::create([
            'name_ar' => 'آيفون 16 برو ماكس',
            'name_en' => 'iPhone 16 Pro Max',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $catalogProduct->id,
            'canonical_sku' => 'IPHONE-16PM-256',
            'option_signature' => '256gb-titanium',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post('/merchant/products/claim', [
                'product_variant_id' => $variant->id,
                'price' => 65000,
                'compare_at_price' => 68000,
                'stock_quantity' => 5,
                'condition' => 'new',
                'seller_sku' => 'TAR-IP16-01',
                'warranty_type' => 'seller',
                'warranty_months' => 12,
            ]);

        $response->assertRedirect('/merchant/products');
        $this->assertDatabaseHas('listings', [
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 65000,
            'stock_quantity' => 5,
            'seller_sku' => 'TAR-IP16-01',
            'status' => 'active',
            'visibility' => 'public',
        ]);

        // Verify shared catalog product status is unchanged
        $this->assertEquals(CatalogStatus::Active, $catalogProduct->fresh()->catalog_status);
    }

    public function test_merchant_cannot_claim_same_variant_twice_in_same_store(): void
    {
        [$user, $merchant, $store] = $this->createMerchantUser();

        $category = Category::where('slug', 'smartphones')->first() ?? Category::where('slug', 'mobile-phones')->firstOrFail();
        $catalogProduct = Product::create([
            'name_ar' => 'آيفون 15',
            'name_en' => 'iPhone 15',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $catalogProduct->id,
            'canonical_sku' => 'IPHONE-15-128',
            'option_signature' => '128gb-black',
            'status' => 'active',
        ]);

        Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 40000,
            'stock_quantity' => 3,
            'condition' => 'new',
            'status' => ListingStatus::Active,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post('/merchant/products/claim', [
                'product_variant_id' => $variant->id,
                'price' => 39500,
                'stock_quantity' => 2,
                'condition' => 'new',
            ]);

        $response->assertSessionHas('error');
        $this->assertEquals(1, Listing::where('store_id', $store->id)->where('product_variant_id', $variant->id)->count());
    }

    public function test_merchant_can_propose_new_product_with_dynamic_attributes(): void
    {
        [$user, $merchant, $store] = $this->createMerchantUser();

        $category = Category::where('slug', 'smartphones')->first() ?? Category::where('slug', 'mobile-phones')->firstOrFail();
        $storageAttr = $category->effectiveAttributes()->firstWhere('code', 'storage')
            ?? CategoryAttribute::where('category_id', $category->id)->where('code', 'storage')->first();

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post('/merchant/products/create', [
                'name_ar' => 'شاومي ريدمي نوت 14',
                'name_en' => 'Xiaomi Redmi Note 14',
                'primary_category_id' => $category->id,
                'model' => 'Note 14 Pro',
                'price' => 12500,
                'stock_quantity' => 10,
                'condition' => 'new',
                'seller_sku' => 'REDMI-14-PRO',
                'attributes' => [
                    $storageAttr?->id => '256GB',
                ],
            ]);

        $response->assertRedirect('/merchant/products');

        $this->assertDatabaseHas('products', [
            'name_ar' => 'شاومي ريدمي نوت 14',
            'catalog_status' => 'provisional',
        ]);

        $createdProduct = Product::where('name_ar', 'شاومي ريدمي نوت 14')->first();
        $this->assertNotNull($createdProduct);

        if ($storageAttr) {
            $this->assertDatabaseHas('product_attribute_values', [
                'product_id' => $createdProduct->id,
                'category_attribute_id' => $storageAttr->id,
                'value_text_en' => '256GB',
            ]);
        }
    }

    public function test_unverified_store_cannot_propose_new_product_until_approved(): void
    {
        $user = User::factory()->create(['name' => 'Unverified Merchant']);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Pending Shop',
            legalName: 'Pending Shop LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل قيد التوثيق',
            addressText: 'شارع عبد العزيز، القاهرة'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Draft]);

        $category = Category::where('slug', 'smartphones')->first() ?? Category::where('slug', 'mobile-phones')->firstOrFail();

        // 1. Viewing create page shows lock card notice
        $viewResponse = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get('/merchant/products/create');

        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Proposing New Products Requires Verified Store');

        // 2. Attempting to post new product proposal is blocked
        $postResponse = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->from('/merchant/products/create')
            ->post('/merchant/products/create', [
                'name_ar' => 'هاتف غير مسموح به',
                'primary_category_id' => $category->id,
                'price' => 5000,
                'stock_quantity' => 1,
                'condition' => 'new',
            ]);

        $postResponse->assertRedirect('/merchant/products/create');
        $postResponse->assertSessionHas('error');

        $this->assertDatabaseMissing('products', [
            'name_ar' => 'هاتف غير مسموح به',
        ]);
    }

    public function test_rejected_listing_is_hidden_from_merchant_panel_but_recorded_on_admin_panel(): void
    {
        [$user, $merchant, $store] = $this->createMerchantUser();

        $admin = User::factory()->create(['name' => 'Admin Moderator']);
        $admin->assignRole('super_admin');

        $category = Category::where('slug', 'smartphones')->first() ?? Category::where('slug', 'mobile-phones')->firstOrFail();
        $catalogProduct = Product::create([
            'name_ar' => 'سماعة سوني لاسلكية',
            'name_en' => 'Sony Wireless Headphones',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $catalogProduct->id,
            'canonical_sku' => 'SONY-WH-1000XM5',
            'option_signature' => 'black',
            'status' => 'active',
        ]);

        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 15000,
            'stock_quantity' => 2,
            'condition' => 'new',
            'status' => ListingStatus::PendingReview,
            'seller_sku' => 'SONY-TEST-SKU',
        ]);

        // 1. Admin rejects the listing with a reason
        $rejectResponse = $this->actingAs($admin)
            ->post("/admin/products/approval/{$listing->public_id}/decide", [
                'decision' => 'rejected',
                'reason' => 'المنتج غير مطابق لمواصفات الجودة أو به شبهة تزييف.',
            ]);

        $rejectResponse->assertRedirect();
        $this->assertEquals(ListingStatus::Rejected, $listing->fresh()->status);
        $this->assertEquals('المنتج غير مطابق لمواصفات الجودة أو به شبهة تزييف.', $listing->fresh()->rejection_reason);

        // 2. Merchant Panel: Listing is REMOVED / Hidden from merchant view
        $merchantIndexResponse = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get('/merchant/products');

        $merchantIndexResponse->assertStatus(200);
        $merchantIndexResponse->assertDontSee('SONY-TEST-SKU');
        $this->assertEquals(0, $merchantIndexResponse->viewData('counts')['all']);

        // Merchant trying to directly edit the rejected listing gets 404
        $merchantEditResponse = $this->actingAs($user)
            ->get("/merchant/products/{$listing->public_id}/edit");
        $merchantEditResponse->assertStatus(404);

        // 3. Admin Panel: Complete record is retained and visible
        $adminIndexResponse = $this->actingAs($admin)
            ->get('/admin/products/approval?status=rejected');

        $adminIndexResponse->assertStatus(200);
        $adminIndexResponse->assertSee('SONY-TEST-SKU');
        $this->assertGreaterThanOrEqual(1, $adminIndexResponse->viewData('counts')['rejected']);

        // Admin detail page shows rejection reason and history
        $adminShowResponse = $this->actingAs($admin)
            ->get("/admin/products/approval/{$listing->public_id}");

        $adminShowResponse->assertStatus(200);
        $adminShowResponse->assertSee('المنتج غير مطابق لمواصفات الجودة أو به شبهة تزييف.');
    }
}
