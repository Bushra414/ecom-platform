<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\ApproveCatalogProposalAsNew;
use App\Modules\Catalog\Actions\MatchCatalogProposalToExisting;
use App\Modules\Catalog\Actions\MergeCanonicalProducts;
use App\Modules\Catalog\Actions\RejectCatalogProposal;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\BarcodeConflict;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\CatalogMergeHistory;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogProposalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $merchantId = $request->query('merchant_id');
        $categoryId = $request->query('category_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = trim((string) $request->query('search', ''));

        $query = CatalogProposal::query()
            ->with(['merchant', 'store', 'brand', 'category', 'canonicalProduct', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('suggested_gtin', 'like', "%{$search}%");
            }));

        $proposals = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all' => CatalogProposal::count(),
            'pending' => CatalogProposal::where('status', 'pending')->count(),
            'approved' => CatalogProposal::where('status', 'approved')->count(),
            'rejected' => CatalogProposal::where('status', 'rejected')->count(),
            'duplicate' => CatalogProposal::where('status', 'duplicate')->count(),
            'needs_modification' => CatalogProposal::where('status', 'needs_modification')->count(),
        ];

        $merchants = Merchant::query()->orderBy('display_name')->get(['id', 'display_name']);
        $categories = Category::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);

        return view('admin.catalog-proposals.index', compact(
            'proposals',
            'status',
            'counts',
            'merchants',
            'categories',
            'merchantId',
            'categoryId',
            'dateFrom',
            'dateTo',
            'search'
        ));
    }

    public function show(CatalogProposal $proposal): View
    {
        $proposal->load(['merchant', 'store', 'user', 'brand', 'category', 'canonicalProduct', 'listing.variant', 'reviewer']);

        $possibleMatches = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
            ->with(['brand', 'primaryCategory', 'variants'])
            ->where(function ($q) use ($proposal): void {
                if ($proposal->suggested_gtin) {
                    $q->orWhereHas('variants', fn ($vq) => $vq->where('gtin', $proposal->suggested_gtin));
                }
                if ($proposal->model) {
                    $q->orWhere('model', 'like', "%{$proposal->model}%");
                }
                if ($proposal->name_en) {
                    $q->orWhere('name_en', 'like', '%'.mb_substr($proposal->name_en, 0, 20).'%');
                }
                $q->orWhere('name_ar', 'like', '%'.mb_substr($proposal->name_ar, 0, 20).'%');
            })
            ->take(12)
            ->get();

        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);
        $categories = Category::query()->where('is_assignable', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
        $submissionHistory = CatalogProposal::query()
            ->where('merchant_id', $proposal->merchant_id)
            ->where('id', '!=', $proposal->id)
            ->latest()
            ->take(5)
            ->get();

        return view('admin.catalog-proposals.show', compact(
            'proposal',
            'possibleMatches',
            'brands',
            'categories',
            'submissionHistory'
        ));
    }

    public function approveNew(CatalogProposal $proposal, Request $request, ApproveCatalogProposalAsNew $action): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => ['nullable', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'model' => ['nullable', 'string', 'max:120'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->execute(
            $proposal,
            $request->user(),
            array_filter($validated, fn ($v): bool => $v !== null && $v !== ''),
            $validated['admin_notes'] ?? null,
        );

        return redirect()
            ->route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.catalog_proposals.show', $proposal)
            ->with('success', __('Proposal approved and published as a new canonical product.'));
    }

    public function matchExisting(CatalogProposal $proposal, Request $request, MatchCatalogProposalToExisting $action): RedirectResponse
    {
        $validated = $request->validate([
            'canonical_product_id' => ['required', 'integer', 'exists:products,id'],
            'target_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'mark_as_duplicate' => ['nullable', 'boolean'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetProduct = Product::findOrFail($validated['canonical_product_id']);
        $targetVariant = ! empty($validated['target_variant_id'])
            ? ProductVariant::where('product_id', $targetProduct->id)->find($validated['target_variant_id'])
            : null;

        $action->execute(
            $proposal,
            $targetProduct,
            $request->user(),
            $targetVariant,
            $validated['admin_notes'] ?? null,
            (bool) ($validated['mark_as_duplicate'] ?? false),
        );

        return redirect()
            ->route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.catalog_proposals.show', $proposal)
            ->with('success', __('Proposal matched to existing canonical product.'));
    }

    public function reject(CatalogProposal $proposal, Request $request, RejectCatalogProposal $action): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['nullable', 'string', 'in:rejected,needs_modification'],
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $action->execute(
            $proposal,
            $request->user(),
            $validated['rejection_reason'],
            $validated['decision'] ?? 'rejected',
        );

        return redirect()
            ->route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.catalog_proposals.show', $proposal)
            ->with('success', __('Proposal decision recorded and merchant notified.'));
    }

    public function mergeForm(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $products = Product::query()
            ->where('catalog_status', '!=', CatalogStatus::Merged)
            ->with(['brand', 'primaryCategory', 'variants.listings', 'attributeValues.attribute'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            }))
            ->latest()
            ->take(30)
            ->get();

        $mergeHistories = CatalogMergeHistory::query()
            ->with(['primaryProduct', 'mergedProduct', 'merger'])
            ->latest('created_at')
            ->take(15)
            ->get();

        return view('admin.catalog-proposals.merge', compact('products', 'mergeHistories', 'search'));
    }

    public function mergeExecute(Request $request, MergeCanonicalProducts $action): RedirectResponse
    {
        $validated = $request->validate([
            'primary_product_id' => ['required', 'integer', 'exists:products,id'],
            'duplicate_ids' => ['required', 'array', 'min:1'],
            'duplicate_ids.*' => ['integer', 'exists:products,id'],
            'reason' => ['required', 'string', 'max:1000'],
            'resolved_specs' => ['nullable', 'array'],
        ]);

        $primary = Product::findOrFail($validated['primary_product_id']);
        $action->execute(
            $primary,
            $validated['duplicate_ids'],
            $request->user(),
            $validated['reason'],
            $validated['resolved_specs'] ?? [],
        );

        return redirect()
            ->route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.catalog_proposals.merge')
            ->with('success', __('Duplicate canonical products safely merged and historical snapshots preserved.'));
    }

    public function barcodeConflicts(Request $request): View
    {
        $status = (string) $request->query('status', 'open');

        $conflicts = BarcodeConflict::query()
            ->with(['merchant', 'store', 'reporter', 'existingVariant.product.brand', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.catalog-proposals.barcode-conflicts', compact('conflicts', 'status'));
    }

    public function resolveBarcodeConflict(BarcodeConflict $conflict, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:resolved,dismissed'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $conflict->update([
            'status' => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->back()->with('success', __('Barcode conflict updated.'));
    }

    public function bulkImports(Request $request): View
    {
        $status = (string) $request->query('status', 'all');

        $imports = BulkProductImport::query()
            ->with(['merchant', 'store', 'user'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.catalog-proposals.bulk-imports', compact('imports', 'status'));
    }
}
