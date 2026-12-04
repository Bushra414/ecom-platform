<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogCategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_tree_excludes_inactive_categories_and_loads_nested_children(): void
    {
        $root = Category::create([
            'slug' => 'electronics',
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $sub = Category::create([
            'parent_id' => $root->id,
            'slug' => 'mobile-phones',
            'name_ar' => 'موبايلات',
            'name_en' => 'Mobile Phones',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Category::create([
            'parent_id' => $sub->id,
            'slug' => 'smartphones',
            'name_ar' => 'هواتف ذكية',
            'name_en' => 'Smartphones',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Category::create([
            'parent_id' => $root->id,
            'slug' => 'hidden-sub',
            'name_ar' => 'مخفي',
            'name_en' => 'Hidden Sub',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $res = $this->getJson('/api/v1/categories?tree=1')->assertOk();

        $res->assertJsonCount(1, 'data');
        $res->assertJsonCount(1, 'data.0.children');
        $res->assertJsonPath('data.0.children.0.slug', 'mobile-phones');
        $res->assertJsonPath('data.0.children.0.children.0.slug', 'smartphones');

        // Second request hits the cache and must still return plain arrays for nested children
        $cachedRes = $this->getJson('/api/v1/categories?tree=1')->assertOk();
        $cachedRes->assertJsonPath('data.0.children.0.slug', 'mobile-phones');
        $cachedRes->assertJsonPath('data.0.children.0.children.0.slug', 'smartphones');
        $this->assertIsArray($cachedRes->json('data.0.children'));
        $this->assertArrayNotHasKey('__PHP_Incomplete_Class_Name', $cachedRes->json('data.0.children'));
    }

    public function test_catalog_search_scopes_to_selected_subcategory_and_returns_sibling_metadata(): void
    {
        $root = Category::create([
            'slug' => 'electronics',
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'is_active' => true,
        ]);

        $phonesCat = Category::create([
            'parent_id' => $root->id,
            'slug' => 'smartphones',
            'name_ar' => 'هواتف ذكية',
            'name_en' => 'Smartphones',
            'is_active' => true,
        ]);

        $tabletsCat = Category::create([
            'parent_id' => $root->id,
            'slug' => 'tablets',
            'name_ar' => 'تابلت',
            'name_en' => 'Tablets',
            'is_active' => true,
        ]);

        $brand = Brand::create(['name' => 'Samsung', 'slug' => 'samsung']);
        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::create([
            'governorate_id' => $gov->id,
            'name_ar' => 'وسط البلد',
            'name_en' => 'Downtown',
            'slug' => 'downtown',
        ]);
        $market = Market::create([
            'city_id' => $city->id,
            'name_ar' => 'الموسكي',
            'name_en' => 'El Mosky',
            'slug' => 'el-mosky',
        ]);
        $user = User::factory()->create();
        $merchant = Merchant::create([
            'owner_user_id' => $user->id,
            'display_name' => 'Cairo Tech',
            'legal_name' => 'Cairo Tech LLC',
            'status' => MerchantStatus::Active,
        ]);
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'متجر تك',
            'name_en' => 'Tech Store',
            'slug' => 'tech-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $phoneProduct = Product::create([
            'primary_category_id' => $phonesCat->id,
            'brand_id' => $brand->id,
            'slug' => 'galaxy-a55',
            'name_ar' => 'جالاكسي A55',
            'name_en' => 'Galaxy A55',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $phoneVariant = ProductVariant::create([
            'product_id' => $phoneProduct->id,
            'canonical_sku' => 'GAL-A55',
            'status' => 'active',
        ]);
        Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $phoneVariant->id,
            'title' => 'Galaxy A55',
            'price' => 18000,
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $tabletProduct = Product::create([
            'primary_category_id' => $tabletsCat->id,
            'brand_id' => $brand->id,
            'slug' => 'galaxy-tab-s9',
            'name_ar' => 'جالاكسي تاب S9',
            'name_en' => 'Galaxy Tab S9',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $tabletVariant = ProductVariant::create([
            'product_id' => $tabletProduct->id,
            'canonical_sku' => 'GAL-TABS9',
            'status' => 'active',
        ]);
        Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $tabletVariant->id,
            'title' => 'Galaxy Tab S9',
            'price' => 25000,
            'stock_quantity' => 3,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $res = $this->getJson('/api/v1/catalog/search?category_id='.$phonesCat->id)->assertOk();

        $res->assertJsonCount(1, 'data');
        $res->assertJsonPath('data.0.slug', 'galaxy-a55');
        $res->assertJsonCount(2, 'meta.siblings');
        $res->assertJsonPath('meta.parent_category.slug', 'electronics');
    }
}
