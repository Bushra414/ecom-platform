<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\CatalogProposal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogProposalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $query = CatalogProposal::query()
            ->with(['merchant', 'brand', 'category', 'canonicalProduct', 'reviewer']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $proposals = $query->latest()->paginate(15);

        $counts = [
            'all' => CatalogProposal::count(),
            'pending' => CatalogProposal::where('status', 'pending')->count(),
            'approved' => CatalogProposal::where('status', 'approved')->count(),
            'rejected' => CatalogProposal::where('status', 'rejected')->count(),
        ];

        return view('admin.catalog-proposals.index', compact('proposals', 'status', 'counts'));
    }
}
