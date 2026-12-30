<?php

namespace Tests\Feature\Catalog;

use App\Jobs\AnalyzeBulkProductImportJob;
use App\Jobs\ExecuteBulkProductImportJob;
use App\Models\User;
use App\Modules\Catalog\Actions\DetectBrandFromTitle;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\BarcodeLookupService;
use App\Modules\Catalog\Services\BulkImport\BulkImportTemplateGenerator;
use App\Modules\Catalog\Services\BulkImport\BulkRowValidator;
use App\Modules\Catalog\Services\BulkImport\SpreadsheetReader;
use App\Modules\Catalog\Services\RelevantProductsMatcher;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BulkProductImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_generator_and_reader_roundtrip_xlsx_and_csv(): void
    {
        $category = Category::create([
            'slug' => 'smartphones-tpl-test',
            'name_en' => 'Smartphones',
            'name_ar' => 'الهواتف الذكية',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        $generator = new BulkImportTemplateGenerator;
        $reader = new SpreadsheetReader;

        // XLSX round-trip
        $xlsxPath = $generator->generateXlsxPath($category, 'en');
        $this->assertTrue($reader->verifyFileContent($xlsxPath, 'xlsx'));
        $xlsxRows = iterator_to_array($reader->readRows($xlsxPath, 'xlsx'));
        $this->assertCount(1, $xlsxRows);
        $this->assertSame('Samsung Galaxy S24 Ultra', $xlsxRows[0]['data']['name_en']);
        @unlink($xlsxPath);

        // CSV round-trip
        $csvPath = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($csvPath, $generator->generateCsv($category, 'en'));
        $this->assertTrue($reader->verifyFileContent($csvPath, 'csv'));
        $csvRows = iterator_to_array($reader->readRows($csvPath, 'csv'));
        $this->assertCount(1, $csvRows);
        $this->assertSame('8806095309613', $csvRows[0]['data']['gtin']);
        @unlink($csvPath);

        // Arabic RTL XLSX round-trip
        $arXlsxPath = $generator->generateXlsxPath($category, 'ar');
        $this->assertTrue($reader->verifyFileContent($arXlsxPath, 'xlsx'));
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($arXlsxPath) === true);
        $this->assertStringContainsString('rightToLeft="1"', (string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        $arRows = iterator_to_array($reader->readRows($arXlsxPath, 'xlsx'));
        $this->assertCount(1, $arRows);
        $this->assertSame('سامسونج جالاكسي S24 ألترا', $arRows[0]['data']['name_ar']);
        $this->assertSame('Samsung Galaxy S24 Ultra', $arRows[0]['data']['name_en']);
        $this->assertSame('8806095309613', $arRows[0]['data']['gtin']);
        $this->assertSame('Samsung', $arRows[0]['data']['brand']);
        $this->assertSame('SM-S928B', $arRows[0]['data']['model']);
        $this->assertSame('الهواتف الذكية', $arRows[0]['data']['category']);
        $this->assertSame('54999', $arRows[0]['data']['price']);
        $this->assertSame('10', $arRows[0]['data']['stock_quantity']);
        $this->assertSame('MY-S24U-256', $arRows[0]['data']['seller_sku']);
        $this->assertSame('new', $arRows[0]['data']['condition']);
        @unlink($arXlsxPath);
    }

    public function test_analyze_and_execute_bulk_import_is_idempotent_and_handles_partial_errors(): void
    {
        Storage::fake('local');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);

        $category = Category::create([
            'slug' => 'smartphones',
            'name_en' => 'Smartphones',
            'name_ar' => 'الهواتف الذكية',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        $user = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Bulk Import Merchant',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر جملة',
            nameEn: 'Bulk Store',
        ));

        $existingProduct = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'هاتف قديم',
            'name_en' => 'Samsung Galaxy S24 Ultra',
            'model' => 'SM-S928B',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $existingVariant = ProductVariant::create([
            'product_id' => $existingProduct->id,
            'gtin' => '8806095309613',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);

        $csv = implode("\n", [
            'Product Name (EN),Barcode / GTIN,Category,Price,Stock Quantity',
            'Samsung Galaxy S24 Ultra,8806095309613,Smartphones,52000,5',
            'Brand New Unique Phone,,Smartphones,9000,3',
            ',12345,Smartphones,-5,abc',
        ]);

        $path = 'bulk-imports/test.csv';
        Storage::disk('local')->put($path, $csv);

        $import = BulkProductImport::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'user_id' => $user->id,
            'original_filename' => 'test.csv',
            'stored_path' => $path,
            'file_format' => 'csv',
            'file_hash' => hash('sha256', $csv),
            'status' => 'uploaded',
        ]);

        app(AnalyzeBulkProductImportJob::class, ['importId' => $import->id])->handle(
            app(SpreadsheetReader::class),
            app(BulkRowValidator::class),
            app(RelevantProductsMatcher::class),
            app(BarcodeLookupService::class),
        );

        $import->refresh();
        $this->assertSame('ready_for_review', $import->status);
        $this->assertSame(3, $import->total_rows);
        $this->assertSame(1, $import->matched_rows);
        $this->assertSame(1, $import->error_rows);

        // Execute twice to prove idempotency
        $execJob = new ExecuteBulkProductImportJob($import->id);
        $execJob->handle(
            app(CreateListing::class),
            app(ProposeProduct::class),
            app(DetectBrandFromTitle::class),
        );
        $execJob->handle(
            app(CreateListing::class),
            app(ProposeProduct::class),
            app(DetectBrandFromTitle::class),
        );

        $import->refresh();
        $this->assertSame('completed', $import->status);
        $this->assertSame(2, $import->imported_rows);
        $this->assertSame(1, Listing::where('store_id', $store->id)->where('product_variant_id', $existingVariant->id)->count());
        $this->assertSame(2, Listing::where('store_id', $store->id)->count());

        // Delete the import and verify listings + orphaned provisional product are removed,
        // while the shared active canonical product stays untouched.
        $stats = $import->deleteWithImportedData();
        $this->assertSame(2, $stats['deleted_listings']);
        $this->assertSame(1, $stats['deleted_products']);
        $this->assertDatabaseMissing('bulk_product_imports', ['id' => $import->id]);
        $this->assertSame(0, Listing::where('store_id', $store->id)->count());
        $this->assertDatabaseHas('products', ['id' => $existingProduct->id]);
    }
}
