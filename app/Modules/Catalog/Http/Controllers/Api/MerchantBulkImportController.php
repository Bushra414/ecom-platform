<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\AnalyzeBulkProductImportJob;
use App\Jobs\ExecuteBulkProductImportJob;
use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\BulkImport\BulkImportTemplateGenerator;
use App\Modules\Catalog\Services\BulkImport\BulkRowValidator;
use App\Modules\Catalog\Services\BulkImport\SpreadsheetReader;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Catalog\Services\RelevantProductsMatcher;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantBulkImportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $merchantIds = $request->user()->merchantMemberships()
            ->where('status', 'active')
            ->pluck('merchant_id');

        $imports = BulkProductImport::query()
            ->whereIn('merchant_id', $merchantIds)
            ->with('store:id,public_id,name_en,name_ar')
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $imports->items(),
            'meta' => [
                'current_page' => $imports->currentPage(),
                'last_page' => $imports->lastPage(),
                'total' => $imports->total(),
            ],
        ]);
    }

    public function template(
        Request $request,
        Store $store,
        BulkImportTemplateGenerator $generator,
        CategoryHierarchyService $hierarchyService,
    ) {
        $this->authorize('view', $store);

        $format = strtolower((string) $request->query('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $locale = $request->query('locale', app()->getLocale()) === 'ar' ? 'ar' : 'en';

        $category = null;
        if ($request->filled('category_id')) {
            $candidate = Category::query()
                ->where('is_active', true)
                ->where('is_assignable', true)
                ->find((int) $request->query('category_id'));

            if (! $candidate || ! $store->isCategoryAllowed($candidate)) {
                return response()->json([
                    'message' => 'Selected category is not allowed for this store.',
                ], 422);
            }

            $category = $candidate;
        } else {
            $category = $hierarchyService->resolveDefaultCategoryForStore($store);
            if (! $category) {
                $allowedCatIds = $store->getAllowedCategoryIds();
                $category = ! empty($allowedCatIds)
                    ? Category::query()->where('is_active', true)->where('is_assignable', true)->whereIn('id', $allowedCatIds)->orderBy('sort_order')->first()
                    : null;
            }
        }

        $storeSlug = Str::slug($store->name_en ?: $store->name_ar ?: 'store');
        $catSlug = $category ? Str::slug($category->name_en ?: 'products') : 'products';
        $filenameBase = "{$storeSlug}-{$catSlug}-template-{$locale}";

        if ($format === 'csv') {
            $content = $generator->generateCsv($category, $locale);

            return response($content, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filenameBase}.csv\"",
            ]);
        }

        $tmpPath = $generator->generateXlsxPath($category, $locale);

        return response()->download($tmpPath, "{$filenameBase}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function store(Request $request, Store $store, SpreadsheetReader $reader): JsonResponse
    {
        $this->authorize('update', $store);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:'.(SpreadsheetReader::MAX_FILE_SIZE_BYTES / 1024)],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'xlsx'], true)) {
            return response()->json(['message' => 'Only Excel (.xlsx) and CSV (.csv) files are supported.'], 422);
        }

        if (! $reader->verifyFileContent($file->getRealPath(), $extension)) {
            return response()->json(['message' => 'The uploaded file content does not match a valid Excel or CSV file.'], 422);
        }

        $fileHash = hash_file('sha256', $file->getRealPath());

        $duplicate = BulkProductImport::query()
            ->where('merchant_id', $store->merchant_id)
            ->where('store_id', $store->id)
            ->where('file_hash', $fileHash)
            ->whereIn('status', ['uploaded', 'validating', 'ready_for_review', 'processing'])
            ->first();

        if ($duplicate) {
            return response()->json([
                'data' => $duplicate,
                'message' => 'This file is already being reviewed or processed.',
            ], 409);
        }

        $storedPath = $file->store('bulk-imports/'.$store->merchant_id, 'local');

        $import = BulkProductImport::create([
            'merchant_id' => $store->merchant_id,
            'store_id' => $store->id,
            'user_id' => $request->user()->id,
            'original_filename' => basename($file->getClientOriginalName()),
            'stored_path' => $storedPath,
            'file_format' => $extension,
            'file_hash' => $fileHash,
            'status' => 'uploaded',
            'expires_at' => now()->addDays(7),
        ]);

        if ($file->getSize() <= 2 * 1024 * 1024) {
            AnalyzeBulkProductImportJob::dispatchSync($import->id);
        } else {
            AnalyzeBulkProductImportJob::dispatch($import->id);
        }

        return response()->json([
            'data' => $import->fresh(),
            'message' => 'File uploaded. Checking your products now.',
        ], 201);
    }

    public function show(Request $request, BulkProductImport $import): JsonResponse
    {
        $this->authorizeImport($request, $import);

        $filter = (string) $request->query('filter', 'all');
        $rowsQuery = $import->rows()->with(['selectedProduct.brand', 'selectedVariant', 'resultListing']);

        match ($filter) {
            'matched' => $rowsQuery->whereIn('match_status', ['strong', 'possible']),
            'review' => $rowsQuery->where('match_status', 'possible')->where('decision', 'pending')->whereNull('validation_errors'),
            'new' => $rowsQuery->where(fn ($q) => $q->where('decision', 'create_new')->orWhere('match_status', 'none'))->whereNull('validation_errors'),
            'errors' => $rowsQuery->whereNotNull('validation_errors'),
            default => null,
        };

        $rows = $rowsQuery->paginate(50);

        return response()->json([
            'data' => [
                'import' => $import->fresh(),
                'rows' => $rows->items(),
            ],
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function updateRow(
        Request $request,
        BulkProductImport $import,
        int $rowId,
        BulkRowValidator $validator,
        RelevantProductsMatcher $matcher,
    ): JsonResponse {
        $this->authorizeImport($request, $import);

        if (! in_array($import->status, ['ready_for_review'], true)) {
            return response()->json(['message' => 'This import can no longer be edited.'], 422);
        }

        $row = $import->rows()->findOrFail($rowId);

        $validated = $request->validate([
            'decision' => ['nullable', 'string', 'in:pending,use_existing,create_new,skip'],
            'selected_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'overrides' => ['nullable', 'array'],
        ]);

        if (! empty($validated['overrides'])) {
            $overrides = $validated['overrides'];
            unset($overrides['category'], $overrides['category_id']);
            $mergedRaw = array_merge((array) $row->raw_payload, $overrides);
            $validation = $validator->validate($mergedRaw, $import->store);
            $row->raw_payload = $mergedRaw;
            $row->normalized_payload = $validation['normalized'];
            $row->validation_errors = $validation['errors'] ?: null;

            if (empty($validation['errors'])) {
                $matchResult = $matcher->match($validation['normalized'], $validation['category']);
                $row->match_status = $matchResult['status'];
                $row->match_candidates = $matchResult['candidates'] ?: null;
            } else {
                $row->match_status = null;
                $row->match_candidates = null;
            }
        }

        if (isset($validated['decision'])) {
            $row->decision = $validated['decision'];
        }

        if ($row->decision === 'use_existing') {
            $variantId = $validated['selected_variant_id'] ?? $row->selected_variant_id;
            $variant = $variantId ? ProductVariant::find($variantId) : null;
            if (! $variant) {
                return response()->json(['message' => 'Please select a valid existing product.'], 422);
            }
            $row->selected_variant_id = $variant->id;
            $row->selected_product_id = $variant->product_id;
        } elseif ($row->decision !== 'use_existing') {
            $row->selected_variant_id = null;
            $row->selected_product_id = null;
        }

        $row->save();
        $import->recalculateCounts();

        return response()->json([
            'data' => [
                'row' => $row->fresh(),
                'import' => $import->fresh(),
            ],
            'message' => 'Row updated.',
        ]);
    }

    public function confirm(Request $request, BulkProductImport $import): JsonResponse
    {
        $this->authorizeImport($request, $import);

        if ($import->status !== 'ready_for_review') {
            return response()->json(['message' => 'This import is not ready to confirm.'], 422);
        }

        if ($import->total_rows <= 100) {
            ExecuteBulkProductImportJob::dispatchSync($import->id);
        } else {
            ExecuteBulkProductImportJob::dispatch($import->id);
        }

        return response()->json([
            'data' => $import->fresh(),
            'message' => 'Your confirmed products are being added.',
        ]);
    }

    public function errorReport(Request $request, BulkProductImport $import): StreamedResponse
    {
        $this->authorizeImport($request, $import);

        $rows = $import->rows()
            ->where(fn ($q) => $q->whereNotNull('validation_errors')->orWhere('result_status', 'failed'))
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Row', 'Product Name', 'Barcode', 'Status', 'Errors / Message']);

            foreach ($rows as $row) {
                $raw = (array) ($row->raw_payload ?? []);
                $message = ! empty($row->validation_errors)
                    ? implode(' | ', (array) $row->validation_errors)
                    : (string) ($row->result_message ?? '');

                fputcsv($out, [
                    $row->row_number,
                    SpreadsheetReader::sanitizeForCsvExport($raw['name_en'] ?? $raw['name_ar'] ?? ''),
                    SpreadsheetReader::sanitizeForCsvExport($raw['gtin'] ?? ''),
                    SpreadsheetReader::sanitizeForCsvExport($row->result_status),
                    SpreadsheetReader::sanitizeForCsvExport($message),
                ]);
            }

            fclose($out);
        }, "import-errors-{$import->public_id}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, BulkProductImport $import): JsonResponse
    {
        $this->authorizeImport($request, $import);

        $stats = $import->deleteWithImportedData();

        return response()->json([
            'data' => $stats,
            'message' => 'Import file and its imported products deleted.',
        ]);
    }

    private function authorizeImport(Request $request, BulkProductImport $import): void
    {
        $this->authorize('view', $import->merchant);
    }
}
