<?php

namespace App\Notifications;

use App\Modules\Negotiations\Models\Negotiation;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NegotiationActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Negotiation $negotiation,
        private readonly string $action,
        private readonly string $titleEn,
        private readonly string $titleAr,
        private readonly string $bodyEn,
        private readonly string $bodyAr,
        private readonly string $recipientRole = 'customer',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $wantsOrders = method_exists($notifiable, 'getPreference')
            ? (bool) $notifiable->getPreference('notifications.in_app_orders', true)
            : true;

        return $wantsOrders ? ['database', FcmChannel::class] : [];
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toFcm(object $notifiable): array
    {
        $isAr = ($notifiable->locale ?? 'ar') === 'ar';

        return [
            'title' => $isAr ? $this->titleAr : $this->titleEn,
            'body' => $isAr ? $this->bodyAr : $this->bodyEn,
            'data' => [
                'type' => 'negotiation_activity',
                'negotiation_id' => (string) $this->negotiation->public_id,
                'action' => $this->action,
                'recipient_role' => $this->recipientRole,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $actionUrl = $this->recipientRole === 'merchant'
            ? '/merchant/negotiations/'.$this->negotiation->public_id
            : '/customer/negotiations/'.$this->negotiation->public_id;

        return [
            'type' => 'negotiation_activity',
            'negotiation_id' => $this->negotiation->public_id,
            'action' => $this->action,
            'status' => $this->negotiation->status?->value ?? (string) $this->negotiation->status,
            'store_id' => $this->negotiation->store?->public_id,
            'title_en' => $this->titleEn,
            'title_ar' => $this->titleAr,
            'body_en' => $this->bodyEn,
            'body_ar' => $this->bodyAr,
            'message' => app()->getLocale() === 'ar' ? $this->bodyAr : $this->bodyEn,
            'action_url' => $actionUrl,
        ];
    }
}
