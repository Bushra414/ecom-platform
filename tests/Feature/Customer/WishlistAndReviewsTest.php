<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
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

class WishlistAndReviewsTest extends TestCase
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
     * @return array{customer: User, otherCustomer: User, product: Product, listing: Listing, deliveredItem: OrderItem, pendingItem: OrderItem}
     */
    private function createCatalogAndOrderFixtures(): array
    {
        $owner = User::factory()->create();
        $owner->assignRole('merchant');

        $customer = User::factory()->create(['name' => 'Reviewer Customer']);
        $customer->assignRole('customer');

        $otherCustomer = User::factory()->create(['name' => 'Non Buyer']);
        $otherCustomer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Delta Audio',
            legalName: 'Delta Audio Co',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'دلتا صوتيات',
            nameEn: 'Delta Store',
            addressText: 'Abdel Aziz'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        $category = Category::query()->where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'مكبر صوت ذكي',
            'name_en' => 'Smart Speaker Mini',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SPK-MINI-1',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 1450.00,
            'stock_quantity' => 10,
            'condition' => 'new',
            'status' => 'active',
        ]);

        // Delivered order for customer
        $deliveredOrder = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-REV-DELIVERED',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash_on_delivery',
            'subtotal' => 1450.00,
            'shipping_fee' => 0,
            'total_amount' => 1450.00,
        ]);
        $deliveredSuborder = Suborder::create([
            'order_id' => $deliveredOrder->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-REV-DEL',
            'status' => 'delivered',
            'subtotal' => 1450.00,
            'shipping_fee' => 0,
            'total_amount' => 1450.00,
        ]);
        $deliveredItem = OrderItem::create([
            'order_id' => $deliveredOrder->id,
            'suborder_id' => $deliveredSuborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'unit_price' => 1450.00,
            'quantity' => 1,
            'total_price' => 1450.00,
        ]);

        // Pending (undelivered) order for customer
        $pendingOrder = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-REV-PENDING',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cash_on_delivery',
            'subtotal' => 1450.00,
            'shipping_fee' => 0,
            'total_amount' => 1450.00,
        ]);
        $pendingSuborder = Suborder::create([
            'order_id' => $pendingOrder->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-REV-PEND',
            'status' => 'pending',
            'subtotal' => 1450.00,
            'shipping_fee' => 0,
            'total_amount' => 1450.00,
        ]);
        $pendingItem = OrderItem::create([
            'order_id' => $pendingOrder->id,
            'suborder_id' => $pendingSuborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'unit_price' => 1450.00,
            'quantity' => 1,
            'total_price' => 1450.00,
        ]);

        return compact('customer', 'otherCustomer', 'product', 'listing', 'deliveredItem', 'pendingItem');
    }

    public function test_customer_can_toggle_wishlist_and_remove_items(): void
    {
        ['customer' => $customer, 'product' => $product, 'listing' => $listing] = $this->createCatalogAndOrderFixtures();

        // Guest AJAX toggle blocked with 401
        $this->postJson(route('customer.wishlist.toggle'), [
            'product_id' => $product->public_id,
        ])->assertUnauthorized();

        // Customer toggle adds item
        $this->actingAs($customer)
            ->postJson(route('customer.wishlist.toggle'), [
                'product_id' => $product->public_id,
                'listing_id' => $listing->public_id,
            ])
            ->assertOk()
            ->assertJsonPath('data.saved', true)
            ->assertJsonPath('data.count', 1);

        // Customer wishlist page shows live offer price
        $this->actingAs($customer)
            ->get(route('customer.wishlist.index'))
            ->assertOk()
            ->assertSee('Smart Speaker Mini')
            ->assertSee('1,450.00');

        // Delete item by id
        $wishlist = Wishlist::query()->ownedBy($customer)->firstOrFail();
        $this->actingAs($customer)
            ->delete(route('customer.wishlist.destroy', $wishlist->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', ['id' => $wishlist->id]);
    }

    public function test_verified_purchase_review_workflow_enforces_delivery_ownership_and_renders_on_product_page(): void
    {
        ['customer' => $customer, 'otherCustomer' => $otherCustomer, 'product' => $product, 'deliveredItem' => $deliveredItem, 'pendingItem' => $pendingItem] = $this->createCatalogAndOrderFixtures();

        // Cannot review undelivered order item
        $this->actingAs($customer)
            ->post(route('customer.reviews.store'), [
                'order_item_id' => $pendingItem->id,
                'rating' => 5,
                'comment' => 'Too early',
            ])
            ->assertSessionHasErrors('order_item_id');

        // Non-buyer cannot review someone else's order item
        $this->actingAs($otherCustomer)
            ->post(route('customer.reviews.store'), [
                'order_item_id' => $deliveredItem->id,
                'rating' => 5,
            ])
            ->assertNotFound();

        // Customer reviews delivered order item
        $this->actingAs($customer)
            ->get(route('customer.reviews.index'))
            ->assertOk()
            ->assertSee('Smart Speaker Mini');

        $this->actingAs($customer)
            ->post(route('customer.reviews.store'), [
                'order_item_id' => $deliveredItem->id,
                'rating' => 5,
                'title' => 'Crystal clear sound',
                'comment' => 'Arrived sealed with genuine Egyptian warranty.',
            ])
            ->assertRedirect();

        $review = ProductReview::query()->ownedBy($customer)->firstOrFail();
        $this->assertTrue($review->is_verified_purchase);

        // Duplicate review for same order item blocked
        $this->actingAs($customer)
            ->post(route('customer.reviews.store'), [
                'order_item_id' => $deliveredItem->id,
                'rating' => 4,
            ])
            ->assertSessionHasErrors('order_item_id');

        // Published review appears on public product show page
        $this->get(route('products.show', $product->public_id))
            ->assertOk()
            ->assertSee('Crystal clear sound')
            ->assertSee('Arrived sealed with genuine Egyptian warranty.')
            ->assertSee('5.0');

        // Other customer cannot delete review
        $this->actingAs($otherCustomer)
            ->delete(route('customer.reviews.destroy', $review->public_id))
            ->assertNotFound();

        // Owner can delete review
        $this->actingAs($customer)
            ->delete(route('customer.reviews.destroy', $review->public_id))
            ->assertRedirect();

        $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
    }
}
