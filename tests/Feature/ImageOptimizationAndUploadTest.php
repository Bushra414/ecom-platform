<?php

namespace Tests\Feature;

use App\Jobs\OptimizeImageVariantsJob;
use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingMedia;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use App\Services\Images\ImageOptimizationService;
use App\Services\Images\ImageUploadService;
use App\Services\ProductImageResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ImageOptimizationAndUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
    }

    public function test_validates_rejects_svg_corrupted_oversized_and_pixel_bomb_images(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $service = app(ImageUploadService::class);

        // 1. Reject SVG
        $svg = UploadedFile::fake()->createWithContent('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        try {
            $service->upload($svg, 'products', 'test-1');
            $this->fail('Expected SVG upload to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image', $e->errors());
        }

        // 2. Reject corrupted image masquerading as .jpg
        $corrupted = UploadedFile::fake()->createWithContent('fake.jpg', 'not-a-real-jpeg-binary');
        try {
            $service->upload($corrupted, 'products', 'test-1');
            $this->fail('Expected corrupted upload to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image', $e->errors());
        }

        // 3. Reject oversized file above config limit
        config()->set('images.max_upload_kb', 1);
        $large = UploadedFile::fake()->createWithContent('big.jpg', str_repeat('A', 2048));
        try {
            $service->upload($large, 'products', 'test-1');
            $this->fail('Expected oversized upload to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image', $e->errors());
        }
        config()->set('images.max_upload_kb', 8192);

        // 4. Reject decompression bomb / excessive dimensions
        if (extension_loaded('gd')) {
            config()->set('images.max_width', 100);
            config()->set('images.max_height', 100);
            $hugeDim = UploadedFile::fake()->image('huge.png', 200, 200);
            try {
                $service->upload($hugeDim, 'products', 'test-1');
                $this->fail('Expected oversized dimensions to be rejected.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('image', $e->errors());
            }
        }
    }

    public function test_optimizes_jpeg_and_transparent_png_into_variants_or_safe_fallback(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $service = app(ImageUploadService::class);
        $optimizer = app(ImageOptimizationService::class);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $upload = $optimizer->hasDriver()
            ? UploadedFile::fake()->image('camera.jpg', 2000, 1000)
            : UploadedFile::fake()->createWithContent('camera.png', $pngBytes);
        $result = $service->upload($upload, 'products', 'prod-101');

        $this->assertNotEmpty($result['object_key']);
        $this->assertTrue(Storage::disk('public')->exists($result['object_key']));
        $this->assertNull($result['original_key']);

        if ($optimizer->hasDriver()) {
            $this->assertArrayHasKey('thumbnail', $result['variants']);
            $this->assertArrayHasKey('card', $result['variants']);
            $this->assertArrayHasKey('detail', $result['variants']);
            $this->assertArrayHasKey('zoom', $result['variants']);

            $thumbInfo = getimagesize(Storage::disk('public')->path($result['variants']['thumbnail']));
            $cardInfo = getimagesize(Storage::disk('public')->path($result['variants']['card']));
            $detailInfo = getimagesize(Storage::disk('public')->path($result['variants']['detail']));
            $zoomInfo = getimagesize(Storage::disk('public')->path($result['variants']['zoom']));

            $this->assertSame(150, $thumbInfo[0]);
            $this->assertSame(150, $thumbInfo[1]);
            $this->assertSame(400, $cardInfo[0]);
            $this->assertSame(200, $cardInfo[1]); // 2:1 aspect ratio preserved
            $this->assertSame(1200, $detailInfo[0]);
            $this->assertSame(600, $detailInfo[1]);
            $this->assertSame(1800, $zoomInfo[0]);
            $this->assertSame(900, $zoomInfo[1]);
        }

        // Replace and verify old file is cleaned up
        $replacement = $optimizer->hasDriver()
            ? UploadedFile::fake()->image('logo.png', 800, 800)
            : UploadedFile::fake()->createWithContent('logo.png', $pngBytes);
        $replaced = $service->replace($replacement, $result['object_key'], 'products', 'prod-101');
        $this->assertFalse(Storage::disk('public')->exists($result['object_key']));
        $this->assertTrue(Storage::disk('public')->exists($replaced['object_key']));
    }

    public function test_shared_listing_media_is_not_deleted_when_referenced_by_multiple_listings(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'وسط البلد', 'name_en' => 'Downtown']);
        $market = Market::create(['city_id' => $city->id, 'slug' => 'dt', 'name_ar' => 'سوق', 'name_en' => 'DT', 'status' => 'active']);
        $storeType = StoreType::create(['public_id' => (string) Str::ulid(), 'slug' => 'tech', 'name_ar' => 'تقنية', 'name_en' => 'Tech', 'is_active' => true]);
        $cat = Category::create(['slug' => 'phones', 'name_ar' => 'هواتف', 'name_en' => 'Phones', 'is_active' => true]);

        $merchant = Merchant::create(['public_id' => (string) Str::ulid(), 'display_name' => 'M1', 'business_type' => BusinessType::Retail, 'verification_status' => VerificationStatus::Approved, 'status' => MerchantStatus::Active]);
        $store = Store::create(['public_id' => (string) Str::ulid(), 'merchant_id' => $merchant->id, 'market_id' => $market->id, 'store_type_id' => $storeType->id, 'name_ar' => 'متجر', 'name_en' => 'Store', 'slug' => 's1', 'status' => StoreStatus::Active, 'verification_status' => StoreVerificationStatus::Verified]);
        $product = Product::create(['public_id' => (string) Str::ulid(), 'primary_category_id' => $cat->id, 'name_ar' => 'جهاز', 'name_en' => 'Device', 'catalog_status' => CatalogStatus::Active]);
        $variant1 = ProductVariant::create(['public_id' => (string) Str::ulid(), 'product_id' => $product->id, 'option_signature' => 'v1', 'status' => 'active']);
        $variant2 = ProductVariant::create(['public_id' => (string) Str::ulid(), 'product_id' => $product->id, 'option_signature' => 'v2', 'status' => 'active']);

        $listing1 = Listing::create(['public_id' => (string) Str::ulid(), 'merchant_id' => $merchant->id, 'store_id' => $store->id, 'product_variant_id' => $variant1->id, 'price' => 100, 'stock_quantity' => 5, 'status' => ListingStatus::Active]);
        $listing2 = Listing::create(['public_id' => (string) Str::ulid(), 'merchant_id' => $merchant->id, 'store_id' => $store->id, 'product_variant_id' => $variant2->id, 'price' => 120, 'stock_quantity' => 5, 'status' => ListingStatus::Active]);

        $sharedKey = 'products/p1/01abcdef0123456789abcdefgh/detail.webp';
        Storage::disk('public')->put($sharedKey, 'shared-bytes');

        ListingMedia::create(['listing_id' => $listing1->id, 'object_key' => $sharedKey, 'sort_order' => 0]);
        ListingMedia::create(['listing_id' => $listing2->id, 'object_key' => $sharedKey, 'sort_order' => 0]);

        app(ImageUploadService::class)->delete($sharedKey, 'public');

        $this->assertTrue(Storage::disk('public')->exists($sharedKey));
    }

    public function test_legacy_object_key_and_variant_resolver_fallback(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('listings/legacy-item.jpg', 'legacy-bytes');
        $legacyUrl = ProductImageResolver::resolveVariant('listings/legacy-item.jpg', 'card');
        $this->assertStringContainsString('listings/legacy-item.jpg', $legacyUrl);

        $variants = ['card' => 'products/p1/abc/card.webp', 'detail' => 'products/p1/abc/detail.webp'];
        Storage::disk('public')->put($variants['card'], 'card-bytes');
        Storage::disk('public')->put($variants['detail'], 'detail-bytes');

        $cardUrl = ProductImageResolver::resolveVariant($variants['detail'], 'card', $variants);
        $this->assertStringContainsString('products/p1/abc/card.webp', $cardUrl);

        $srcset = ProductImageResolver::resolveSrcset($variants['detail'], $variants);
        $this->assertStringContainsString('400w', $srcset);
        $this->assertStringContainsString('1200w', $srcset);
    }

    public function test_queue_dispatch_when_queue_enabled_and_non_sync(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Queue::fake();

        if (! app(ImageOptimizationService::class)->hasDriver()) {
            $this->markTestSkipped('GD/Imagick driver not enabled in PHP runtime.');
        }

        config()->set('images.queue_enabled', true);
        config()->set('queue.default', 'database');

        $jpeg = UploadedFile::fake()->image('queued.jpg', 600, 600);
        app(ImageUploadService::class)->upload($jpeg, 'products', 'prod-q');

        Queue::assertPushed(OptimizeImageVariantsJob::class);
    }

    public function test_unauthorized_user_cannot_upload_merchant_product_or_store_images(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->post('/merchant/products/create', [])->assertStatus(403);
        $this->actingAs($customer)->post('/merchant/stores', [])->assertStatus(403);
    }
}
