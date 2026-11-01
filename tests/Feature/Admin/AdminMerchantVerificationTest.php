<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Actions\SubmitVerification;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantDocument;
use App\Notifications\MerchantVerificationDecided;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMerchantVerificationTest extends TestCase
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

    private function createSuperAdmin(): User
    {
        $superAdmin = User::factory()->create(['name' => 'Super Chief']);
        $superAdmin->assignRole('super_admin');

        return $superAdmin;
    }

    private function createMerchantWithUser(string $name = 'Cairo Tech Mart', ?User $user = null): Merchant
    {
        $user ??= User::factory()->create(['name' => 'Merchant Owner '.fake()->unique()->randomNumber(4)]);
        $user->assignRole('merchant');

        return app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: $name,
            legalName: $name.' LLC',
            businessType: BusinessType::Both
        ));
    }

    public function test_guest_cannot_access_verification_queue(): void
    {
        $response = $this->get('/admin/merchants/verification');

        $response->assertStatus(404);
    }

    public function test_regular_customer_cannot_access_verification_queue(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->get('/admin/merchants/verification');

        $response->assertStatus(404);
    }

    public function test_admin_can_view_verification_queue(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithUser('El-Bostan Electronics');
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $response = $this->actingAs($admin)->get('/admin/merchants/verification');

        $response->assertStatus(200);
        $response->assertViewIs('admin.merchants.verification.index');
        $response->assertSee('El-Bostan Electronics');
        $response->assertSee('Pending Review');
    }

    public function test_super_admin_can_view_verification_queue(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $merchant = $this->createMerchantWithUser('Attaba Trading');
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $response = $this->actingAs($superAdmin)->get('/admin/merchants/verification');

        $response->assertStatus(200);
        $response->assertSee('Attaba Trading');
    }

    public function test_admin_can_filter_queue_by_status(): void
    {
        $admin = $this->createAdmin();

        $pendingMerchant = $this->createMerchantWithUser('Pending Shop');
        $pendingMerchant->update(['verification_status' => VerificationStatus::Pending]);

        $approvedMerchant = $this->createMerchantWithUser('Approved MegaStore');
        $approvedMerchant->update(['verification_status' => VerificationStatus::Approved]);

        // Filter: Pending
        $pendingResponse = $this->actingAs($admin)->get('/admin/merchants/verification?status=pending');
        $pendingResponse->assertStatus(200);
        $pendingResponse->assertSee('Pending Shop');
        $pendingResponse->assertDontSee('Approved MegaStore');

        // Filter: Approved
        $approvedResponse = $this->actingAs($admin)->get('/admin/merchants/verification?status=approved');
        $approvedResponse->assertStatus(200);
        $approvedResponse->assertSee('Approved MegaStore');
        $approvedResponse->assertDontSee('Pending Shop');
    }

    public function test_admin_can_search_merchants_by_name(): void
    {
        $admin = $this->createAdmin();

        $merchantA = $this->createMerchantWithUser('Nile Electronics');
        $merchantB = $this->createMerchantWithUser('Giza Mobiles');

        $response = $this->actingAs($admin)->get('/admin/merchants/verification?status=all&search=Nile');

        $response->assertStatus(200);
        $response->assertSee('Nile Electronics');
        $response->assertDontSee('Giza Mobiles');
    }

    public function test_admin_can_view_merchant_review_detail_page(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $merchant = $this->createMerchantWithUser('Downtown Accessories', $owner);

        // Submit dummy document
        $idFile = UploadedFile::fake()->create('national_id.pdf', 300, 'application/pdf');
        app(SubmitVerification::class)->execute($merchant, $owner, [
            ['file' => $idFile, 'document_type' => 'national_id'],
        ]);

        $response = $this->actingAs($admin)->get("/admin/merchants/verification/{$merchant->public_id}");

        $response->assertStatus(200);
        $response->assertViewIs('admin.merchants.verification.show');
        $response->assertSee('Downtown Accessories');
        $response->assertSee('National Id');
        $response->assertSee('Approve Merchant');
        $response->assertSee('Request Corrections');
        $response->assertSee('Reject Verification');
    }

    public function test_admin_can_approve_merchant_verification(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $merchant = $this->createMerchantWithUser('Approved Market', $owner);
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/decide", [
            'decision' => 'approved',
            'notes' => 'All commercial documents verified and accurate.',
        ]);

        $response->assertRedirect("/admin/merchants/verification/{$merchant->public_id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'verification_status' => 'approved',
        ]);

        $this->assertDatabaseHas('merchant_verification_reviews', [
            'merchant_id' => $merchant->id,
            'reviewer_id' => $admin->id,
            'decision' => 'approved',
            'reason' => 'All commercial documents verified and accurate.',
        ]);

        Notification::assertSentTo($owner, MerchantVerificationDecided::class, function ($notification) use ($merchant) {
            return $notification->merchant->id === $merchant->id
                && $notification->decision === 'approved';
        });
    }

    public function test_admin_can_request_changes_on_merchant_verification(): void
    {
        Notification::fake();

        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $merchant = $this->createMerchantWithUser('Shop Needs Changes', $owner);
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/decide", [
            'decision' => 'needs_changes',
            'notes' => 'Commercial register has expired. Please re-upload current valid certificate.',
        ]);

        $response->assertRedirect("/admin/merchants/verification/{$merchant->public_id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'verification_status' => 'needs_changes',
        ]);

        $this->assertDatabaseHas('merchant_verification_reviews', [
            'merchant_id' => $merchant->id,
            'reviewer_id' => $admin->id,
            'decision' => 'needs_changes',
            'reason' => 'Commercial register has expired. Please re-upload current valid certificate.',
        ]);

        Notification::assertSentTo($owner, MerchantVerificationDecided::class, function ($notification) {
            return $notification->decision === 'needs_changes';
        });
    }

    public function test_admin_can_reject_merchant_verification(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithUser('Fraudulent Shop');
        $merchant->update(['verification_status' => VerificationStatus::Pending]);

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/decide", [
            'decision' => 'rejected',
            'notes' => 'Tax card failed validation against official tax registry.',
        ]);

        $response->assertRedirect("/admin/merchants/verification/{$merchant->public_id}");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'verification_status' => 'rejected',
        ]);

        $this->assertDatabaseHas('merchant_verification_reviews', [
            'merchant_id' => $merchant->id,
            'decision' => 'rejected',
            'reason' => 'Tax card failed validation against official tax registry.',
        ]);
    }

    public function test_reject_or_needs_changes_requires_reviewer_notes(): void
    {
        $admin = $this->createAdmin();
        $merchant = $this->createMerchantWithUser('Empty Notes Shop');

        $response = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/decide", [
            'decision' => 'rejected',
            'notes' => '',
        ]);

        $response->assertSessionHasErrors(['notes']);

        $response2 = $this->actingAs($admin)->post("/admin/merchants/verification/{$merchant->public_id}/decide", [
            'decision' => 'needs_changes',
            'notes' => '',
        ]);

        $response2->assertSessionHasErrors(['notes']);
    }

    public function test_admin_can_preview_and_download_kyc_document(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create();
        $merchant = $this->createMerchantWithUser('File Preview Shop', $owner);

        $testContent = 'Fake PDF content for test';
        Storage::disk('local')->put("verification/{$merchant->public_id}/sample.pdf", $testContent);

        $document = MerchantDocument::create([
            'merchant_id' => $merchant->id,
            'document_type' => 'commercial_register',
            'private_object_key' => "verification/{$merchant->public_id}/sample.pdf",
            'original_filename' => 'sample_cr.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => strlen($testContent),
            'status' => 'pending',
            'uploaded_by' => $owner->id,
        ]);

        // Preview route
        $previewResponse = $this->actingAs($admin)->get("/admin/merchants/verification/documents/{$document->public_id}/preview");
        $previewResponse->assertStatus(200);
        $previewResponse->assertHeader('content-type', 'application/pdf');

        // Download route
        $downloadResponse = $this->actingAs($admin)->get("/admin/merchants/verification/documents/{$document->public_id}/download");
        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('content-disposition');
    }

    public function test_guest_cannot_preview_or_download_kyc_documents(): void
    {
        $owner = User::factory()->create();
        $merchant = $this->createMerchantWithUser('Protected Shop', $owner);

        $document = MerchantDocument::create([
            'merchant_id' => $merchant->id,
            'document_type' => 'national_id',
            'private_object_key' => 'verification/test.jpg',
            'original_filename' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'file_size_bytes' => 100,
            'status' => 'pending',
            'uploaded_by' => $owner->id,
        ]);

        $this->get("/admin/merchants/verification/documents/{$document->public_id}/preview")
            ->assertStatus(404);

        $this->get("/admin/merchants/verification/documents/{$document->public_id}/download")
            ->assertStatus(404);
    }
}
