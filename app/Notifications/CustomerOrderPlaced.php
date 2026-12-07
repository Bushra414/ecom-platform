<?php

namespace App\Notifications;

use App\Modules\Orders\Models\Order;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomerOrderPlaced extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'getPreference')
            && $notifiable->getPreference('notifications.in_app_orders', true) === false) {
            return [];
        }

        return ['database', FcmChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $orderNumber = (string) $this->order->order_number;
        $total = number_format((float) $this->order->total_amount, 2);
        $currency = $this->order->currency ?? 'EGP';

        return [
            'type' => 'order_placed',
            'order_id' => $this->order->public_id,
            'order_number' => $orderNumber,
            'title_ar' => "تم استلام طلبك #{$orderNumber}",
            'title_en' => "Order #{$orderNumber} placed",
            'body_ar' => "تم تسجيل طلبك بقيمة {$total} {$currency} وبانتظار تأكيد التاجر.",
            'body_en' => "Your order for {$total} {$currency} has been placed and is awaiting store confirmation.",
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toFcm(object $notifiable): array
    {
        $payload = $this->toArray($notifiable);
        $isAr = ($notifiable->locale ?? 'ar') === 'ar';

        return [
            'title' => $isAr ? $payload['title_ar'] : $payload['title_en'],
            'body' => $isAr ? $payload['body_ar'] : $payload['body_en'],
            'data' => [
                'type' => 'order_placed',
                'order_id' => (string) $payload['order_id'],
            ],
        ];
    }
}
