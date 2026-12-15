<?php

namespace App\Modules\Identity\Otp\Adapters;

use App\Modules\Identity\Otp\Contracts\SmsProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppCloudSmsProvider implements SmsProvider
{
    public function sendOtp(string $phone, string $code): bool
    {
        $accessToken = (string) config('services.whatsapp.access_token');
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');
        $apiVersion = (string) config('services.whatsapp.api_version', 'v25.0');

        if ($accessToken === '' || $phoneNumberId === '') {
            Log::error('WhatsApp Cloud API credentials are missing.');

            return false;
        }

        $recipient = $this->formatRecipient($phone);
        if ($recipient === '') {
            Log::warning('WhatsApp OTP skipped: invalid recipient phone number.', ['phone' => $phone]);

            return false;
        }

        $endpoint = sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            trim($apiVersion, '/'),
            $phoneNumberId
        );

        $payload = $this->buildPayload($recipient, $code);

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(10)
                ->post($endpoint, $payload);

            if ($response->failed()) {
                Log::warning('WhatsApp Cloud API OTP dispatch failed.', [
                    'status' => $response->status(),
                    'recipient' => $recipient,
                    'body' => $response->json() ?? $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('WhatsApp Cloud API OTP dispatch threw an exception.', [
                'recipient' => $recipient,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Format phone number as digits-only international format expected by Meta Graph API.
     */
    protected function formatRecipient(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Build the Meta Graph API message payload for template or session text mode.
     *
     * @return array<string, mixed>
     */
    protected function buildPayload(string $recipient, string $code): array
    {
        $mode = (string) config('services.whatsapp.mode', 'template');

        if ($mode === 'text') {
            return [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $recipient,
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => "Your verification code is: {$code}",
                ],
            ];
        }

        $templateName = (string) config('services.whatsapp.template_name', 'hello_world');
        $languageCode = (string) config('services.whatsapp.template_language', 'en_US');

        $template = [
            'name' => $templateName,
            'language' => [
                'code' => $languageCode,
            ],
        ];

        // Meta's default hello_world template has no dynamic parameters.
        if ($templateName !== 'hello_world') {
            $components = [
                [
                    'type' => 'body',
                    'parameters' => [
                        [
                            'type' => 'text',
                            'text' => $code,
                        ],
                    ],
                ],
            ];

            if ((bool) config('services.whatsapp.template_include_button', false)) {
                $components[] = [
                    'type' => 'button',
                    'sub_type' => 'url',
                    'index' => '0',
                    'parameters' => [
                        [
                            'type' => 'text',
                            'text' => $code,
                        ],
                    ],
                ];
            }

            $template['components'] = $components;
        }

        return [
            'messaging_product' => 'whatsapp',
            'to' => $recipient,
            'type' => 'template',
            'template' => $template,
        ];
    }
}
