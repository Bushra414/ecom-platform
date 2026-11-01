<?php

namespace App\Notifications;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MerchantVerificationDecided extends Notification
{
    use Queueable;

    public function __construct(
        public Merchant $merchant,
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
            'merchant_id' => $this->merchant->id,
            'merchant_public_id' => $this->merchant->public_id,
            'merchant_name' => $this->merchant->display_name,
            'reviewer_id' => $this->reviewer->id,
            'reviewer_name' => $this->reviewer->name,
            'decision' => $this->decision,
            'reason' => $this->reason,
            'decided_at' => now()->toIso8601String(),
        ];
    }
}
