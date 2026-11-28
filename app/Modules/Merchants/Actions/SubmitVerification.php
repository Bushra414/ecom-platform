<?php

namespace App\Modules\Merchants\Actions;

use App\Models\User;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantDocument;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitVerification
{
    /**
     * @param  array<array{file: UploadedFile, document_type: string}>  $documents
     */
    public function execute(Merchant $merchant, User $uploader, array $documents, ?Store $targetStore = null): Merchant
    {
        return DB::transaction(function () use ($merchant, $uploader, $documents, $targetStore): Merchant {
            $crKey = null;

            foreach ($documents as $docItem) {
                /** @var UploadedFile $file */
                $file = $docItem['file'];
                $docType = $docItem['document_type'];

                $extension = $file->extension();
                $filename = (string) Str::ulid().($extension ? '.'.$extension : '');
                $path = $file->storeAs("verification/{$merchant->public_id}", $filename, 'local');

                MerchantDocument::create([
                    'merchant_id' => $merchant->id,
                    'document_type' => $docType,
                    'private_object_key' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'file_size_bytes' => $file->getSize(),
                    'status' => 'pending',
                    'uploaded_by' => $uploader->id,
                ]);

                if ($docType === 'commercial_register') {
                    $crKey = $path;
                }
            }

            $merchant->update([
                'verification_status' => VerificationStatus::Pending,
            ]);

            $store = $targetStore ?? $merchant->stores()->first();
            if ($store) {
                $storeUpdate = [
                    'verification_status' => StoreVerificationStatus::PendingVerification,
                ];
                if ($crKey) {
                    $storeUpdate['license_document_key'] = $crKey;
                }
                $store->update($storeUpdate);
            }

            if ($merchant->onboarding) {
                $merchant->onboarding->update([
                    'verification_submitted' => true,
                ]);
            }

            return $merchant->fresh(['documents', 'onboarding', 'stores']);
        });
    }
}
