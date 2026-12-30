<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\BulkProductImportRow;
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

class AdminBatchListingApprovalTest extends TestCase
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
        $admin = User::factory()->create(['name' => 'Batch Admin']);
        $admin->assignRole('admin');

        return $admin;
    }

    /**
     * @return array{0: User, 1: Merchant, 2: Store}
     */
    private function createMerchantWithStore(): array
    {
        $owner = User::factory()->create(['name' => 'Merchant '.fake()->unique()->randomNumber(4)]);
        $owner->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Batch Test Co '.fake()->unique()->randomNumber(3),
            legalName: 'Batch Test LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::first();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'متجر اختبار الدفعات',
            'name_en' => 'Batch Test Store '.fake()->unique()->randomNumber(3),
        ]);

        return [$owner, $merchant, $store];
    }

    private function createListing(Store $store, Merchant $merchant, array $overrides = []): Listing
    {
        $category = Category::firstOrCreate(
            ['slug' => 'smartphones'],
            ['name_ar' => 'الهواتف الذكية', 'name_en' => 'Smartphones']
        );
        $brand = Brand::firstOrCreate(['slug' => 'samsung'], ['name' => 'Samsung']);

        $catalogStatus = $overrides['catalog_status'] ?? CatalogStatus::Active;
        unset($overrides['catalog_status']);

        $n = fake()->unique()->randomNumber(5);
        $product = Product::create([
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => "منتج اختبار {$n}",
            'name_en' => "Test Product {$n}",
            'catalog_status' => $catalogStatus,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => "SKU-BATCH-{$n}",
            'gtin' => '880'.fake()->unique()->numerify('##########'),
        ]);

        return Listing::create(array_merge([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => "SELLER-{$n}",
            'price' => 1500.00,
            'stock_quantity' => 10,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::PendingReview,
            'visibility' => ListingVisibility::Hidden,
        ], $overrides));
    }

    private function createBatchImport(User $owner, Merchant $merchant, Store $store, array $listings): BulkProductImport
    {
        $import = BulkProductImport::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'original_filename' => 'products-batch.xlsx',
            'stored_path' => 'bulk-imports/test.xlsx',
            'file_format' => 'xlsx',
            'file_hash' => hash('sha256', fake()->unique()->uuid()),
            'status' => 'completed',
            'total_rows' => count($listings),
            'imported_rows' => count($listings),
        ]);

        foreach ($listings as $idx => $listing) {
            BulkProductImportRow::create([
                'bulk_product_import_id' => $import->id,
                'row_number' => $idx + 1,
                'idempotency_key' => hash('sha256', $import->id.':'.$listing->id),
                'raw_payload' => [],
                'normalized_payload' => [],
                'match_status' => 'none',
                'decision' => 'create_new',
                'result_status' => 'imported',
                'result_product_id' => $listing->variant->product_id,
                'result_listing_id' => $listing->id,
            ]);
        }

        return $import;
    }

    public function test_admin_can_batch_approve_pending_listings_and_skip_non_pending(): void
    {
        Notification::fake();
        $admin = $this->createAdmin();
        [$owner, $merchant, $store] = $this->createMerchantWithStore();

        $pendingOne = $this->createListing($store, $merchant, ['catalog_status' => CatalogStatus::Provisional]);
        $pendingTwo = $this->createListing($store, $merchant);
        $alreadyRejected = $this->createListing($store, $merchant, [
            'status' => ListingStatus::Rejected,
            'visibility' => ListingVisibility::Hidden,
            'rejection_reason' => 'Old reason',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.products.approval.batch_decide'), [
            'decision' => 'approved',
            'listing_ids' => [
                $pendingOne->public_id,
                $pendingTwo->public_id,
                $alreadyRejected->public_id,
            ],
        ]);

        $response->assertRedirect(route('admin.products.approval.index'));
        $response->assertSessionHas('success', 'Approved 2 listing(s) (1 skipped as no longer pending).');

        $this->assertEquals(ListingStatus::Active, $pendingOne->fresh()->status);
        $this->assertEquals(ListingVisibility::Public, $pendingOne->fresh()->visibility);
        $this->assertEquals(CatalogStatus::Active, $pendingOne->fresh()->variant->product->catalog_status);
        $this->assertEquals(ListingStatus::Active, $pendingTwo->fresh()->status);
        $this->assertEquals(ListingStatus::Rejected, $alreadyRejected->fresh()->status);

        $this->assertDatabaseHas('listing_status_history', [
            'listing_id' => $pendingOne->id,
            'to_status' => ListingStatus::Active->value,
            'actor_id' => $admin->id,
        ]);
        Notification::assertSentToTimes($owner, ListingModerationDecided::class, 2);
    }

    public function test_batch_reject_requires_reason_and_rejects_all_selected(): void
    {
        Notification::fake();
        $admin = $this->createAdmin();
        [$owner, $merchant, $store] = $this->createMerchantWithStore();

        $one = $this->createListing($store, $merchant);
        $two = $this->createListing($store, $merchant);

        $this->actingAs($admin)
            ->post(route('admin.products.approval.batch_decide'), [
                'decision' => 'rejected',
                'listing_ids' => [$one->public_id, $two->public_id],
            ])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->post(route('admin.products.approval.batch_decide'), [
                'decision' => 'rejected',
                'reason' => 'Missing product photos',
                'listing_ids' => [$one->public_id, $two->public_id],
            ])
            ->assertRedirect(route('admin.products.approval.index'));

        $this->assertEquals(ListingStatus::Rejected, $one->fresh()->status);
        $this->assertEquals(ListingVisibility::Hidden, $one->fresh()->visibility);
        $this->assertEquals('Missing product photos', $one->fresh()->rejection_reason);
        $this->assertEquals(ListingStatus::Rejected, $two->fresh()->status);
        Notification::assertSentToTimes($owner, ListingModerationDecided::class, 2);
    }

    public function test_admin_can_view_and_approve_all_listings_in_bulk_import_batch(): void
    {
        Notification::fake();
        $admin = $this->createAdmin();
        [$owner, $merchant, $store] = $this->createMerchantWithStore();

        $first = $this->createListing($store, $merchant);
        $second = $this->createListing($store, $merchant);
        $alreadyActive = $this->createListing($store, $merchant, [
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $import = $this->createBatchImport($owner, $merchant, $store, [$first, $second, $alreadyActive]);

        $this->actingAs($admin)
            ->get(route('admin.products.approval.batches.show', $import))
            ->assertOk()
            ->assertSee($first->seller_sku)
            ->assertSee($second->seller_sku)
            ->assertSee($alreadyActive->seller_sku);

        $this->actingAs($admin)
            ->post(route('admin.products.approval.batches.decide', $import), [
                'decision' => 'approved',
            ])
            ->assertRedirect(route('admin.products.approval.batches.show', $import))
            ->assertSessionHas('success', 'Approved 2 listing(s) in batch (1 skipped as no longer pending).');

        $this->assertEquals(ListingStatus::Active, $first->fresh()->status);
        $this->assertEquals(ListingStatus::Active, $second->fresh()->status);
        Notification::assertSentToTimes($owner, ListingModerationDecided::class, 2);
    }

    public function test_merchant_cannot_access_batch_approval_endpoints(): void
    {
        [$owner, $merchant, $store] = $this->createMerchantWithStore();
        $listing = $this->createListing($store, $merchant);
        $import = $this->createBatchImport($owner, $merchant, $store, [$listing]);

        $this->actingAs($owner)
            ->post(route('admin.products.approval.batch_decide'), [
                'decision' => 'approved',
                'listing_ids' => [$listing->public_id],
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('admin.products.approval.batches.show', $import))
            ->assertNotFound();
    }

    public function test_admin_api_batch_decisions_approves_pending_listings(): void
    {
        $admin = $this->createAdmin();
        [$owner, $merchant, $store] = $this->createMerchantWithStore();
        $one = $this->createListing($store, $merchant);
        $two = $this->createListing($store, $merchant);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/listings-moderation/batch-decisions', [
                'decision' => 'approved',
                'listing_ids' => [$one->public_id, $two->public_id],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.processed', 2)
            ->assertJsonPath('data.skipped', 0);

        $this->assertEquals(ListingStatus::Active, $one->fresh()->status);
        $this->assertEquals(ListingStatus::Active, $two->fresh()->status);
    }
}
