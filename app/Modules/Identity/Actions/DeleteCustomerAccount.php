<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Notifications\CustomerAccountDeletedOrderCancelled;
use Illuminate\Support\Facades\DB;

class DeleteCustomerAccount
{
    /**
     * Delete active customer orders, notify responsible merchants/drivers,
     * revoke all tokens/devices, and permanently delete the customer account.
     */
    public function execute(User $user): void
    {
        $pendingNotifications = [];

        DB::transaction(function () use ($user, &$pendingNotifications): void {
            $activeStatuses = [
                OrderStatus::Pending->value,
                OrderStatus::Confirmed->value,
                OrderStatus::Processing->value,
            ];

            $activeOrders = Order::query()
                ->where('customer_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->with([
                    'suborders.items',
                    'suborders.store',
                    'suborders.merchant.members.user',
                ])
                ->get();

            foreach ($activeOrders as $order) {
                foreach ($order->suborders as $suborder) {
                    if ($suborder->status !== 'cancelled' && $suborder->status !== 'delivered') {
                        $this->releaseSuborderStock($suborder, $user);

                        $recipients = collect();

                        if ($suborder->merchant) {
                            $merchantUsers = $suborder->merchant->members
                                ->where('status', 'active')
                                ->pluck('user')
                                ->filter();
                            $recipients = $recipients->merge($merchantUsers);
                        }

                        if (method_exists($suborder, 'driver') && $suborder->relationLoaded('driver')) {
                            $driverUser = $suborder->driver?->user;
                            if ($driverUser) {
                                $recipients->push($driverUser);
                            }
                        } elseif (isset($suborder->driver_id) && $suborder->driver_id) {
                            $driverUser = Driver::query()
                                ->with('user')
                                ->find($suborder->driver_id)?->user;
                            if ($driverUser) {
                                $recipients->push($driverUser);
                            }
                        }

                        $uniqueRecipients = $recipients
                            ->unique('id')
                            ->reject(fn (User $recipient): bool => $recipient->id === $user->id);

                        if ($uniqueRecipients->isNotEmpty()) {
                            $pendingNotifications[] = [
                                'recipients' => $uniqueRecipients,
                                'notification' => new CustomerAccountDeletedOrderCancelled(
                                    orderNumber: (string) $order->order_number,
                                    suborderNumber: (string) $suborder->suborder_number,
                                    storeName: (string) ($suborder->store?->name ?? 'Shaabyati Store'),
                                    totalAmount: number_format((float) $suborder->total_amount, 2),
                                ),
                            ];
                        }
                    }
                }

                $order->delete();
            }

            $user->tokens()->delete();
            $user->devices()->delete();
            $user->delete();
        });

        foreach ($pendingNotifications as $entry) {
            foreach ($entry['recipients'] as $recipient) {
                $recipient->notify($entry['notification']);
            }
        }
    }

    /**
     * Atomically release reserved stock for a suborder's items.
     */
    private function releaseSuborderStock(Suborder $suborder, User $actor): void
    {
        $listingIds = $suborder->items->pluck('listing_id')->filter()->unique()->sort()->values()->all();

        if (empty($listingIds)) {
            return;
        }

        $lockedListings = Listing::query()
            ->whereIn('id', $listingIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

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
                'user_id' => $actor->id,
                'change_type' => 'release',
                'quantity_before' => $before,
                'quantity_delta' => $item->quantity,
                'quantity_after' => $after,
                'reason' => 'Customer deleted account (suborder '.$suborder->suborder_number.')',
                'reference_id' => $suborder->public_id,
                'reference_type' => Suborder::class,
            ]);
        }
    }
}
