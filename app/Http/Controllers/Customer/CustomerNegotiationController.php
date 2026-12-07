<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Negotiations\Http\Requests\PostNegotiationMessageRequest;
use App\Modules\Negotiations\Http\Requests\StartNegotiationRequest;
use App\Modules\Negotiations\Http\Requests\SubmitNegotiationOfferRequest;
use App\Modules\Negotiations\Services\NegotiationService;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerNegotiationController extends Controller
{
    public function __construct(
        private readonly NegotiationService $negotiationService,
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status', 'all')->toString();
        $negotiations = $this->negotiationService->listForCustomer($request->user(), $status, 15);
        $pendingSuborders = Suborder::query()
            ->where('status', 'pending')
            ->whereHas('order', fn ($q) => $q->where('customer_id', $request->user()->id))
            ->with(['order', 'store'])
            ->latest('id')
            ->limit(25)
            ->get();

        return view('customer.negotiations.index', compact('negotiations', 'status', 'pendingSuborders'));
    }

    public function store(StartNegotiationRequest $request): RedirectResponse
    {
        $negotiation = $this->negotiationService->startForCustomer($request->user(), $request->validated());

        return localized_redirect('customer.negotiations.show', ['negotiation' => $negotiation->public_id])
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم بدء المحادثة مع المتجر بنجاح.'
                : 'Conversation started with the store.');
    }

    public function show(Request $request, string $negotiation): View
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->markMessagesRead($request->user(), 'customer', $record);

        $orders = Order::query()
            ->ownedBy($request->user())
            ->with(['suborders' => fn ($q) => $q->where('store_id', $record->store_id)])
            ->latest('id')
            ->limit(15)
            ->get();

        $storeListings = Listing::query()
            ->where('store_id', $record->store_id)
            ->where('status', ListingStatus::Active)
            ->where('visibility', ListingVisibility::Public)
            ->with('variant.product')
            ->latest('id')
            ->limit(30)
            ->get();

        return view('customer.negotiations.show', [
            'negotiation' => $record,
            'orders' => $orders,
            'storeListings' => $storeListings,
        ]);
    }

    public function postMessage(PostNegotiationMessageRequest $request, string $negotiation): RedirectResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->postMessage($request->user(), 'customer', $record, $request->validated());

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إرسال الرسالة.' : 'Message sent.');
    }

    public function submitOffer(SubmitNegotiationOfferRequest $request, string $negotiation): RedirectResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->submitOffer($request->user(), 'customer', $record, $request->validated());

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إرسال عرض السعر.' : 'Price offer submitted.');
    }

    public function accept(Request $request, string $negotiation): RedirectResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->acceptOffer($request->user(), 'customer', $record);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت الموافقة على السعر النهائي!' : 'Final agreed price accepted!');
    }

    public function reject(Request $request, string $negotiation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->rejectOffer($request->user(), 'customer', $record, $data['reason'] ?? null);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم رفض العرض.' : 'Offer declined.');
    }

    public function cancel(Request $request, string $negotiation): RedirectResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->cancel($request->user(), $record);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إلغاء المحادثة.' : 'Negotiation cancelled.');
    }

    public function addToCart(Request $request, string $negotiation): RedirectResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $cart = $this->cartService->resolveCart($request->user());
        $this->cartService->addNegotiatedItem($request->user(), $cart, $record);

        return localized_redirect('cart.index')->with('success', app()->getLocale() === 'ar'
            ? 'تمت إضافة الصفقة المتفق عليها إلى السلة.'
            : 'Agreed negotiated deal added to your cart.');
    }
}
