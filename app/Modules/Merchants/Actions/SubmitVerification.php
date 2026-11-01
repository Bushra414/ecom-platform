<?php

namespace App\Modules\Merchants\Actions;

use App\Models\User;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitVerification
{
    /**
     * @param  array<array{file: UploadedFile, document_type: string}>  $documents
     */
    public function execute(Merchant $merchant, User $uploader, array $documents): Merchant
    {
        return DB::transaction(function () use ($merchant, $uploader, $documents): Merchant {
            foreach ($documents as $docItem) {
                /** @var UploadedFile $file */
                $file = $docItem['file'];
                $docType = $docItem['document_type'];

                $extension = $file->getClientOriginalExtension();
                $filename = (string) Str::ulid().($extension ? '.'.$extension : '');
                $path = $file->storeAs("verification/{$merchant->public_id}", $filename, 'local');

                MerchantDocument::create([
                    'merchant_id' => $merchant->id,
                    'document_type' => $docType,
                    'private_object_key' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size_bytes' => $file->getSize(),
                    'status' => 'pending',
                    'uploaded_by' => $uploader->id,
                ]);
            }

            $merchant->update([
                'verification_status' => VerificationStatus::Pending,
            ]);

            if ($merchant->onboarding) {
                $merchant->onboarding->update([
                    'verification_submitted' => true,
                ]);
            }

            return $merchant->fresh(['documents', 'onboarding']);
        });
    }
}
