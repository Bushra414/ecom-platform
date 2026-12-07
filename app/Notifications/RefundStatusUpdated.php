<?php

namespace App\Notifications;

use App\Modules\Orders\Models\RefundRequest;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RefundStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(
        public RefundRequest $refundRequest,
        public string $event = 'updated',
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
        $suborder = $this->refundRequest->suborder;
        $order = $this->refundRequest->order ?? $suborder?->order;
        $orderNumber = (string) ($order?->order_number ?? $suborder?->suborder_number ?? $this->refundRequest->public_id);
        $amount = number_format((float) $this->refundRequest->amount, 2);
        $status = (string) $this->refundRequest->status;

        [$titleAr, $bodyAr] = match ($status) {
            'approved' => [
                "تمت الموافقة على طلب الاسترجاع #{$orderNumber}",
                "تم اعتماد قرار الاسترجاع بمبلغ {$amount} ج.م. تُسوى المبالغ النقدية وفق تعليمات المتجر/الإدارة.",
            ],
            'rejected' => [
                "تم رفض طلب الاسترجاع #{$orderNumber}",
                "تم رفض مطالبة الاسترجاع للطلب #{$orderNumber}. يمكنك مراجعة الملاحظات في تفاصيل الطلب.",
            ],
            'under_review' => [
                "طلب الاسترجاع #{$orderNumber} قيد المراجعة",
                'تقوم إدارة المنصة بمراجعة تفاصيل طلب الاسترجاع الآن.',
            ],
            default => [
                "تم استلام طلب الاسترجاع #{$orderNumber}",
                "تم تسجيل طلب استرجاع بمبلغ {$amount} ج.م وبانتظار مراجعة التاجر.",
            ],
        };

        [$titleEn, $bodyEn] = match ($status) {
            'approved' => [
                "Refund claim approved for #{$orderNumber}",
                "Your return/refund decision for {$amount} EGP has been approved. Cash settlements follow admin/store resolution.",
            ],
            'rejected' => [
                "Refund claim declined for #{$orderNumber}",
                "Your refund claim for order #{$orderNumber} was declined. Review notes in Order Details.",
            ],
            'under_review' => [
                "Refund claim #{$orderNumber} under review",
                'Platform support is reviewing your return request.',
            ],
            default => [
                "Refund claim submitted for #{$orderNumber}",
                "Your return request for {$amount} EGP has been submitted to the merchant.",
            ],
        };

        return [
            'type' => 'refund_status_updated',
            'order_id' => $order?->public_id ?? (string) $this->refundRequest->order_id,
            'order_number' => $orderNumber,
            'suborder_id' => $suborder?->public_id,
            'refund_id' => $this->refundRequest->public_id,
            'new_status' => $status,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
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
                'type' => 'refund_status_updated',
                'order_id' => (string) $payload['order_id'],
                'refund_id' => (string) $payload['refund_id'],
            ],
        ];
    }
}
