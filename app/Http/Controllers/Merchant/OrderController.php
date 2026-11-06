<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->when($merchant, fn ($q) => $q->where('merchant_id', $merchant->id))
            ->when($activeStore, fn ($q) => $q->where('store_id', $activeStore->id))
            ->with(['order.customer', 'store', 'items.listing.variant.product']);

        if ($status !== 'all') {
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
        $counts = [
            'all' => Suborder::when($storeId, fn ($q) => $q->where('store_id', $storeId))->count(),
            'pending' => Suborder::when($storeId, fn ($q) => $q->where('store_id', $storeId))->where('status', 'pending')->count(),
            'preparing' => Suborder::when($storeId, fn ($q) => $q->where('store_id', $storeId))->whereIn('status', ['in_preparation', 'preparing'])->count(),
            'out_for_delivery' => Suborder::when($storeId, fn ($q) => $q->where('store_id', $storeId))->whereIn('status', ['handed_to_courier', 'out_for_delivery', 'ready_for_pickup'])->count(),
            'delivered' => Suborder::when($storeId, fn ($q) => $q->where('store_id', $storeId))->whereIn('status', ['delivered', 'completed'])->count(),
            'disputed' => Suborder::when($storeId, fn ($q) => $q->where('store_id', $storeId))->where('status', 'disputed')->count(),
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
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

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

        return redirect()->back()
            ->with('success', __('تم تحديث حالة الطلب بنجاح إلى :status', ['status' => $suborder->statusLabelAr()]));
    }

    public function verifyDeliveryOtp(Request $request, Suborder $suborder): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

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
            ->with('success', __('تم التحقق من رمز الاستلام (OTP) بنجاح! تم تسجيل الطلب كمسلّم وتسجيل عمولة المنصة.'));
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
        ]);

        $this->fulfillmentService->respondToDispute(
            $refundRequest,
            $request->input('response'),
            $request->input('notes')
        );

        $msg = $request->input('response') === 'accepted'
            ? __('تم قبول المرتجع وعكس العمولة بنجاح.')
            : __('تم الاعتراض على المرتجع وإحالته لإدارة المنصة للتحكيم.');

        return redirect()->back()->with('success', $msg);
    }
}
