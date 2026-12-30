<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkImportController extends Controller
{
    use HasActiveStore;

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $imports = BulkProductImport::query()
            ->where('merchant_id', $merchant?->id ?? 0)
            ->when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))
            ->latest('id')
            ->paginate(15);

        $allowedCatIds = $activeStore ? $activeStore->getAllowedCategoryIds() : [];
        $categories = Category::query()
            ->where('is_active', true)
            ->where('is_assignable', true)
            ->when(! empty($allowedCatIds), fn ($q) => $q->whereIn('id', $allowedCatIds))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar']);

        $defaultCategory = $activeStore
            ? app(CategoryHierarchyService::class)->resolveDefaultCategoryForStore($activeStore)
            : $categories->first();

        return view('merchant.products.bulk.index', compact('merchant', 'activeStore', 'imports', 'categories', 'defaultCategory'));
    }

    public function template(Request $request, BulkImportTemplateGenerator $generator, CategoryHierarchyService $hierarchyService)
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $format = strtolower((string) $request->query('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $locale = $request->query('locale', app()->getLocale()) === 'ar' ? 'ar' : 'en';

        $category = null;
        if ($request->filled('category_id')) {
            $candidate = Category::query()
                ->where('is_active', true)
                ->where('is_assignable', true)
                ->find((int) $request->query('category_id'));

            if (! $candidate || ($activeStore && ! $activeStore->isCategoryAllowed($candidate))) {
                abort(403, __('This category is not allowed for your active store.'));
            }

            $category = $candidate;
        } elseif ($activeStore) {
            $category = $hierarchyService->resolveDefaultCategoryForStore($activeStore);
            if (! $category) {
                $allowedCatIds = $activeStore->getAllowedCategoryIds();
                $category = ! empty($allowedCatIds)
                    ? Category::query()->where('is_active', true)->where('is_assignable', true)->whereIn('id', $allowedCatIds)->orderBy('sort_order')->first()
                    : null;
            }
        }

        $storeSlug = $activeStore ? Str::slug($activeStore->name_en ?: $activeStore->name_ar ?: 'store') : 'shaabyati';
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

    public function store(Request $request, SpreadsheetReader $reader): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        if (! $activeStore || ! $merchant) {
            return localized_redirect('merchant.stores.index')
                ->with('error', __('Please select or create a store first.'));
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:'.(SpreadsheetReader::MAX_FILE_SIZE_BYTES / 1024)],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'xlsx'], true) || ! $reader->verifyFileContent($file->getRealPath(), $extension)) {
            return redirect()->back()->withErrors(['file' => __('Please upload a valid Excel (.xlsx) or CSV (.csv) file without macros.')]);
        }

        $fileHash = hash_file('sha256', $file->getRealPath());
        $storedPath = $file->store('bulk-imports/'.$merchant->id, 'local');

        $import = BulkProductImport::create([
            'merchant_id' => $merchant->id,
            'store_id' => $activeStore->id,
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

        $import->refresh();

        if ($import->status === 'failed') {
            return localized_redirect('merchant.products.bulk.review', $import)
                ->with('error', $import->error_summary ?: __('We could not read this file.'));
        }

        return localized_redirect('merchant.products.bulk.review', $import)
            ->with('success', __('Your file has been checked. Review the suggestions below before adding products.'));
    }

    public function review(Request $request, BulkProductImport $import): View
    {
        $merchant = $this->getMerchant($request);
        abort_unless($merchant && $import->merchant_id === $merchant->id, 404);

        $filter = (string) $request->query('filter', 'all');
        $rowsQuery = $import->rows()->with(['selectedProduct.brand', 'selectedVariant', 'resultListing']);

        match ($filter) {
            'matched' => $rowsQuery->whereIn('match_status', ['strong', 'possible']),
            'review' => $rowsQuery->where('match_status', 'possible')->where('decision', 'pending')->whereNull('validation_errors'),
            'new' => $rowsQuery->where(fn ($q) => $q->where('decision', 'create_new')->orWhere('match_status', 'none'))->whereNull('validation_errors'),
            'errors' => $rowsQuery->whereNotNull('validation_errors'),
            default => null,
        };

        $rows = $rowsQuery->paginate(25)->withQueryString();

        return view('merchant.products.bulk.review', compact('merchant', 'import', 'rows', 'filter'));
    }

    public function updateRow(
        Request $request,
        BulkProductImport $import,
        int $rowId,
        BulkRowValidator $validator,
        RelevantProductsMatcher $matcher,
    ): RedirectResponse {
        $merchant = $this->getMerchant($request);
        abort_unless($merchant && $import->merchant_id === $merchant->id, 404);
        abort_unless($import->status === 'ready_for_review', 422);

        $row = $import->rows()->findOrFail($rowId);
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:pending,use_existing,create_new,skip'],
            'selected_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'string', 'max:50'],
            'stock_quantity' => ['nullable', 'string', 'max:50'],
            'gtin' => ['nullable', 'string', 'max:32'],
        ]);

        $overrides = array_filter([
            'name_en' => $validated['name_en'] ?? null,
            'name_ar' => $validated['name_ar'] ?? null,
            'price' => $validated['price'] ?? null,
            'stock_quantity' => $validated['stock_quantity'] ?? null,
            'gtin' => $validated['gtin'] ?? null,
        ], fn ($v): bool => $v !== null);

        if (! empty($overrides)) {
            $merged = array_merge((array) $row->raw_payload, $overrides);
            $check = $validator->validate($merged, $import->store);
            $row->raw_payload = $merged;
            $row->normalized_payload = $check['normalized'];
            $row->validation_errors = $check['errors'] ?: null;

            if (empty($check['errors'])) {
                $matched = $matcher->match($check['normalized'], $check['category']);
                $row->match_status = $matched['status'];
                $row->match_candidates = $matched['candidates'] ?: null;
            }
        }

        $row->decision = $validated['decision'];
        if ($row->decision === 'use_existing' && ! empty($validated['selected_variant_id'])) {
            $variant = ProductVariant::find((int) $validated['selected_variant_id']);
            $row->selected_variant_id = $variant?->id;
            $row->selected_product_id = $variant?->product_id;
        } elseif ($row->decision !== 'use_existing') {
            $row->selected_variant_id = null;
            $row->selected_product_id = null;
        }

        $row->save();
        $import->recalculateCounts();

        return redirect()->back()->with('success', __('Row updated.'));
    }

    public function confirm(Request $request, BulkProductImport $import): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        abort_unless($merchant && $import->merchant_id === $merchant->id, 404);
        abort_unless($import->status === 'ready_for_review', 422);

        if ($import->total_rows <= 100) {
            ExecuteBulkProductImportJob::dispatchSync($import->id);
        } else {
            ExecuteBulkProductImportJob::dispatch($import->id);
        }

        $import->refresh();

        $message = in_array($import->status, ['completed', 'completed_with_errors'], true)
            ? __('Import finished: :imported added, :failed failed.', [
                'imported' => $import->imported_rows,
                'failed' => $import->failed_rows,
            ])
            : __('Your confirmed products are being added.');

        return localized_redirect('merchant.products.bulk.review', $import)
            ->with('success', $message);
    }

    public function errorReport(Request $request, BulkProductImport $import): StreamedResponse
    {
        $merchant = $this->getMerchant($request);
        abort_unless($merchant && $import->merchant_id === $merchant->id, 404);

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

    public function destroy(Request $request, BulkProductImport $import): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        abort_unless($merchant && $import->merchant_id === $merchant->id, 404);

        $stats = $import->deleteWithImportedData();

        return localized_redirect('merchant.products.bulk.index')
            ->with('success', __('Import file deleted (:listings listings and :products provisional products removed).', [
                'listings' => $stats['deleted_listings'],
                'products' => $stats['deleted_products'],
            ]));
    }
}
