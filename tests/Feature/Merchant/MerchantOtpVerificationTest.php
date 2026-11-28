<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use App\Modules\Stores\Services\EvaluateStorePublicationEligibility;
use App\Services\OtpService;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MerchantOtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        $this->merchantUser = User::factory()->create([
            'phone' => '+201099887766',
            'phone_verified_at' => null,
            'email_verified_at' => null,
        ]);
        $this->merchantUser->assignRole('merchant');

        $this->merchant = app(CreateMerchant::class)->execute($this->merchantUser, new CreateMerchantData(
            displayName: 'OTP Store',
            legalName: 'OTP Store LLC',
            businessType: BusinessType::Retail
        ));
    }

    public function test_send_and_verify_phone_otp(): void
    {
        $this->actingAs($this->merchantUser);

        $otpService = app(OtpService::class);
        $res = $otpService->generate($this->merchantUser, 'phone', '+201099887766');
        $this->assertNotEmpty($res['code']);

        $code = $res['code'];

        // Verify invalid code throws validation exception
        $failed = false;
        try {
            $otpService->verify($this->merchantUser, 'phone', '000000');
        } catch (ValidationException $e) {
            $failed = true;
        }
        $this->assertTrue($failed);

        // Verify correct code passes
        $verified = $otpService->verify($this->merchantUser, 'phone', $code);
        $this->assertTrue($verified);

        $this->merchantUser->refresh();
        $this->assertNotNull($this->merchantUser->phone_verified_at);
    }

    public function test_unverified_phone_blocks_store_publication(): void
    {
        $market = Market::first();
        $storeType = StoreType::first();

        $store = Store::create([
            'merchant_id' => $this->merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'unverified-phone-store',
            'name_ar' => 'متجر بدون هاتف موثق',
            'name_en' => 'Unverified Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $eligibilityService = app(EvaluateStorePublicationEligibility::class);

        // When OTP is paused (default), unverified phone does not block store publication
        config()->set('services.otp.enabled', false);
        $pausedResult = $eligibilityService->evaluate($store);
        $this->assertNotContains('MERCHANT_PHONE_NOT_VERIFIED', $pausedResult['blockers']);

        // When OTP is enabled, unverified phone blocks store publication
        config()->set('services.otp.enabled', true);
        $result = $eligibilityService->evaluate($store);

        $this->assertFalse($result['eligible']);
        $this->assertContains('MERCHANT_PHONE_NOT_VERIFIED', $result['blockers']);
    }
}
