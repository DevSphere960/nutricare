<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Firebase Cloud Messaging HTTP v1 client.
 *
 * Authenticates with a Google service-account key (JWT bearer grant, RS256) and
 * sends one message per device token. No Google SDK is required.
 */
class FcmNotificationService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    public function isConfigured(): bool
    {
        return (bool) config('services.fcm.project_id') && is_readable($this->credentialsPath());
    }

    /**
     * @return array{ok:bool, unregistered:bool, error:?string, message_id:?string}
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): array
    {
        $projectId = config('services.fcm.project_id');
        $payload = [
            'message' => [
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                // FCM data values must be strings
                'data' => array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $data),
                'android' => [
                    'priority' => 'high',
                    'notification' => ['channel_id' => 'nutricare_default', 'click_action' => 'FLUTTER_NOTIFICATION_CLICK'],
                ],
                'apns' => [
                    'headers' => ['apns-priority' => '10'],
                    'payload' => ['aps' => ['sound' => 'default', 'badge' => 1]],
                ],
            ],
        ];

        $response = Http::withToken($this->accessToken())
            ->acceptJson()
            ->timeout(10)
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", $payload);

        if ($response->successful()) {
            return ['ok' => true, 'unregistered' => false, 'error' => null, 'message_id' => $response->json('name')];
        }

        $status = $response->json('error.status');
        $code = collect($response->json('error.details', []))->pluck('errorCode')->filter()->first();
        $unregistered = $response->status() === 404 || $code === 'UNREGISTERED' || ($status === 'INVALID_ARGUMENT' && str_contains((string) $response->json('error.message'), 'registration token'));

        return ['ok' => false, 'unregistered' => $unregistered, 'error' => $code ?: $status ?: 'HTTP '.$response->status(), 'message_id' => null];
    }

    public function accessToken(): string
    {
        return Cache::remember('fcm.access_token', now()->addMinutes(50), function () {
            $creds = json_decode((string) file_get_contents($this->credentialsPath()), true);
            if (! isset($creds['client_email'], $creds['private_key'])) {
                throw new RuntimeException('Invalid Firebase service-account file.');
            }

            $now = time();
            $jwt = $this->jwt([
                'iss' => $creds['client_email'],
                'scope' => self::SCOPE,
                'aud' => $creds['token_uri'] ?? self::TOKEN_URI,
                'iat' => $now,
                'exp' => $now + 3600,
            ], $creds['private_key']);

            $res = Http::asForm()->timeout(10)->post($creds['token_uri'] ?? self::TOKEN_URI, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $res->successful() || ! $res->json('access_token')) {
                throw new RuntimeException('Could not obtain an FCM access token: '.$res->body());
            }

            return $res->json('access_token');
        });
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $enc = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $input = $enc(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$enc(json_encode($claims));
        if (! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the FCM JWT.');
        }

        return $input.'.'.$enc($signature);
    }

    private function credentialsPath(): string
    {
        $path = (string) config('services.fcm.credentials');

        return str_starts_with($path, '/') ? $path : base_path($path);
    }
}
