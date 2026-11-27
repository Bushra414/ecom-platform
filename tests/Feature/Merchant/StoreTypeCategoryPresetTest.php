<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTypeCategoryPresetTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Merchant $merchant;

    private StoreType $mobileType;

    private StoreType $gamingType;

    private Category $smartphonesCat;

    private Category $gamingCat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        $this->mobileType = StoreType::where('slug', 'mobiles-computers')->first();
        $this->gamingType = StoreType::where('slug', 'gaming-store')->first();
        $this->smartphonesCat = Category::where('slug', 'smartphones')->first();
        $this->gamingCat = Category::where('slug', 'gaming-consoles')->first();

        $this->merchantUser = User::factory()->create([
            'phone' => '+201012345678',
            'phone_verified_at' => now(),
        ]);
        $this->merchantUser->assignRole('merchant');

        $this->merchant = app(CreateMerchant::class)->execute($this->merchantUser, new CreateMerchantData(
            displayName: 'Tech Store',
            legalName: 'Tech Store LLC',
            businessType: BusinessType::Retail
        ));
        $this->merchant->verification_status = VerificationStatus::Approved;
        $this->merchant->save();
    }

    public function test_store_type_preset_categories_are_resolved(): void
    {
        $presetIds = $this->mobileType->getPresetCategoryIds();
        $this->assertNotEmpty($presetIds);
        $this->assertContains($this->smartphonesCat->id, $presetIds);
        $this->assertNotContains($this->gamingCat->id, $presetIds);
    }

    public function test_submitting_disallowed_category_for_store_fails_validation(): void
    {
        $market = Market::first();
        $store = Store::create([
            'merchant_id' => $this->merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $this->mobileType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'test-mobile-store',
            'name_ar' => 'متجر موبايل',
            'name_en' => 'Mobile Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $this->actingAs($this->merchantUser);

        $response = $this->put(route('merchant.stores.update', $store), [
            'name_ar' => 'متجر موبايل معدل',
            'name_en' => 'Updated Mobile Store',
            'address_text' => '10 Abdel Aziz Street, Cairo',
            'category_ids' => [$this->gamingCat->id], // Gaming is NOT allowed for mobiles-computers
        ]);

        $response->assertSessionHasErrors(['category_ids']);
    }

    public function test_submitting_allowed_preset_category_succeeds(): void
    {
        $market = Market::first();
        $store = Store::create([
            'merchant_id' => $this->merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $this->mobileType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'test-mobile-store-2',
            'name_ar' => 'متجر موبايل 2',
            'name_en' => 'Mobile Store 2',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $this->actingAs($this->merchantUser);

        $response = $this->put(route('merchant.stores.update', $store), [
            'name_ar' => 'متجر موبايل صالح',
            'name_en' => 'Valid Mobile Store',
            'address_text' => '10 Abdel Aziz Street, Cairo',
            'category_ids' => [$this->smartphonesCat->id],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'name_en' => 'Valid Mobile Store',
        ]);
    }
}
