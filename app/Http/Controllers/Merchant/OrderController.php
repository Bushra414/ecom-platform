<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryAssignmentStop;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Negotiations\Services\NegotiationService;
use App\Modules\Orders\Enums\WeightRange;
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
                                $cq->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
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
            'negotiations.messages.sender:id,public_id,first_name,last_name',
            'negotiations.offers',
            'driver.activeVehicle',
        ]);

        $driverAssignment = null;
        $driverStop = null;
        $pickupHandoffCode = null;
        if ($suborder->fulfillment_type === 'courier_delivery') {
            $driverStop = DeliveryAssignmentStop::query()
                ->with('assignment.driver.activeVehicle')
                ->where('suborder_id', $suborder->id)
                ->latest('id')
                ->first();
            $driverAssignment = $driverStop?->assignment
                ?? DeliveryAssignment::query()
                    ->with('driver.activeVehicle')
                    ->where('suborder_id', $suborder->id)
                    ->whereIn('status', ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination', 'delivered'])
                    ->latest('id')
                    ->first();
            if ($driverAssignment && in_array($driverAssignment->status, ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination', 'delivered'], true)) {
                $pickupHandoffCode = $driverStop
                    ? $driverStop->revealPickupCode()
                    : $driverAssignment->revealPickupCode();
            }
        }

        $commissionRate = app(OrderFulfillmentService::class)->resolveCommissionRate($suborder);
        $hasAllCosts = $suborder->items->isNotEmpty()
            && $suborder->items->every(fn ($item): bool => $item->listing?->cost_price !== null);
        $totalCostBasis = $hasAllCosts
            ? round((float) $suborder->items->sum(fn ($item): float => (float) $item->listing->cost_price * (int) $item->quantity), 2)
            : null;

        return view('merchant.orders.show', compact(
            'suborder',
            'merchant',
            'activeStore',
            'commissionRate',
            'totalCostBasis',
            'driverAssignment',
            'driverStop',
            'pickupHandoffCode'
        ));
    }

    public function updateStatus(Request $request, Suborder $suborder): RedirectResponse
    {
        $merchant = $this->getMerchant($request);

        if (! $merchant || $suborder->merchant_id !== $merchant->id) {
            abort(403);
        }

        $requiresWeightRange = $request->input('status') === 'confirmed'
            && $suborder->fulfillment_type === 'courier_delivery'
            && $request->has('weight_range');

        $request->validate([
            'status' => ['required', 'string', 'in:confirmed,in_preparation,ready_for_pickup,out_for_delivery,cancelled'],
            'notes' => ['nullable', 'string', 'max:500'],
            'weight_range' => [$requiresWeightRange ? 'required' : 'nullable', 'string', 'in:'.implode(',', WeightRange::values())],
        ]);

        if ($request->input('status') === 'confirmed' && $suborder->fulfillment_type === 'courier_delivery' && ! $request->filled('weight_range')) {
            return redirect()->back()
                ->withErrors(['weight_range' => app()->getLocale() === 'ar'
                    ? 'يرجى تحديد نطاق الوزن التقديري للشحنة قبل تأكيد الطلب.'
                    : 'Please select an estimated parcel weight bracket before confirming this delivery order.']);
        }

        $this->fulfillmentService->transitionStatus(
            $suborder,
            $request->input('status'),
            $request->user(),
            'merchant',
            $request->input('notes'),
            $request->ip(),
            $request->input('weight_range')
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

        if ($suborder->fulfillment_type !== 'store_pickup') {
            return redirect()->back()->withErrors([
                'delivery_otp' => app()->getLocale() === 'ar'
                    ? 'تأكيد رمز التسليم لطلبات التوصيل يتم عبر تطبيق المندوب فقط.'
                    : 'Delivery OTP verification for courier orders must be completed by the driver.',
            ]);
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

    public function postNegotiationMessage(Request $request, Suborder $suborder, Negotiation $negotiation): RedirectResponse
    {
        $this->authorizeSuborderNegotiation($request, $suborder, $negotiation);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        app(NegotiationService::class)->postMessage($request->user(), 'merchant', $negotiation, $data);

        return redirect()->back()->with('success', app()->getLocale() === 'ar' ? 'تم إرسال الرسالة للعميل.' : 'Message sent to customer.');
    }

    public function submitNegotiationOffer(Request $request, Suborder $suborder, Negotiation $negotiation): RedirectResponse
    {
        $this->authorizeSuborderNegotiation($request, $suborder, $negotiation);
        $data = $request->validate([
            'offered_total' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        app(NegotiationService::class)->submitOffer($request->user(), 'merchant', $negotiation, $data);

        return redirect()->back()->with('success', app()->getLocale() === 'ar' ? 'تم إرسال العرض المقابل للعميل.' : 'Counter-offer sent to customer.');
    }

    public function acceptNegotiationOffer(Request $request, Suborder $suborder, Negotiation $negotiation): RedirectResponse
    {
        $this->authorizeSuborderNegotiation($request, $suborder, $negotiation);

        app(NegotiationService::class)->acceptOffer($request->user(), 'merchant', $negotiation);

        return redirect()->back()->with('success', app()->getLocale() === 'ar'
            ? 'تمت الموافقة على السعر وتحديث إجمالي الطلب.'
            : 'Price request accepted and order total updated.');
    }

    public function rejectNegotiationOffer(Request $request, Suborder $suborder, Negotiation $negotiation): RedirectResponse
    {
        $this->authorizeSuborderNegotiation($request, $suborder, $negotiation);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        app(NegotiationService::class)->rejectOffer($request->user(), 'merchant', $negotiation, $data['reason'] ?? null);

        return redirect()->back()->with('success', app()->getLocale() === 'ar' ? 'تم رفض طلب تعديل السعر.' : 'Price request declined.');
    }

    private function authorizeSuborderNegotiation(Request $request, Suborder $suborder, Negotiation $negotiation): void
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $suborder->merchant_id !== $merchant->id || $negotiation->suborder_id !== $suborder->id) {
            abort(403);
        }
    }
}
