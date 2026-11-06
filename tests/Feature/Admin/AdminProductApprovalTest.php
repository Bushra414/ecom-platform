<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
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
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Notifications\ListingModerationDecided;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminProductApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create(['name' => 'Operations Admin']);
        $admin->assignRole('admin');

        return $admin;
    }

    private function createMerchantWithStore(): array
    {
        $owner = User::factory()->create(['name' => 'Merchant Owner '.fake()->unique()->randomNumber(4)]);
        $owner->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Cairo Electronics Co',
            legalName: 'Cairo Electronics LLC',
            businessType: BusinessType::Both
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::first();

        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'متجر القاهرة للإلكترونيات',
            'name_en' => 'Cairo Electronics Store',
        ]);

        return [$owner, $merchant, $store];
    }

    private function createListing(Store $store, Merchant $merchant, array $overrides = []): Listing
    {
        $category = Category::firstOrCreate(
            ['slug' => 'smartphones'],
            ['name_ar' => 'الهواتف الذكية', 'name_en' => 'Smartphones']
        );

        $brand = Brand::firstOrCreate(
            ['slug' => 'samsung'],
            ['name' => 'Samsung']
        );

        $catalogStatus = $overrides['catalog_status'] ?? CatalogStatus::Active;
        unset($overrides['catalog_status']);

        $product = Product::create([
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => 'سامسونج جالاكسي إس 24 ألترا',
            'name_en' => 'Samsung Galaxy S24 Ultra',
            'catalog_status' => $catalogStatus,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SAM-S24U-'.fake()->unique()->randomNumber(5),
            'gtin' => '880'.fake()->unique()->numerify('##########'),
        ]);

        return Listing::create(array_merge([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'SKU-S24U-001',
            'price' => 45000.00,
            'compare_at_price' => 48000.00,
            'stock_quantity' => 15,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::PendingReview,
            'visibility' => ListingVisibility::Hidden,
        ], $overrides));
    }

    public function test_admin_portal_root_reroutes_guest_to_login(): void
    {
        $responseEn = $this->get('/admin');
        $responseEn->assertRedirect('/admin/login');

        $responseAr = $this->get('/ar/admin');
        $responseAr->assertRedirect('/ar/admin/login');
    }

    public function test_admin_portal_root_reroutes_authenticated_admin_to_dashboard(): void
    {
        $admin = $this->createAdmin();

        $responseEn = $this->actingAs($admin)->get('/admin');
        $responseEn->assertRedirect(route('admin.dashboard'));

        $responseAr = $this->actingAs($admin)->get('/ar/admin');
        $responseAr->assertRedirect(route('ar.admin.dashboard'));
    }

    public function test_admin_shortcut_products_redirects_to_approval_index(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get('/admin/products');
        $response->assertRedirect(route('admin.products.approval.index'));

        $responseAr = $this->actingAs($admin)->get('/ar/admin/products');
        $responseAr->assertRedirect(route('ar.admin.products.approval.index'));
    }

    public function test_guest_cannot_access_product_approval_queue(): void
    {
        $response = $this->get('/admin/products/approval');
        $response->assertStatus(404);
    }

    public function test_customer_cannot_access_product_approval_queue(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->get('/admin/products/approval');
        $response->assertStatus(404);
    }

    public function test_merchant_cannot_access_product_approval_queue(): void
    {
        [$owner] = $this->createMerchantWithStore();

        $response = $this->actingAs($owner)->get('/admin/products/approval');
        $response->assertStatus(404);
    }

    public function test_admin_can_view_product_approval_queue(): void
    {
        $admin = $this->createAdmin();
        [, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createListing($store, $merchant);

        $response = $this->actingAs($admin)->get('/admin/products/approval');

        $response->assertStatus(200);
        $response->assertViewIs('admin.products.approval.index');
        $response->assertSee('Samsung Galaxy S24 Ultra');
        $response->assertSee('SKU-S24U-001');
        $response->assertSee('Cairo Electronics Store');
        $response->assertSee('Pending Review');
    }

    public function test_admin_can_filter_queue_by_status_and_search(): void
    {
        $admin = $this->createAdmin();
        [, $merchant, $store] = $this->createMerchantWithStore();

        $pendingListing = $this->createListing($store, $merchant, [
            'seller_sku' => 'SKU-PENDING-01',
        ]);

        $activeListing = $this->createListing($store, $merchant, [
            'seller_sku' => 'SKU-ACTIVE-01',
            'status' => ListingStatus::Active,
        ]);

        // 1. Pending filter (default)
        $responsePending = $this->actingAs($admin)->get('/admin/products/approval?status=pending');
        $responsePending->assertStatus(200);
        $responsePending->assertSee('SKU-PENDING-01');
        $responsePending->assertDontSee('SKU-ACTIVE-01');

        // 2. Active filter
        $responseActive = $this->actingAs($admin)->get('/admin/products/approval?status=active');
        $responseActive->assertStatus(200);
        $responseActive->assertSee('SKU-ACTIVE-01');
        $responseActive->assertDontSee('SKU-PENDING-01');

        // 3. Search filter
        $responseSearch = $this->actingAs($admin)->get('/admin/products/approval?status=all&search=SKU-ACTIVE');
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee('SKU-ACTIVE-01');
        $responseSearch->assertDontSee('SKU-PENDING-01');
    }

    public function test_admin_can_view_listing_detail_review_page(): void
    {
        $admin = $this->createAdmin();
        [, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createListing($store, $merchant);

        $response = $this->actingAs($admin)->get("/admin/products/approval/{$listing->public_id}");

        $response->assertStatus(200);
        $response->assertViewIs('admin.products.approval.show');
        $response->assertSee('Samsung Galaxy S24 Ultra');
        $response->assertSee($listing->variant->canonical_sku);
        $response->assertSee($listing->variant->gtin);
        $response->assertSee('Approve & Publish');
        $response->assertSee('Reject Listing');
    }

    public function test_admin_can_approve_listing_and_promote_provisional_product(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        [$owner, $merchant, $store] = $this->createMerchantWithStore();

        // Listing with provisional product
        $listing = $this->createListing($store, $merchant, [
            'catalog_status' => CatalogStatus::Provisional,
        ]);

        $this->assertTrue($listing->variant->product->isProvisional());

        $response = $this->actingAs($admin)->post("/admin/products/approval/{$listing->public_id}/decide", [
            'decision' => 'approved',
            'reason' => 'All product details and barcode verified.',
        ]);

        $response->assertRedirect(route('admin.products.approval.show', $listing));
        $response->assertSessionHas('success');

        $listing->refresh();
        $this->assertEquals(ListingStatus::Active, $listing->status);
        $this->assertEquals(ListingVisibility::Public, $listing->visibility);

        // Assert provisional product promoted to active
        $this->assertEquals(CatalogStatus::Active, $listing->variant->product->catalog_status);

        // Assert notification sent to merchant owner
        Notification::assertSentTo(
            $owner,
            ListingModerationDecided::class,
            function (ListingModerationDecided $notification) use ($listing) {
                return $notification->listing->id === $listing->id
                    && $notification->decision === 'approved';
            }
        );
    }

    public function test_admin_can_reject_listing_with_required_reason(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        [$owner, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createListing($store, $merchant);

        // Attempt rejection without reason -> validation failure
        $failResponse = $this->actingAs($admin)->post("/admin/products/approval/{$listing->public_id}/decide", [
            'decision' => 'rejected',
            'reason' => '',
        ]);
        $failResponse->assertSessionHasErrors(['reason']);

        // Submit rejection with valid reason
        $response = $this->actingAs($admin)->post("/admin/products/approval/{$listing->public_id}/decide", [
            'decision' => 'rejected',
            'reason' => 'Invalid barcode and blurry product imagery.',
        ]);

        $response->assertRedirect(route('admin.products.approval.show', $listing));
        $response->assertSessionHas('success');

        $listing->refresh();
        $this->assertEquals(ListingStatus::Rejected, $listing->status);
        $this->assertEquals(ListingVisibility::Hidden, $listing->visibility);
        $this->assertEquals('Invalid barcode and blurry product imagery.', $listing->rejection_reason);

        // Assert notification sent to merchant owner
        Notification::assertSentTo(
            $owner,
            ListingModerationDecided::class,
            function (ListingModerationDecided $notification) use ($listing) {
                return $notification->listing->id === $listing->id
                    && $notification->decision === 'rejected'
                    && $notification->reason === 'Invalid barcode and blurry product imagery.';
            }
        );
    }
}
