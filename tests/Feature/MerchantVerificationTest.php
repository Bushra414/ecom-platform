<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MerchantVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('local');
    }

    public function test_merchant_can_submit_verification_documents(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('merchant-device')->plainTextToken;

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Verified Vendor',
            legalName: 'Verified Vendor Corp',
            businessType: BusinessType::Both
        ));

        $idFile = UploadedFile::fake()->create('national_id.pdf', 500, 'application/pdf');
        $taxFile = UploadedFile::fake()->create('tax_card.jpg', 500, 'image/jpeg');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/merchant/businesses/{$merchant->public_id}/verification-documents", [
                'documents' => [
                    [
                        'file' => $idFile,
                        'document_type' => 'national_id',
                    ],
                    [
                        'file' => $taxFile,
                        'document_type' => 'tax_card',
                    ],
                ],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.verification_status', 'pending');

        $this->assertDatabaseHas('merchant_documents', [
            'merchant_id' => $merchant->id,
            'document_type' => 'national_id',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'verification_submitted' => true,
        ]);
    }

    public function test_admin_can_approve_merchant_verification(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $user = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Vendor To Approve',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $response = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/admin/merchants-verification/{$merchant->public_id}/decisions", [
                'decision' => 'approved',
                'reason' => 'Commercial register and tax card verified with authorities.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.verification_status', 'approved');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'verification_status' => 'approved',
        ]);

        $this->assertDatabaseHas('onboarding_progress', [
            'merchant_id' => $merchant->id,
            'verification_approved' => true,
        ]);
    }

    public function test_admin_can_request_changes_on_merchant_verification(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $user = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: 'Vendor To Fix',
            legalName: null,
            businessType: BusinessType::Retail
        ));

        $response = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson("/api/v1/admin/merchants-verification/{$merchant->public_id}/decisions", [
                'decision' => 'needs_changes',
                'reason' => 'The national ID image is blurry. Please upload a high-resolution scan.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.verification_status', 'needs_changes');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'verification_status' => 'needs_changes',
        ]);
    }
}
