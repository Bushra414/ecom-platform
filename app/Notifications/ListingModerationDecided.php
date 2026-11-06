<?php

namespace App\Notifications;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ListingModerationDecided extends Notification
{
    use Queueable;

    public function __construct(
        public Listing $listing,
        public User $reviewer,
        public string $decision,
        public ?string $reason = null
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'listing_id' => $this->listing->id,
            'listing_public_id' => $this->listing->public_id,
            'product_name_ar' => $this->listing->variant?->product?->name_ar,
            'product_name_en' => $this->listing->variant?->product?->name_en,
            'store_id' => $this->listing->store_id,
            'store_name' => $this->listing->store?->name,
            'reviewer_id' => $this->reviewer->id,
            'reviewer_name' => $this->reviewer->name,
            'decision' => $this->decision,
            'reason' => $this->reason,
            'decided_at' => now()->toIso8601String(),
        ];
    }
}
