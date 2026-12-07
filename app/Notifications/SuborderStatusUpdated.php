<?php

namespace App\Notifications;

use App\Modules\Orders\Models\Suborder;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SuborderStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(
        public Suborder $suborder,
        public string $oldStatus,
        public string $newStatus,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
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
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $order = $this->suborder->order;
        $storeName = $this->suborder->store?->name ?? 'Shaabyati Store';
        $orderNumber = $order?->order_number ?? $this->suborder->suborder_number;

        [$titleAr, $bodyAr] = $this->arabicCopy($orderNumber, $storeName);
        [$titleEn, $bodyEn] = $this->englishCopy($orderNumber, $storeName);

        return [
            'type' => 'order_status_updated',
            'order_id' => $order?->public_id ?? (string) $this->suborder->order_id,
            'order_number' => $orderNumber,
            'suborder_id' => $this->suborder->public_id,
            'suborder_number' => $this->suborder->suborder_number,
            'store_name' => $storeName,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Get the FCM payload representation of the notification.
     *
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
                'type' => 'order_status_updated',
                'order_id' => (string) $payload['order_id'],
                'suborder_id' => (string) $payload['suborder_id'],
                'new_status' => $this->newStatus,
            ],
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function arabicCopy(string $orderNumber, string $storeName): array
    {
        return match ($this->newStatus) {
            'confirmed' => [
                "تم تأكيد طلبك #{$orderNumber}",
                "قام متجر {$storeName} بتأكيد شحنتك وسيتم تجهيزها قريباً.",
            ],
            'in_preparation', 'preparing' => [
                "جاري تجهيز طلبك #{$orderNumber}",
                "يقوم متجر {$storeName} بتجهيز منتجاتك الآن.",
            ],
            'ready_for_pickup' => [
                "طلبك #{$orderNumber} جاهز للاستلام",
                "شحنتك جاهزة للاستلام من متجر {$storeName}.",
            ],
            'handed_to_courier', 'out_for_delivery' => [
                "طلبك #{$orderNumber} في الطريق إليك",
                "شحنتك من متجر {$storeName} خرجت للتوصيل. راجع رمز التحقق (OTP) في تفاصيل الطلب.",
            ],
            'delivered', 'completed' => [
                "تم تسليم طلبك #{$orderNumber}",
                "تم تسليم شحنتك من متجر {$storeName} بنجاح.",
            ],
            'cancelled' => [
                "تم إلغاء شحنة من طلبك #{$orderNumber}",
                "تم إلغاء شحنتك من متجر {$storeName}.",
            ],
            'refunded' => [
                "تم استرداد مبلغ شحنة من طلبك #{$orderNumber}",
                "تمت معالجة استرداد شحنتك من متجر {$storeName}.",
            ],
            default => [
                "تحديث حالة الطلب #{$orderNumber}",
                "تم تحديث حالة شحنتك من متجر {$storeName} إلى {$this->newStatus}.",
            ],
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function englishCopy(string $orderNumber, string $storeName): array
    {
        return match ($this->newStatus) {
            'confirmed' => [
                "Order #{$orderNumber} confirmed",
                "{$storeName} confirmed your shipment and will begin preparing it shortly.",
            ],
            'in_preparation', 'preparing' => [
                "Order #{$orderNumber} is being prepared",
                "{$storeName} is preparing your items now.",
            ],
            'ready_for_pickup' => [
                "Order #{$orderNumber} is ready for pickup",
                "Your shipment is ready for pickup at {$storeName}.",
            ],
            'handed_to_courier', 'out_for_delivery' => [
                "Order #{$orderNumber} is out for delivery",
                "Your shipment from {$storeName} is on the way. Check your handover OTP in Order Details.",
            ],
            'delivered', 'completed' => [
                "Order #{$orderNumber} delivered",
                "Your shipment from {$storeName} has been delivered.",
            ],
            'cancelled' => [
                "Shipment cancelled for Order #{$orderNumber}",
                "Your shipment from {$storeName} was cancelled.",
            ],
            'refunded' => [
                "Refund processed for Order #{$orderNumber}",
                "Your refund for the shipment from {$storeName} has been processed.",
            ],
            default => [
                "Order #{$orderNumber} status updated",
                "Your shipment from {$storeName} changed to {$this->newStatus}.",
            ],
        };
    }
}
