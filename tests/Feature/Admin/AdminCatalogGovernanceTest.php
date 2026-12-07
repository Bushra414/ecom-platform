<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Actions\MergeCanonicalProducts;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use App\Notifications\CatalogProposalDecided;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminCatalogGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_admin_can_approve_proposal_as_new_canonical_product_and_reject_with_reason(): void
    {
        Notification::fake();

        $merchantOwner = User::factory()->create();
        $merchantOwner->assignRole('merchant');
        $merchant = app(CreateMerchant::class)->execute($merchantOwner, new CreateMerchantData(
            displayName: 'Cairo Mobiles',
            businessType: BusinessType::Retail,
        ));
        $category = Category::where('is_assignable', true)->firstOrFail();

        $proposal = CatalogProposal::create([
            'merchant_id' => $merchant->id,
            'user_id' => $merchantOwner->id,
            'category_id' => $category->id,
            'brand_name' => 'Xiaomi',
            'name_ar' => 'شاومي نوت 14',
            'name_en' => 'Xiaomi Note 14',
            'model' => 'XMN-14',
            'suggested_gtin' => '6941812700011',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.catalog_proposals.approve-new', $proposal), [
                'name_ar' => 'شاومي نوت 14',
                'name_en' => 'Xiaomi Note 14',
                'admin_notes' => 'Verified GTIN',
            ])
            ->assertRedirect();

        $proposal->refresh();
        $this->assertSame('approved', $proposal->status);
        $this->assertNotNull($proposal->canonical_product_id);
        $this->assertDatabaseHas('products', ['id' => $proposal->canonical_product_id, 'catalog_status' => 'active']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'catalog_proposal.approved_new', 'reference_id' => $proposal->public_id]);
        Notification::assertSentTo($merchantOwner, CatalogProposalDecided::class);

        // Rejection requires reason
        $proposal2 = CatalogProposal::create([
            'merchant_id' => $merchant->id,
            'user_id' => $merchantOwner->id,
            'category_id' => $category->id,
            'name_ar' => 'منتج غير مكتمل',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.catalog_proposals.reject', $proposal2), [
                'decision' => 'rejected',
                'rejection_reason' => 'Missing model and clear specifications',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $proposal2->fresh()->status);
        $this->assertSame('Missing model and clear specifications', $proposal2->fresh()->rejection_reason);
    }

    public function test_controlled_canonical_merge_reassigns_listings_and_preserves_order_snapshots(): void
    {
        $merchantOwner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantOwner, new CreateMerchantData(
            displayName: 'Bustan Tech',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر البستان',
            nameEn: 'Bustan Store',
        ));
        $category = Category::where('is_assignable', true)->firstOrFail();

        $primary = Product::create([
            'name_ar' => 'لابتوب أساسي',
            'name_en' => 'Primary Laptop',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $duplicate = Product::create([
            'name_ar' => 'لابتوب مكرر',
            'name_en' => 'Duplicate Laptop',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $dupVariant = ProductVariant::create([
            'product_id' => $duplicate->id,
            'canonical_sku' => 'DUP-LAP-1',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $dupVariant->id,
            'price' => 25000,
            'stock_quantity' => 4,
            'condition' => 'new',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-MRG-1',
            'customer_id' => $customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'subtotal' => 25000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => 25000,
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-MRG-1',
            'status' => 'completed',
            'subtotal' => 25000,
            'shipping_fee' => 0,
            'total_amount' => 25000,
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $dupVariant->id,
            'product_name_ar' => 'لابتوب مكرر',
            'product_name_en' => 'Duplicate Laptop',
            'unit_price' => 25000,
            'quantity' => 1,
            'total_price' => 25000,
        ]);

        app(MergeCanonicalProducts::class)->execute($primary, [$duplicate->id], $this->admin, 'Merged duplicate laptop');

        $this->assertSame(CatalogStatus::Merged, $duplicate->fresh()->catalog_status);
        $this->assertSame($primary->id, $dupVariant->fresh()->product_id);
        $this->assertSame('25000.0000', $listing->fresh()->price);
        $this->assertSame('Duplicate Laptop', $orderItem->fresh()->product_name_en);
        $this->assertDatabaseHas('catalog_merge_histories', ['primary_product_id' => $primary->id, 'merged_product_id' => $duplicate->id]);
    }
}
