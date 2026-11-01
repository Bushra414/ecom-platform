<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrossMerchantTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerA;

    private User $ownerB;

    private mixed $merchantA;

    private mixed $merchantB;

    private mixed $storeA;

    private mixed $storeB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        Storage::fake('private');

        $this->ownerA = User::factory()->create(['email' => 'owner.a@example.com']);
        $this->ownerB = User::factory()->create(['email' => 'owner.b@example.com']);

        $createMerchant = app(CreateMerchant::class);

        $this->merchantA = $createMerchant->execute($this->ownerA, new CreateMerchantData(
            displayName: 'Merchant A Alpha',
            businessType: BusinessType::Retail,
        ));

        $this->merchantB = $createMerchant->execute($this->ownerB, new CreateMerchantData(
            displayName: 'Merchant B Beta',
            businessType: BusinessType::Retail,
        ));

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();

        $createStore = app(CreateStore::class);

        $this->storeA = $createStore->execute($this->merchantA, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر ألفا',
            nameEn: 'Store Alpha',
        ));

        $this->storeB = $createStore->execute($this->merchantB, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر بيتا',
            nameEn: 'Store Beta',
        ));
    }

    public function test_merchant_b_cannot_update_merchant_a(): void
    {
        Sanctum::actingAs($this->ownerB);

        $response = $this->patchJson("/api/v1/merchant/businesses/{$this->merchantA->public_id}", [
            'display_name' => 'Hacked Display Name',
        ]);

        $response->assertStatus(403);
    }

    public function test_merchant_b_cannot_update_store_a(): void
    {
        Sanctum::actingAs($this->ownerB);

        $response = $this->patchJson("/api/v1/merchant/stores/{$this->storeA->public_id}", [
            'name_en' => 'Hacked Store Name',
        ]);

        $response->assertStatus(403);
    }

    public function test_merchant_b_cannot_create_listing_under_store_a(): void
    {
        Sanctum::actingAs($this->ownerB);

        $variant = ProductVariant::firstOrFail();

        $response = $this->postJson("/api/v1/merchant/stores/{$this->storeA->public_id}/listings", [
            'product_variant_id' => $variant->id,
            'price' => 12000,
            'stock_quantity' => 5,
            'condition' => ProductCondition::New->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_merchant_b_cannot_update_or_submit_listing_owned_by_store_a(): void
    {
        $variant = ProductVariant::firstOrFail();

        $listingA = Listing::create([
            'merchant_id' => $this->merchantA->id,
            'store_id' => $this->storeA->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'price' => 5000,
            'stock_quantity' => 10,
            'condition' => ProductCondition::New->value,
            'status' => 'draft',
        ]);

        Sanctum::actingAs($this->ownerB);

        $updateResponse = $this->patchJson("/api/v1/merchant/listings/{$listingA->public_id}", [
            'price' => 2000,
            'stock' => 1,
        ]);
        $updateResponse->assertStatus(403);

        $publishResponse = $this->postJson("/api/v1/merchant/listings/{$listingA->public_id}/publish");
        $publishResponse->assertStatus(403);
    }

    public function test_merchant_b_cannot_view_or_submit_verification_for_merchant_a(): void
    {
        Sanctum::actingAs($this->ownerB);

        $getResponse = $this->getJson("/api/v1/merchant/businesses/{$this->merchantA->public_id}/verification");
        $getResponse->assertStatus(403);

        $file = UploadedFile::fake()->create('tax.pdf', 200, 'application/pdf');

        $postResponse = $this->postJson("/api/v1/merchant/businesses/{$this->merchantA->public_id}/verification-documents", [
            'documents' => [
                [
                    'file' => $file,
                    'document_type' => 'tax_card',
                ],
            ],
        ]);
        $postResponse->assertStatus(403);
    }
}
