<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Models\SuborderStatusHistory;
use App\Notifications\RefundStatusUpdated;
use App\Notifications\SuborderStatusUpdated;
use App\Services\Images\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerOrderActionService
{
    /**
     * Cancel a pending suborder and atomically restore store listing stock.
     */
    public function cancelSuborder(
        Order $order,
        Suborder $suborder,
        User $customer,
        string $reason,
        ?string $ipAddress = null
    ): Suborder {
        abort_if($order->customer_id !== $customer->id || $suborder->order_id !== $order->id, 404);

        if (! $suborder->canBeCancelledByCustomer()) {
            throw ValidationException::withMessages([
                'suborder' => [app()->getLocale() === 'ar'
                    ? 'لا يمكن إلغاء هذه الشحنة بعد تأكيد المحل أو بدء التجهيز.'
                    : 'This shipment can no longer be cancelled after store confirmation or preparation.'],
            ]);
        }

        return DB::transaction(function () use ($order, $suborder, $customer, $reason, $ipAddress): Suborder {
            $oldStatus = $suborder->status;
            $suborder->loadMissing('items');

            $listingIds = $suborder->items->pluck('listing_id')->filter()->unique()->sort()->values()->all();
            $lockedListings = ! empty($listingIds)
                ? Listing::query()->whereIn('id', $listingIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            foreach ($suborder->items as $item) {
                if (! $item->listing_id) {
                    continue;
                }

                $listing = $lockedListings->get($item->listing_id);
                if ($listing === null) {
                    continue;
                }

                $before = $listing->stock_quantity;
                $after = $before + $item->quantity;

                $listing->update([
                    'stock_quantity' => $after,
                ]);

                InventoryMovement::create([
                    'listing_id' => $listing->id,
                    'store_id' => $listing->store_id,
                    'merchant_id' => $listing->merchant_id,
                    'user_id' => $customer->id,
                    'change_type' => 'release',
                    'quantity_before' => $before,
                    'quantity_delta' => $item->quantity,
                    'quantity_after' => $after,
                    'reason' => 'Customer cancelled pending suborder '.$suborder->suborder_number,
                    'reference_id' => $suborder->public_id,
                    'reference_type' => Suborder::class,
                ]);
            }

            $suborder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $customer->id,
                'cancellation_reason' => $reason,
            ]);

            SuborderStatusHistory::create([
                'suborder_id' => $suborder->id,
                'from_status' => $oldStatus,
                'to_status' => 'cancelled',
                'actor_id' => $customer->id,
                'actor_type' => 'customer',
                'notes' => $reason,
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);

            $order->recalculateStatusFromSuborders();

            DB::afterCommit(function () use ($suborder, $oldStatus): void {
                $notifiableSuborder = $suborder->fresh(['order.customer', 'store']);
                $customer = $notifiableSuborder?->order?->customer;
                if ($notifiableSuborder !== null && $customer !== null) {
                    $customer->notify(new SuborderStatusUpdated($notifiableSuborder, $oldStatus, 'cancelled'));
                }
            });

            return $suborder->fresh(['items', 'statusHistory', 'store.market']);
        });
    }

    /**
     * Submit a statutory 14-day return / refund request into the merchant dispute workflow.
     *
     * @param  array{reason: string, description?: string|null, amount?: float|int|string|null}  $data
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function requestRefund(
        Order $order,
        Suborder $suborder,
        User $customer,
        array $data,
        array $uploadedFiles = []
    ): RefundRequest {
        abort_if($order->customer_id !== $customer->id || $suborder->order_id !== $order->id, 404);

        if (! $suborder->canRequestReturn()) {
            $days = (int) config('storefront.return_window_days', 14);
            throw ValidationException::withMessages([
                'suborder' => [app()->getLocale() === 'ar'
                    ? "طلب الاسترجاع متاح فقط للشحنات المستلمة خلال {$days} يوماً من التسليم."
                    : "Return requests are only eligible for delivered orders within {$days} days of delivery."],
            ]);
        }

        return DB::transaction(function () use ($suborder, $order, $customer, $data, $uploadedFiles): RefundRequest {
            $suborder = Suborder::query()->whereKey($suborder->id)->lockForUpdate()->firstOrFail();

            $hasOpenClaim = RefundRequest::query()
                ->where('suborder_id', $suborder->id)
                ->whereIn('status', ['pending', 'under_review'])
                ->exists();

            if ($hasOpenClaim) {
                throw ValidationException::withMessages([
                    'suborder' => [app()->getLocale() === 'ar'
                        ? 'يوجد طلب استرجاع مفتوح قيد المراجعة لهذه الشحنة بالفعل.'
                        : 'An open return or refund claim already exists for this shipment.'],
                ]);
            }

            $approvedRefundsTotal = (float) RefundRequest::query()
                ->where('suborder_id', $suborder->id)
                ->where('status', 'approved')
                ->sum('amount');

            $maxRefundable = max(0.0, round((float) $suborder->total_amount - $approvedRefundsTotal, 4));

            if ($maxRefundable <= 0.0) {
                throw ValidationException::withMessages([
                    'suborder' => [app()->getLocale() === 'ar'
                        ? 'تم استرداد كامل قيمة هذه الشحنة بالفعل.'
                        : 'This shipment has already been fully refunded.'],
                ]);
            }

            $requestedAmount = isset($data['amount']) && $data['amount'] !== '' && $data['amount'] !== null
                ? round((float) $data['amount'], 4)
                : $maxRefundable;

            if ($requestedAmount <= 0 || $requestedAmount > $maxRefundable + 0.01) {
                throw ValidationException::withMessages([
                    'amount' => [app()->getLocale() === 'ar'
                        ? 'مبلغ الاسترجاع المطلوب يتجاوز المبلغ المتبقي القابل للاسترجاع من الشحنة.'
                        : 'Requested refund amount exceeds the remaining refundable shipment total.'],
                ]);
            }

            $evidencePaths = [];
            $imageUpload = app(ImageUploadService::class);
            foreach (array_slice($uploadedFiles, 0, 3) as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $evidencePaths[] = $imageUpload->upload($file, 'refunds', $suborder->public_id)['object_key'];
                }
            }

            $refund = RefundRequest::create([
                'order_id' => $order->id,
                'suborder_id' => $suborder->id,
                'customer_id' => $customer->id,
                'merchant_id' => $suborder->merchant_id,
                'reason' => (string) $data['reason'],
                'description' => $data['description'] ?? null,
                'amount' => $requestedAmount,
                'status' => 'pending',
                'merchant_response' => 'pending',
                'evidence_media' => ! empty($evidencePaths) ? $evidencePaths : null,
            ]);

            DB::afterCommit(function () use ($refund, $customer): void {
                $customer->notify(new RefundStatusUpdated($refund->fresh(['order', 'suborder']), 'submitted'));
            });

            return $refund;
        });
    }
}
