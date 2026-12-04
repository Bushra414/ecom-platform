<?php

namespace App\Services\Notifications;

use App\Modules\Identity\Models\UserDevice;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Send an FCM notification payload to one or more device tokens.
     *
     * @param  array<int, string>  $tokens
     * @param  array{title: string, body: string, data?: array<string, string>, link?: string}  $payload
     */
    public function sendToTokens(array $tokens, array $payload): void
    {
        $tokens = array_values(array_unique(array_filter($tokens)));

        if ($tokens === []) {
            return;
        }

        $projectId = config('services.firebase.project_id');
        $accessToken = $this->resolveAccessToken();

        if (empty($projectId) || empty($accessToken)) {
            Log::debug('FCM skipped: Firebase project_id or service account credentials are not configured.');

            return;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $data = array_map(static fn (mixed $value): string => (string) $value, $payload['data'] ?? []);

        foreach ($tokens as $token) {
            $message = [
                'token' => $token,
                'notification' => [
                    'title' => $payload['title'],
                    'body' => $payload['body'],
                ],
                'data' => $data,
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => 'shaabyati_order_updates',
                        'sound' => 'default',
                        'default_sound' => true,
                    ],
                ],
                'apns' => [
                    'headers' => [
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                        ],
                    ],
                ],
            ];

            if (! empty($payload['link'])) {
                $message['webpush'] = [
                    'fcm_options' => [
                        'link' => $payload['link'],
                    ],
                ];
            }

            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->post($endpoint, ['message' => $message]);

            if ($response->failed()) {
                $errorCode = $response->json('error.details.0.errorCode')
                    ?? $response->json('error.status');

                if (in_array($errorCode, ['UNREGISTERED', 'NOT_FOUND'], true)) {
                    UserDevice::query()->where('token', $token)->delete();
                } else {
                    Log::warning('FCM send failed.', [
                        'status' => $response->status(),
                        'error' => $response->json('error.message') ?? $response->body(),
                    ]);
                }
            }
        }
    }

    /**
     * Resolve and cache a short-lived OAuth2 access token from the Firebase service account.
     */
    protected function resolveAccessToken(): ?string
    {
        $credentialsPath = config('services.firebase.credentials');

        if (empty($credentialsPath)) {
            return null;
        }

        $resolvedPath = str_starts_with($credentialsPath, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $credentialsPath)
            ? $credentialsPath
            : base_path($credentialsPath);

        if (! is_file($resolvedPath)) {
            return null;
        }

        $cacheKey = 'fcm_oauth_access_token_'.md5($resolvedPath);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($resolvedPath): ?string {
            $raw = file_get_contents($resolvedPath);
            $credentials = is_string($raw) ? json_decode($raw, true) : null;

            if (! is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
                return null;
            }

            $now = time();
            $jwt = JWT::encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ], $credentials['private_key'], 'RS256');

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if ($response->failed()) {
                Log::warning('Failed to obtain Firebase OAuth2 access token.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            return $response->json('access_token');
        });
    }
}
