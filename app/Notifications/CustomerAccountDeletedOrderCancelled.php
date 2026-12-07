<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomerAccountDeletedOrderCancelled extends Notification
{
    use Queueable;

    public function __construct(
        public string $orderNumber,
        public string $suborderNumber,
        public string $storeName,
        public string $totalAmount,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $titleAr = 'إلغاء طلب بسبب حذف حساب العميل';
        $bodyAr = "تم إلغاء وحذف الطلب رقم {$this->suborderNumber} (الطلب الرئيسي {$this->orderNumber}) لمتجر {$this->storeName} بقيمة {$this->totalAmount} ج.م لأن العميل قام بحذف حسابه.";

        $titleEn = 'Order Cancelled — Customer Account Deleted';
        $bodyEn = "Suborder {$this->suborderNumber} (Order {$this->orderNumber}) for {$this->storeName} ({$this->totalAmount} EGP) was cancelled and removed because the customer deleted their account.";

        return [
            'type' => 'customer_account_deleted_order_cancelled',
            'order_number' => $this->orderNumber,
            'suborder_number' => $this->suborderNumber,
            'store_name' => $this->storeName,
            'total_amount' => $this->totalAmount,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
            'created_at' => now()->toIso8601String(),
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
                'type' => 'customer_account_deleted_order_cancelled',
                'order_number' => $this->orderNumber,
                'suborder_number' => $this->suborderNumber,
            ],
        ];
    }
}
