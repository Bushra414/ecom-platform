<?php

namespace App\Notifications;

use App\Modules\Orders\Models\Settlement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SettlementLifecycleNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Settlement $settlement,
        public readonly string $event,
        public readonly ?string $note = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $batch = $this->settlement->batch_number;
        $amount = number_format((float) $this->settlement->net_payout, 2);
        $scheduled = $this->settlement->scheduled_for?->toDateString();

        [$titleEn, $titleAr, $bodyEn, $bodyAr] = match ($this->event) {
            'generated' => [
                "Weekly settlement {$batch} generated",
                "تم إنشاء التسوية الأسبوعية {$batch}",
                "Net payable: {$amount} EGP. Scheduled payout: ".($scheduled ?? 'TBD').'.',
                "صافي المستحق: {$amount} ج.م. تاريخ الصرف المتوقع: ".($scheduled ?? 'قريباً').'.',
            ],
            'approved' => [
                "Settlement {$batch} approved",
                "تمت الموافقة على التسوية {$batch}",
                "Your payout of {$amount} EGP is approved for processing.",
                "تمت الموافقة على صرف مبلغ {$amount} ج.م.",
            ],
            'paid' => [
                "Settlement {$batch} paid",
                "تم صرف التسوية {$batch}",
                "Your payout of {$amount} EGP has been confirmed.",
                "تم تأكيد صرف مبلغ {$amount} ج.م.",
            ],
            'failed' => [
                "Settlement {$batch} payout failed",
                "فشل صرف التسوية {$batch}",
                'Reason: '.($this->note ?? 'Payment attempt unsuccessful').'. Your balance remains outstanding.',
                'السبب: '.($this->note ?? 'تعذر إتمام عملية الصرف').'. رصيدك لا يزال مستحقاً.',
            ],
            'held' => [
                "Settlement {$batch} placed on hold",
                "تم تعليق التسوية {$batch}",
                'Reason: '.($this->note ?? 'Under financial review').'.',
                'السبب: '.($this->note ?? 'قيد المراجعة المالية').'.',
            ],
            'rescheduled', 'deferred' => [
                "Settlement {$batch} rescheduled",
                "تم إعادة جدولة التسوية {$batch}",
                'New scheduled payout date: '.($scheduled ?? 'TBD').($this->note ? ". Reason: {$this->note}" : '.'),
                'الموعد الجديد للصرف: '.($scheduled ?? 'قريباً').($this->note ? ". السبب: {$this->note}" : '.'),
            ],
            default => [
                "Settlement {$batch} updated",
                "تحديث على التسوية {$batch}",
                "Status: {$this->settlement->status}.",
                "الحالة: {$this->settlement->status}.",
            ],
        };

        // Never include raw bank account or InstaPay identifiers in notifications.
        return [
            'type' => 'settlement_'.$this->event,
            'settlement_id' => $this->settlement->public_id,
            'batch_number' => $batch,
            'status' => $this->settlement->status,
            'scheduled_for' => $scheduled,
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'body_en' => $bodyEn,
            'body_ar' => $bodyAr,
        ];
    }
}
