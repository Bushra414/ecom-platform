<?php

namespace App\Modules\Delivery\Notifications;

use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DriverAssignmentOfferedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public DeliveryAssignment $assignment,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $suborder = $this->assignment->suborder;
        $storeName = $suborder?->store?->name ?? 'Shaabyati Store';
        $comp = number_format((float) $this->assignment->estimated_compensation, 2);

        return [
            'type' => 'driver_assignment_offered',
            'assignment_id' => $this->assignment->public_id,
            'suborder_id' => $suborder?->public_id,
            'title_ar' => 'طلب توصيل جديد متاح',
            'title_en' => 'New Delivery Assignment Available',
            'body_ar' => "استلام من {$storeName} — العائد {$comp} ج.م",
            'body_en' => "Pickup from {$storeName} — Est. {$comp} EGP",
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
                'type' => 'driver_assignment_offered',
                'assignment_id' => (string) $this->assignment->public_id,
            ],
        ];
    }
}
