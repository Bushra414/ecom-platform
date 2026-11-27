<?php

namespace Tests\Feature\Store;

use App\Models\User;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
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
use Tests\TestCase;

class SearchAndBrandCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected Brand $samsung;

    protected Brand $apple;

    protected Category $smartphones;

    protected Category $laptops;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo', 'slug' => 'cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'وسط البلد', 'name_en' => 'Downtown', 'slug' => 'downtown']);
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
            'display_name' => 'Tech World',
            'business_type' => BusinessType::Retail,
        ]);

        $this->store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'governorate_id' => $gov->id,
            'city_id' => $city->id,
            'name_ar' => 'تك وورلد',
            'name_en' => 'Tech World Store',
            'slug' => 'tech-world-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $this->samsung = Brand::create(['name' => 'Samsung', 'slug' => 'samsung']);
        $this->apple = Brand::create(['name' => 'Apple', 'slug' => 'apple']);

        $this->smartphones = Category::create([
            'name_ar' => 'الهواتف الذكية',
            'name_en' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->laptops = Category::create([
            'name_ar' => 'أجهزة اللابتوب',
            'name_en' => 'Laptops',
            'slug' => 'laptops',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $phoneRamAttr = CategoryAttribute::create([
            'category_id' => $this->smartphones->id,
            'code' => 'ram',
            'name_ar' => 'الذاكرة العشوائية',
            'name_en' => 'RAM',
            'type' => AttributeInputType::Select,
            'unit' => 'GB',
            'is_active' => true,
            'is_filter' => true,
            'filter_type' => 'checkbox',
            'filter_order' => 1,
            'is_searchable' => true,
        ]);

        $phone5gAttr = CategoryAttribute::create([
            'category_id' => $this->smartphones->id,
            'code' => 'supports_5g',
            'name_ar' => 'دعم 5G',
            'name_en' => '5G Network',
            'type' => AttributeInputType::Boolean,
            'is_active' => true,
            'is_filter' => true,
            'filter_type' => 'boolean_pill',
            'filter_order' => 2,
        ]);

        $laptopGpuAttr = CategoryAttribute::create([
            'category_id' => $this->laptops->id,
            'code' => 'gpu',
            'name_ar' => 'كرت الشاشة',
            'name_en' => 'Graphics Card',
            'type' => AttributeInputType::Text,
            'is_active' => true,
            'is_filter' => true,
            'filter_type' => 'checkbox',
            'filter_order' => 1,
        ]);

        // 1. Samsung Galaxy S25 Ultra (Smartphone, 12GB RAM, 5G, 45000 EGP)
        $s25 = $this->createActiveProduct($this->samsung, $this->smartphones, 'Samsung Galaxy S25 Ultra', 'جالاكسي S25 ألترا', 'SM-S938', 45000);
        ProductAttributeValue::create(['product_id' => $s25->id, 'category_attribute_id' => $phoneRamAttr->id, 'value_text_en' => '12GB']);
        ProductAttributeValue::create(['product_id' => $s25->id, 'category_attribute_id' => $phone5gAttr->id, 'value_boolean' => true]);

        // 2. Samsung Galaxy A55 (Smartphone, 8GB RAM, 5G=false, 18000 EGP)
        $a55 = $this->createActiveProduct($this->samsung, $this->smartphones, 'Samsung Galaxy A55', 'جالاكسي A55', 'SM-A556', 18000);
        ProductAttributeValue::create(['product_id' => $a55->id, 'category_attribute_id' => $phoneRamAttr->id, 'value_text_en' => '8GB']);
        ProductAttributeValue::create(['product_id' => $a55->id, 'category_attribute_id' => $phone5gAttr->id, 'value_boolean' => false]);

        // 3. Samsung Galaxy Book4 (Laptop, RTX 4060, 62000 EGP)
        $book4 = $this->createActiveProduct($this->samsung, $this->laptops, 'Samsung Galaxy Book4 Pro', 'جالاكسي بوك 4 برو', 'NP940', 62000);
        ProductAttributeValue::create(['product_id' => $book4->id, 'category_attribute_id' => $laptopGpuAttr->id, 'value_text_en' => 'Intel Arc']);

        // 4. Apple iPhone 16 Pro (Smartphone, no optional specs filled to verify discoverability, 58000 EGP)
        $this->createActiveProduct($this->apple, $this->smartphones, 'Apple iPhone 16 Pro', 'آيفون 16 برو', 'A3293', 58000);
    }

    private function createActiveProduct(Brand $brand, Category $category, string $nameEn, string $nameAr, string $model, float $price): Product
    {
        $product = Product::create([
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_en' => $nameEn,
            'name_ar' => $nameAr,
            'model' => $model,
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => 'default',
            'status' => 'active',
        ]);

        Listing::create([
            'merchant_id' => $this->store->merchant_id,
            'store_id' => $this->store->id,
            'product_variant_id' => $variant->id,
            'price' => $price,
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        return $product;
    }

    public function test_search_page_displays_matching_products_query_heading_and_brand_discovery(): void
    {
        $response = $this->get('/search?q=Galaxy');

        $response->assertStatus(200);
        $response->assertSee('Galaxy');
        $response->assertSee('Samsung Galaxy S25 Ultra');
        $response->assertSee('Samsung Galaxy A55');
        $response->assertSee('Samsung Galaxy Book4 Pro');
        $response->assertDontSee('Apple iPhone 16 Pro');
        $response->assertSee(route('brands.show', ['slug' => 'samsung']));
    }

    public function test_search_supports_arabic_route_and_empty_state(): void
    {
        $response = $this->get('/ar/search?q=NonExistentProductXYZ');

        $response->assertStatus(200);
        $response->assertSee('NonExistentProductXYZ');
        $response->assertSee('لم يتم العثور على منتجات مطابقة');
        $response->assertSee('Samsung');
    }

    public function test_brand_page_uses_database_relationship_across_categories(): void
    {
        $response = $this->get('/brands/samsung');

        $response->assertStatus(200);
        $response->assertSee('Samsung');
        $response->assertSee('Samsung Galaxy S25 Ultra');
        $response->assertSee('Samsung Galaxy A55');
        $response->assertSee('Samsung Galaxy Book4 Pro');
        $response->assertDontSee('Apple iPhone 16 Pro');
    }

    public function test_dynamic_category_aware_filters_adapt_to_selected_category(): void
    {
        // When Smartphones category is selected, Smartphone specs (RAM, 5G Network) appear, not Laptop specs (Graphics Card)
        $smartphonesResp = $this->get('/brands/samsung?category=smartphones');
        $smartphonesResp->assertStatus(200);
        $smartphonesResp->assertSee('RAM');
        $smartphonesResp->assertSee('5G Network');
        $smartphonesResp->assertDontSee('Graphics Card');
        $smartphonesResp->assertSee('Samsung Galaxy S25 Ultra');
        $smartphonesResp->assertDontSee('Samsung Galaxy Book4 Pro');

        // Filtering by RAM=12GB & 5G=1 narrows results accurately
        $filteredResp = $this->get('/brands/samsung?category=smartphones&attr[ram][]=12GB&attr[supports_5g]=1');
        $filteredResp->assertStatus(200);
        $filteredResp->assertSee('Samsung Galaxy S25 Ultra');
        $filteredResp->assertDontSee('Samsung Galaxy A55');

        // When Laptops category is selected, Laptop specs (Graphics Card) appear, not Smartphone specs
        $laptopsResp = $this->get('/brands/samsung?category=laptops');
        $laptopsResp->assertStatus(200);
        $laptopsResp->assertSee('Graphics Card');
        $laptopsResp->assertSee('Intel Arc');
        $laptopsResp->assertDontSee('5G Network');
        $laptopsResp->assertSee('Samsung Galaxy Book4 Pro');
        $laptopsResp->assertDontSee('Samsung Galaxy S25 Ultra');
    }

    public function test_products_with_missing_optional_specs_remain_discoverable_when_unfiltered(): void
    {
        $response = $this->get('/search?q=iPhone');

        $response->assertStatus(200);
        $response->assertSee('Apple iPhone 16 Pro');
    }

    public function test_sorting_options_work_with_search_and_filters(): void
    {
        $asc = $this->get('/search?q=Galaxy&sort=price_asc');
        $asc->assertStatus(200);
        $asc->assertSeeInOrder(['Samsung Galaxy A55', 'Samsung Galaxy S25 Ultra', 'Samsung Galaxy Book4 Pro']);

        $desc = $this->get('/search?q=Galaxy&sort=price_desc');
        $desc->assertStatus(200);
        $desc->assertSeeInOrder(['Samsung Galaxy Book4 Pro', 'Samsung Galaxy S25 Ultra', 'Samsung Galaxy A55']);

        $bestSelling = $this->get('/search?q=Galaxy&sort=best_selling');
        $bestSelling->assertStatus(200);
    }

    public function test_search_suggestions_returns_structured_products_only_and_popular_key(): void
    {
        $response = $this->getJson('/search/suggestions?q=Sam');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'brands',
                'categories',
                'products' => [['public_id', 'title', 'brand', 'price', 'thumbnail', 'url']],
                'terms',
                'popular',
            ])
            ->assertJsonCount(0, 'brands')
            ->assertJsonCount(0, 'categories');
    }

    public function test_product_detail_page_uses_product_name_slug_in_url_and_preserves_public_id_fallback(): void
    {
        $product = Product::where('name_en', 'Samsung Galaxy S25 Ultra')->firstOrFail();
        $this->assertSame('samsung-galaxy-s25-ultra', $product->slug);

        $searchResp = $this->get('/search?q=S25');
        $searchResp->assertStatus(200);
        $searchResp->assertSee(route('products.show', 'samsung-galaxy-s25-ultra'));

        $slugResp = $this->get('/products/samsung-galaxy-s25-ultra');
        $slugResp->assertStatus(200);
        $slugResp->assertSee('Samsung Galaxy S25 Ultra');

        $legacyResp = $this->get('/products/'.$product->public_id);
        $legacyResp->assertStatus(200);
        $legacyResp->assertSee('Samsung Galaxy S25 Ultra');
    }
}
