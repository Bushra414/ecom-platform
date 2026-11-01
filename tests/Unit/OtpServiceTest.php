<?php

namespace Tests\Unit;

use App\Modules\Identity\Otp\Adapters\LogSmsProvider;
use App\Modules\Identity\Otp\Enums\OtpStatus;
use App\Modules\Identity\Otp\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    protected OtpService $otpService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->otpService = new OtpService(new LogSmsProvider);
    }

    public function test_normalizes_egyptian_phone_numbers(): void
    {
        $this->assertEquals('+201012345678', OtpService::normalizePhone('01012345678'));
        $this->assertEquals('+201123456789', OtpService::normalizePhone('201123456789'));
        $this->assertEquals('+201234567890', OtpService::normalizePhone('+201234567890'));
        $this->assertEquals('+201501234567', OtpService::normalizePhone('00201501234567'));
    }

    public function test_creates_challenge_and_verifies_code(): void
    {
        $challenge = $this->otpService->requestChallenge('01011112222');

        $this->assertDatabaseHas('otp_challenges', [
            'phone' => '+201011112222',
            'status' => 'pending',
        ]);

        // Mock test code
        $challenge->update(['code_hash' => Hash::make('123456')]);

        $verified = $this->otpService->verifyChallenge('01011112222', '123456');
        $this->assertEquals(OtpStatus::Verified, $verified->status);
        $this->assertNotNull($verified->verified_at);
    }

    public function test_enforces_cooldown_window(): void
    {
        $this->otpService->requestChallenge('01011113333');

        $this->expectException(ValidationException::class);
        $this->otpService->requestChallenge('01011113333');
    }

    public function test_enforces_max_attempts(): void
    {
        $challenge = $this->otpService->requestChallenge('01011114444');
        $challenge->update(['code_hash' => Hash::make('654321')]);

        for ($i = 0; $i < 3; $i++) {
            try {
                $this->otpService->verifyChallenge('01011114444', '000000');
            } catch (ValidationException $e) {
                // expected wrong code
            }
        }

        $this->expectException(ValidationException::class);
        $this->otpService->verifyChallenge('01011114444', '654321');
    }
}
