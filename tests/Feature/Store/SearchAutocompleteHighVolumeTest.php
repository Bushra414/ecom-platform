<?php

namespace Tests\Feature\Store;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchAutocompleteHighVolumeTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private Brand $samsung;

    private Brand $apple;

    private Category $smartphones;

    protected function setUp(): void
    {
        parent::setUp();

        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo', 'slug' => 'cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'وسط البلد', 'name_en' => 'Downtown']);
        $market = Market::create([
            'city_id' => $city->id,
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'status' => 'active',
        ]);

        $owner = User::factory()->create();
        $merchant = Merchant::create([
            'user_id' => $owner->id,
            'display_name' => 'Scale Electronics',
            'business_type' => BusinessType::Retail,
        ]);

        $this->store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'governorate_id' => $gov->id,
            'city_id' => $city->id,
            'name_ar' => 'متجر السكيل',
            'name_en' => 'Scale Store',
            'slug' => 'scale-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $this->samsung = Brand::create(['name' => 'Samsung', 'slug' => 'samsung']);
        $this->apple = Brand::create(['name' => 'Apple', 'slug' => 'apple']);

        $electronics = Category::create([
            'name_ar' => 'الإلكترونيات',
            'name_en' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $mobileGroup = Category::create([
            'parent_id' => $electronics->id,
            'name_ar' => 'الهواتف',
            'name_en' => 'Mobile Phones',
            'slug' => 'mobile-phones',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->smartphones = Category::create([
            'parent_id' => $mobileGroup->id,
            'name_ar' => 'هواتف ذكية',
            'name_en' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function seedHighVolumeCatalog(int $count = 520): void
    {
        $now = now();
        $products = [];
        for ($i = 1; $i <= $count; $i++) {
            $isSamsung = $i % 2 === 0;
            $products[] = [
                'public_id' => (string) Str::ulid(),
                'slug' => ($isSamsung ? 'samsung-galaxy-edition-' : 'apple-iphone-edition-').$i,
                'brand_id' => $isSamsung ? $this->samsung->id : $this->apple->id,
                'primary_category_id' => $this->smartphones->id,
                'name_en' => ($isSamsung ? 'Samsung Galaxy Edition ' : 'Apple iPhone Edition ').$i,
                'name_ar' => ($isSamsung ? 'سامسونج جالاكسي إصدار ' : 'آيفون إصدار ').$i,
                'model' => 'MOD-'.$i,
                'catalog_status' => CatalogStatus::Active->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($products, 200) as $chunk) {
            DB::table('products')->insert($chunk);
        }

        $productIds = DB::table('products')->pluck('id');
        $variants = [];
        foreach ($productIds as $pid) {
            $variants[] = [
                'public_id' => (string) Str::ulid(),
                'product_id' => $pid,
                'option_signature' => 'default',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($variants, 200) as $chunk) {
            DB::table('product_variants')->insert($chunk);
        }

        $variantIds = DB::table('product_variants')->pluck('id');
        $listings = [];
        foreach ($variantIds as $idx => $vid) {
            $listings[] = [
                'public_id' => (string) Str::ulid(),
                'merchant_id' => $this->store->merchant_id,
                'store_id' => $this->store->id,
                'product_variant_id' => $vid,
                'price' => 10000 + ($idx * 25),
                'currency' => 'EGP',
                'stock_quantity' => 10,
                'status' => ListingStatus::Active->value,
                'visibility' => ListingVisibility::Public->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($listings, 200) as $chunk) {
            DB::table('listings')->insert($chunk);
        }
    }

    public function test_suggestions_handles_500_plus_products_with_bounded_queries_and_zero_db_hits_on_cache(): void
    {
        Cache::flush();
        $this->seedHighVolumeCatalog(520);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $coldResponse = $this->getJson('/search/suggestions?q=Samsung');
        $coldQueries = count(DB::getQueryLog());

        $coldResponse->assertStatus(200)
            ->assertJsonStructure(['brands', 'categories', 'stores', 'products', 'popular'])
            ->assertJsonCount(6, 'products');

        $this->assertLessThanOrEqual(10, $coldQueries, "Expected <= 10 DB queries on cold cache, got {$coldQueries}");

        // Warm cache hit with different casing and trailing whitespace must execute 0 DB queries
        DB::flushQueryLog();
        $warmResponse = $this->getJson('/search/suggestions?q=SAMSUNG%20');
        $warmQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $warmResponse->assertStatus(200)
            ->assertJsonCount(6, 'products');
        $this->assertSame(0, $warmQueries, 'Expected 0 DB queries on warm cache hit');
    }

    public function test_single_character_query_searches_products_from_first_letter(): void
    {
        Cache::flush();
        $this->seedHighVolumeCatalog(10);

        $response = $this->getJson('/search/suggestions?q=S');

        $response->assertStatus(200)
            ->assertJsonStructure(['brands', 'categories', 'stores', 'products', 'popular'])
            ->assertJsonCount(5, 'products');
    }

    public function test_search_records_most_searched_terms_and_surfaces_them(): void
    {
        Cache::flush();
        $this->seedHighVolumeCatalog(6);

        $this->get('/search?q=Galaxy')->assertStatus(200);
        $this->get('/search?q=galaxy')->assertStatus(200);
        $this->get('/search?q=iPhone')->assertStatus(200);

        $this->assertDatabaseHas('popular_searches', [
            'normalized_term' => 'galaxy',
            'search_count' => 2,
        ]);
        $this->assertDatabaseHas('popular_searches', [
            'normalized_term' => 'iphone',
            'search_count' => 1,
        ]);

        $emptyQueryResponse = $this->getJson('/search/suggestions?q=');
        $emptyQueryResponse->assertStatus(200)
            ->assertJsonCount(2, 'popular')
            ->assertJsonPath('popular.0.count', 2);

        $firstLetterResponse = $this->getJson('/search/suggestions?q=g');
        $firstLetterResponse->assertStatus(200)
            ->assertJsonCount(1, 'popular')
            ->assertJsonPath('popular.0.count', 2);
    }

    public function test_header_renders_autocomplete_containers_and_rate_limit_is_attached(): void
    {
        $route = Route::getRoutes()->getByName('search.suggestions');
        $this->assertNotNull($route);
        $this->assertContains('throttle:90,1', $route->gatherMiddleware());

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('data-search-dropdown', false);
        $home->assertSee('data-suggestions-url', false);
        $home->assertSee('data-search-loader', false);
    }
}
