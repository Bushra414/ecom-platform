<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\BarcodeConflict;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductIdentifierHistory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\BarcodeLookupService;
use App\Modules\Catalog\Services\GtinValidator;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GtinValidationAndLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_gtin_validator_supports_all_formats_and_rejects_invalid_codes(): void
    {
        $validator = new GtinValidator;

        // Valid GTINs (8, 12, 13, 14)
        $this->assertTrue($validator->isValid('96385074'));          // GTIN-8
        $this->assertTrue($validator->isValid('036000291452'));      // GTIN-12
        $this->assertTrue($validator->isValid('8806095309613'));     // GTIN-13
        $this->assertTrue($validator->isValid('08806095309613'));    // GTIN-14
        $this->assertEquals('8806095309613', $validator->normalize('8806-0953 09613'));
        $this->assertEquals('8806095309613', $validator->normalize('٨٨٠٦٠٩٥٣٠٩٦١٣'));

        // Invalid check digits & lengths
        $this->assertFalse($validator->isValid('8806095309614'));
        $this->assertFalse($validator->isValid('12345'));
        $internal = $validator->validate('SKU-ABC-123');
        $this->assertFalse($internal['valid']);
        $this->assertTrue($internal['is_internal_code']);
    }

    public function test_barcode_lookup_returns_found_not_found_and_records_conflicts(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);

        $category = Category::create([
            'slug' => 'smartphones-test',
            'name_ar' => 'الهواتف الذكية',
            'name_en' => 'Smartphones',
            'is_active' => true,
            'is_assignable' => true,
        ]);
        $user = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Barcode Merchant',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر باركود',
            nameEn: 'Barcode Store',
        ));

        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'هاتف سامسونج',
            'name_en' => 'Samsung Galaxy S24',
            'model' => 'SM-S921B',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'gtin' => '8806095309613',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);

        $service = app(BarcodeLookupService::class);

        // Scenario A: Found
        $found = $service->lookup('8806095309613', $store);
        $this->assertSame('found', $found['scenario']);
        $this->assertSame($product->public_id, $found['product']['public_id']);

        // Scenario B: Not found
        $notFound = $service->lookup('036000291452', $store);
        $this->assertSame('not_found', $notFound['scenario']);

        // Scenario C: Conflict recorded and never overwrites
        $conflict = $service->recordConflict(
            merchant: $merchant,
            rawGtin: '8806095309613',
            existingVariant: $variant,
            store: $store,
            actor: $user,
            attemptedProductName: 'Different Phone',
            source: 'manual',
        );
        $this->assertInstanceOf(BarcodeConflict::class, $conflict);
        $this->assertSame('open', $conflict->status);

        $otherVariant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => 'alt',
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);
        $service->assignGtin($otherVariant, '8806095309613', $user, 'Conflict test');
    }

    public function test_assign_gtin_records_identifier_history(): void
    {
        $category = Category::create([
            'slug' => 'smartphones-history-test',
            'name_ar' => 'الهواتف الذكية',
            'name_en' => 'Smartphones',
            'is_active' => true,
            'is_assignable' => true,
        ]);
        $user = User::factory()->create();

        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'منتج تجريبي',
            'name_en' => 'Test Product',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => 'standard',
            'status' => 'active',
        ]);

        app(BarcodeLookupService::class)->assignGtin($variant, '036000291452', $user, 'Verified packaging');

        $this->assertSame('036000291452', $variant->fresh()->gtin);
        $this->assertDatabaseHas(ProductIdentifierHistory::class, [
            'product_variant_id' => $variant->id,
            'new_value' => '036000291452',
            'is_verified_gtin' => true,
            'actor_id' => $user->id,
        ]);
    }
}
