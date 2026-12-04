<?php

namespace App\Notifications\Channels;

use App\Services\Notifications\FcmService;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    public function __construct(
        protected FcmService $fcm
    ) {}

    /**
     * Send the given notification via Firebase Cloud Messaging.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toFcm')) {
            return;
        }

        $tokens = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('fcm', $notification)
            : [];

        if (! is_array($tokens) || $tokens === []) {
            return;
        }

        /** @var array{title: string, body: string, data?: array<string, string>, link?: string} $payload */
        $payload = $notification->toFcm($notifiable);

        $this->fcm->sendToTokens($tokens, $payload);
    }
}
