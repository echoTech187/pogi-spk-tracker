<?php

namespace App\Infrastructure\External\WhatsApp;

use Illuminate\Support\Facades\Http;

/**
 * Unified HTTP gateway adapter for outbound WhatsApp notifications & OTP delivery.
 *
 * Supports:
 * - `generic`: Bearer token + `{ "to": "+62...", "message": "..." }`
 * - `openwa`: `rmyndharis/OpenWA` (`X-API-Key` header + `{ "chatId": "628...@c.us", "text": "..." }`)
 */
class WhatsAppGatewayService
{
    /** @var array<string, string> */
    private static array $resolvedSessionUuids = [];

    /**
     * Normalize an Indonesian or international phone string into `62...` digits-only format.
     */
    public function normalizeDigits(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '' || $digits === null) {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (!str_starts_with($digits, '62')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Dispatch a plain text WhatsApp message through the configured gateway driver.
     *
     * @return array{configured: bool, sent: bool, status_code: ?int, error: ?string}
     */
    public function sendText(?string $phone, string $message, int $timeoutSeconds = 10): array
    {
        $gatewayUrl = trim((string) config('services.whatsapp.gateway_url', ''));
        $gatewayToken = (string) config('services.whatsapp.gateway_token', '');
        $driver = strtolower(trim((string) config('services.whatsapp.driver', 'generic')));
        $digits = $this->normalizeDigits($phone);

        if ($gatewayUrl === '' || $digits === '') {
            return [
                'configured' => false,
                'sent' => false,
                'status_code' => null,
                'error' => 'Gateway WhatsApp API belum dikonfigurasi — gunakan pengiriman wa.me manual.',
            ];
        }

        try {
            if ($driver === 'openwa') {
                $resp = $this->postOpenWaText($gatewayUrl, $gatewayToken, $digits, $message, $timeoutSeconds);
            } else {
                $resp = Http::withToken($gatewayToken)
                    ->timeout($timeoutSeconds)
                    ->post($gatewayUrl, [
                        'to' => '+' . $digits,
                        'message' => $message,
                    ]);
            }

            if ($resp->successful()) {
                return [
                    'configured' => true,
                    'sent' => true,
                    'status_code' => $resp->status(),
                    'error' => null,
                ];
            }

            return [
                'configured' => true,
                'sent' => false,
                'status_code' => $resp->status(),
                'error' => 'Gateway HTTP ' . $resp->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'configured' => true,
                'sent' => false,
                'status_code' => null,
                'error' => 'Gateway timeout / koneksi gagal',
            ];
        }
    }

    /**
     * Post a text message to OpenWA, resolving friendly session names (e.g. "pogi-bot")
     * to their OpenWA UUID session ID when OpenWA rejects the raw session name.
     */
    private function postOpenWaText(
        string $gatewayUrl,
        string $gatewayToken,
        string $digits,
        string $message,
        int $timeoutSeconds
    ): \Illuminate\Http\Client\Response {
        $configuredSession = trim((string) config('services.whatsapp.openwa_session_id', 'default'));
        if ($configuredSession === '') {
            $configuredSession = 'default';
        }

        $client = Http::acceptJson()->timeout($timeoutSeconds);
        if ($gatewayToken !== '') {
            $client = $client->withHeaders(['X-API-Key' => $gatewayToken]);
        }

        $cacheKey = rtrim($gatewayUrl, '/') . '|' . $configuredSession;
        $targetSession = self::$resolvedSessionUuids[$cacheKey] ?? $configuredSession;
        $payload = [
            'chatId' => $digits . '@c.us',
            'text' => $message,
        ];

        $resp = $client->post($this->resolveOpenWaEndpoint($gatewayUrl, $targetSession), $payload);

        if (in_array($resp->status(), [400, 404], true) && !str_contains($gatewayUrl, '/messages/')) {
            unset(self::$resolvedSessionUuids[$cacheKey]);
            $resolvedUuid = $this->lookupOpenWaSessionUuid($gatewayUrl, $gatewayToken, $configuredSession, $timeoutSeconds);
            if ($resolvedUuid !== null && $resolvedUuid !== $targetSession) {
                self::$resolvedSessionUuids[$cacheKey] = $resolvedUuid;
                $resp = $client->post($this->resolveOpenWaEndpoint($gatewayUrl, $resolvedUuid), $payload);
            }
        }

        return $resp;
    }

    /**
     * Look up an active OpenWA session UUID from `/api/sessions` by matching session name.
     */
    private function lookupOpenWaSessionUuid(
        string $gatewayUrl,
        string $gatewayToken,
        string $sessionName,
        int $timeoutSeconds
    ): ?string {
        $client = Http::acceptJson()->timeout(min($timeoutSeconds, 5));
        if ($gatewayToken !== '') {
            $client = $client->withHeaders(['X-API-Key' => $gatewayToken]);
        }

        $sessionsResp = $client->get($this->resolveOpenWaApiBase($gatewayUrl) . '/sessions');
        if (!$sessionsResp->successful()) {
            return null;
        }

        $sessions = $sessionsResp->json();
        if (!is_array($sessions)) {
            return null;
        }

        $needle = strtolower($sessionName);
        foreach ($sessions as $s) {
            if (!is_array($s) || empty($s['id'])) {
                continue;
            }
            if (strtolower((string) ($s['name'] ?? '')) === $needle) {
                return (string) $s['id'];
            }
        }

        return null;
    }

    /**
     * Resolve OpenWA API base URL (`/api`).
     */
    private function resolveOpenWaApiBase(string $baseOrEndpoint): string
    {
        $trimmed = rtrim($baseOrEndpoint, '/');
        if (str_ends_with($trimmed, '/api')) {
            return $trimmed;
        }

        return $trimmed . '/api';
    }

    /**
     * Resolve full OpenWA send-text URL from either a base host URL or explicit endpoint URL.
     */
    private function resolveOpenWaEndpoint(string $baseOrEndpoint, string $sessionId): string
    {
        $trimmed = rtrim($baseOrEndpoint, '/');
        if (str_contains($trimmed, '/messages/')) {
            return $trimmed;
        }

        $safeSession = rawurlencode(trim($sessionId) !== '' ? trim($sessionId) : 'default');
        return $this->resolveOpenWaApiBase($trimmed) . "/sessions/{$safeSession}/messages/send-text";
    }
}
