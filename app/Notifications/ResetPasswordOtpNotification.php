<?php

namespace App\Notifications;

use App\Services\OtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $isAr = ($notifiable->locale ?? 'ar') === 'ar';
        $minutes = OtpService::EXPIRATION_MINUTES;

        if ($isAr) {
            return (new MailMessage)
                ->subject('رمز استعادة كلمة المرور — شعبياتي')
                ->greeting('مرحباً،')
                ->line("رمز التحقق الخاص باستعادة كلمة المرور هو: **{$this->code}**")
                ->line("هذا الرمز صالح لمدة {$minutes} دقائق.")
                ->line('إذا لم تطلب استعادة كلمة المرور، يرجى تجاهل هذه الرسالة.');
        }

        return (new MailMessage)
            ->subject('Password Recovery Code — Shaabyati')
            ->greeting('Hello,')
            ->line("Your password recovery verification code is: **{$this->code}**")
            ->line("This code expires in {$minutes} minutes.")
            ->line('If you did not request a password reset, please ignore this email.');
    }
}
