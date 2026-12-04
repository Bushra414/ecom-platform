<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Services\Images\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class OrderController extends Controller
{
    use HasActiveStore;

    public function __construct(
        protected OrderFulfillmentService $fulfillmentService
    ) {}

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);
        $status = $request->query('status', 'all');
        $search = $request->query('search');

        $query = Suborder::query()
            ->where('merchant_id', $merchant?->id ?? 0)
            ->when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))
            ->with(['order.customer', 'store', 'items.listing.variant.product']);

        if ($status === 'disputed') {
            $query->where(function ($q): void {
                $q->where('status', 'disputed')
                    ->orWhereHas('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'under_review']));
            });
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('suborder_number', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search): void {
                        $oq->where('order_number', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search): void {
                                $cq->where('name', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $suborders = $query->latest()->paginate(15)->withQueryString();

        $storeId = $activeStore?->id;
        $merchantId = $merchant?->id ?? 0;

        $baseCountQuery = fn () => Suborder::query()
            ->where('merchant_id', $merchantId)
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId));

        $counts = [
            'all' => $baseCountQuery()->count(),
            'pending' => $baseCountQuery()->where('status', 'pending')->count(),
            'preparing' => $baseCountQuery()->whereIn('status', ['in_preparation', 'preparing'])->count(),
            'out_for_delivery' => $baseCountQuery()->whereIn('status', ['handed_to_courier', 'out_for_delivery', 'ready_for_pickup'])->count(),
            'delivered' => $baseCountQuery()->whereIn('status', ['delivered', 'completed'])->count(),
            'disputed' => $baseCountQuery()->where(function ($q): void {
                $q->where('status', 'disputed')
                    ->orWhereHas('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'under_review']));
            })->count(),
        ];

        return view('merchant.orders.index', compact(
            'suborders',
            'merchant',
            'activeStore',
            'status',
            'search',
            'counts'
        ));
    }

    public function show(Request $request, Suborder $suborder): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        if ($suborder->merchant_id !== $merchant?->id) {
            abort(403);
        }

        $suborder->load([
            'order.customer',
            'store',
            'items.listing.variant.product.brand',
            'statusHistory.actor',
            'refundRequests.customer',
            'financialLedgers',
        ]);

        return view('merchant.orders.show', compact('suborder', 'merchant', 'activeStore'));
    }

    public function updateStatus(Request $request, Suborder $suborder): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $suborder->merchant_id !== $merchant->id) {
            abort(403);
        }

        $request->validate([
            'status' => ['required', 'string', 'in:confirmed,in_preparation,ready_for_pickup,out_for_delivery,cancelled'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->fulfillmentService->transitionStatus(
            $suborder,
            $request->input('status'),
            $request->user(),
            'merchant',
            $request->input('notes'),
            $request->ip()
        );

        $statusLabel = app()->getLocale() === 'ar' ? $suborder->statusLabelAr() : $suborder->statusLabelEn();

        return redirect()->back()
            ->with('success', app()->getLocale() === 'ar'
                ? "تم تحديث حالة الطلب بنجاح إلى {$statusLabel}"
                : "Order status updated to {$statusLabel}.");
    }

    public function verifyDeliveryOtp(Request $request, Suborder $suborder): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $suborder->merchant_id !== $merchant->id) {
            abort(403);
        }

        $request->validate([
            'delivery_otp' => ['required', 'string', 'size:6'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->fulfillmentService->verifyDeliveryOtpAndComplete(
            $suborder,
            $request->input('delivery_otp'),
            $request->user(),
            $request->input('notes'),
            $request->ip()
        );

        return redirect()->back()
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تأكيد التسليم بنجاح.'
                : 'Delivery confirmed! Order marked as delivered.');
    }

    public function respondToDispute(Request $request, RefundRequest $refundRequest): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $refundRequest->merchant_id !== $merchant->id) {
            abort(403);
        }

        $request->validate([
            'response' => ['required', 'string', 'in:accepted,contested'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'restock_items' => ['nullable', 'boolean'],
            'merchant_evidence' => ['nullable', 'array', 'max:3'],
            'merchant_evidence.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $evidencePaths = [];
        $uploadedFiles = $request->file('merchant_evidence', []);
        if (! empty($uploadedFiles)) {
            $imageUpload = app(ImageUploadService::class);
            $suborderRef = $refundRequest->suborder?->public_id ?? $refundRequest->public_id;
            foreach (array_slice($uploadedFiles, 0, 3) as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $evidencePaths[] = $imageUpload->upload($file, 'refunds', $suborderRef)['object_key'];
                }
            }
        }

        $this->fulfillmentService->respondToDispute(
            $refundRequest,
            $request->input('response'),
            $request->input('notes'),
            ! empty($evidencePaths) ? $evidencePaths : null,
            $request->user(),
            $request->boolean('restock_items'),
            $request->ip()
        );

        $isAr = app()->getLocale() === 'ar';
        $msg = $request->input('response') === 'accepted'
            ? ($isAr ? 'تم قبول المرتجع بنجاح.' : 'Refund request accepted.')
            : ($isAr ? 'تم الاعتراض على المرتجع وإحالته للمراجعة.' : 'Dispute contested and submitted for review.');

        return redirect()->back()->with('success', $msg);
    }
}
