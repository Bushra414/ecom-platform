<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingModerationAndStorePublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
    }

    public function test_admin_approves_listing_and_store_auto_publishes_when_eligible(): void
    {
        // 1. Setup admin
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $adminToken = $admin->createToken('admin-device')->plainTextToken;

        // 2. Setup merchant + store with complete profile and location
        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Ahram Store',
            legalName: 'Ahram Trading',
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'الأهرام للإلكترونيات — شارع عبد العزيز',
            addressText: '١٨ شارع عبد العزيز، وسط البلد، القاهرة',
            latitude: 30.049444,
            longitude: 31.248611
        ));

        // Store initially hidden and draft
        $this->assertEquals('hidden', $store->visibility->value);
        $this->assertEquals('draft', $store->status->value);

        // 3. Create listing submitted for review (against a provisional/unverified product requiring review)
        $variant = ProductVariant::firstOrFail();
        $variant->product->update(['catalog_status' => CatalogStatus::Provisional]);
        $listing = app(CreateListing::class)->execute($store, $merchantUser, new CreateListingData(
            productVariantId: $variant->id,
            price: 18000.00,
            stockQuantity: 5,
            submitForReview: true
        ));

        $this->assertEquals('pending_review', $listing->status->value);

        // 4. Admin approves listing via API
        $response = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/admin/listings-moderation/{$listing->public_id}/decisions", [
                'decision' => 'approved',
                'reason' => 'Compliant pricing and authentic product match.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.visibility', 'public');

        // 5. Verify automatic store publication: all 5 rules satisfied!
        $store->refresh();
        $this->assertEquals('public', $store->visibility->value);
        $this->assertEquals('active', $store->status->value);

        // Verify onboarding progress milestones updated
        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'first_listing_approved' => true,
            'store_published' => true,
        ]);
    }

    public function test_incomplete_store_does_not_auto_publish_on_listing_approval(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Incomplete Shop',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        // Create store without address or location
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل بدون عنوان',
            addressText: null // no location!
        ));

        $variant = ProductVariant::firstOrFail();
        $listing = app(CreateListing::class)->execute($store, $merchantUser, new CreateListingData(
            productVariantId: $variant->id,
            price: 18000.00,
            stockQuantity: 5,
            submitForReview: true
        ));

        // Admin approves listing
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/admin/listings-moderation/{$listing->public_id}/decisions", [
                'decision' => 'approved',
            ])->assertStatus(200);

        // Listing is active, but store must NOT become public because location is incomplete!
        $store->refresh();
        $this->assertEquals('hidden', $store->visibility->value);
    }

    public function test_admin_can_reject_listing_with_reason(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Test Shop',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع تجريبي',
            addressText: 'شارع عبد العزيز'
        ));

        $variant = ProductVariant::firstOrFail();
        $listing = app(CreateListing::class)->execute($store, $merchantUser, new CreateListingData(
            productVariantId: $variant->id,
            price: 1.00, // Suspiciously low
            stockQuantity: 1,
            submitForReview: true
        ));

        $response = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/admin/listings-moderation/{$listing->public_id}/decisions", [
                'decision' => 'rejected',
                'reason' => 'Price is below minimum manufacturer threshold.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Price is below minimum manufacturer threshold.');

        $listing->refresh();
        $this->assertEquals('rejected', $listing->status->value);
        $this->assertEquals('hidden', $listing->visibility->value);
    }
}
