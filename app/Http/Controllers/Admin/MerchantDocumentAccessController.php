<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\MerchantDocument;
use App\Modules\Stores\Models\Store;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MerchantDocumentAccessController extends Controller
{
    /**
     * Preview an uploaded KYC document inline (image, pdf).
     */
    public function preview(MerchantDocument $document): Response
    {
        $disk = $this->resolveDisk($document);

        return Storage::disk($disk)->response(
            $document->private_object_key,
            $document->original_filename,
            [
                'Content-Type' => $document->mime_type ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    /**
     * Download an uploaded KYC document.
     */
    public function download(MerchantDocument $document): Response
    {
        $disk = $this->resolveDisk($document);

        return Storage::disk($disk)->download(
            $document->private_object_key,
            $document->original_filename
        );
    }

    /**
     * Preview an uploaded store photo (storefront, interior, logo).
     */
    public function previewStorePhoto(Store $store, string $type = 'storefront'): Response
    {
        $key = match ($type) {
            'storefront' => $store->storefront_photo_key,
            'interior' => $store->interior_photo_key,
            'logo' => $store->logo_key,
            default => null,
        };

        if (! $key || ! Storage::disk('local')->exists($key)) {
            abort(404, 'Store photo not found on disk.');
        }

        return Storage::disk('local')->response($key);
    }

    /**
     * Determine which disk holds the document file.
     */
    private function resolveDisk(MerchantDocument $document): string
    {
        if (Storage::disk('local')->exists($document->private_object_key)) {
            return 'local';
        }

        if (Storage::disk('private')->exists($document->private_object_key)) {
            return 'private';
        }

        abort(404, 'Document file not found on disk.');
    }
}
