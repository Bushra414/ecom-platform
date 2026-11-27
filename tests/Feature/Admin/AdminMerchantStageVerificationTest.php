<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMerchantStageVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('local');
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create(['name' => 'Reviewer Admin']);
        $admin->assignRole('admin');

        return $admin;
    }

    private function createMerchantWithStore(): Merchant
    {
        $user = User::factory()->create(['name' => 'Store Owner '.fake()->unique()->randomNumber(4)]);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'El-Bostan Electronics',
            legalName: 'El-Bostan Trading LLC',
            businessType: BusinessType::Both,
            description: 'Leading electronics retailer'
        ));

        $gov = Governorate::firstOrCreate(['code' => 'CAI'], ['name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::firstOrCreate(['governorate_id' => $gov->id, 'name_en' => 'Cairo'], ['name_ar' => 'القاهرة']);
        $market = Market::firstOrCreate(['slug' => 'abdel-aziz-st'], [
            'city_id' => $city->id,
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'status' => 'active',
        ]);

        $category = Category::firstOrCreate(['slug' => 'electronics'], [
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'is_active' => true,
        ]);

        app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'معرض البستان الرئيسي',
            nameEn: 'El-Bostan Main Showroom',
            addressText: '15 Abdel Aziz Street, Downtown Cairo',
            plusCode: '8G4P2QC9+XX',
            latitude: 30.0494,
            longitude: 31.2486,
            contactPhone: '+201012345678',
            categoryIds: [$category->id],
        ));

        return $merchant;
    }

    public function test_admin_can_view_verification_show_page_with_stage_order(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithStore();

        $response = $this->actingAs($admin)->get("/admin/merchants/verification/{$merchant->public_id}");

        $response->assertStatus(200);
        $response->assertSee('Stage 1: Commercial Identity');
        $response->assertSee('Stage 2: Physical Storefront');
        $response->assertSee('Stage 3: Official Verification');
        $response->assertSee('Overall Verification Decision');
        $response->assertSee('15 Abdel Aziz Street, Downtown Cairo');
    }

    public function test_admin_can_flag_stage1_as_approved(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithStore();

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/flag", [
            'stage' => 'stage1',
            'decision' => 'approved',
            'notes' => 'Commercial register name and trade model look good.',
        ]);

        $response->assertRedirect("/admin/merchants/verification/{$merchant->public_id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchant_verification_reviews', [
            'merchant_id' => $merchant->id,
            'reviewer_id' => $admin->id,
            'stage' => 'stage1',
            'decision' => 'approved',
            'reason' => 'Commercial register name and trade model look good.',
        ]);
    }

    public function test_admin_can_flag_stage2_as_needs_changes(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithStore();

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/flag", [
            'stage' => 'stage2',
            'decision' => 'needs_changes',
            'notes' => 'Storefront photo is blurry, please provide a clearer signage photo.',
        ]);

        $response->assertRedirect("/admin/merchants/verification/{$merchant->public_id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchant_verification_reviews', [
            'merchant_id' => $merchant->id,
            'reviewer_id' => $admin->id,
            'stage' => 'stage2',
            'decision' => 'needs_changes',
            'reason' => 'Storefront photo is blurry, please provide a clearer signage photo.',
        ]);
    }

    public function test_admin_can_flag_stage3_as_rejected(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithStore();

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/flag", [
            'stage' => 'stage3',
            'decision' => 'rejected',
            'notes' => 'National ID expired.',
        ]);

        $response->assertRedirect("/admin/merchants/verification/{$merchant->public_id}");

        $this->assertDatabaseHas('merchant_verification_reviews', [
            'merchant_id' => $merchant->id,
            'reviewer_id' => $admin->id,
            'stage' => 'stage3',
            'decision' => 'rejected',
            'reason' => 'National ID expired.',
        ]);
    }

    public function test_admin_flag_fails_with_invalid_stage(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithStore();

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/flag", [
            'stage' => 'invalid_stage',
            'decision' => 'approved',
        ]);

        $response->assertSessionHasErrors(['stage']);
    }
}
