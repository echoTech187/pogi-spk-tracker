<?php

namespace App\Infrastructure\External\Kemenkes;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Outbound OAuth2 Client untuk integrasi resmi dua arah ke:
 * - SATUSEHAT SDMK Kemenkes RI
 * - LMS Plataran Sehat Kemenkes RI
 *
 * Siap aktif begitu KEMENKES_API_BASE_URL, KEMENKES_CLIENT_ID, dan KEMENKES_CLIENT_SECRET
 * diterbitkan melalui perjanjian kemitraan resmi POGI–Kemenkes.
 */
class KemenkesIntegrationClient
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.kemenkes_api.base_url', '')) !== ''
            && trim((string) config('services.kemenkes_api.client_id', '')) !== ''
            && trim((string) config('services.kemenkes_api.client_secret', '')) !== '';
    }

    /**
     * Ambil & cache OAuth2 Access Token (client_credentials).
     */
    public function getAccessToken(): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $tokenUrl = trim((string) config('services.kemenkes_api.token_url', ''));
        if ($tokenUrl === '') {
            $tokenUrl = rtrim((string) config('services.kemenkes_api.base_url'), '/') . '/oauth2/v1/accesstoken?grant_type=client_credentials';
        }

        return Cache::remember('pogi.kemenkes_api.oauth_token', now()->addMinutes(45), function () use ($tokenUrl) {
            $resp = Http::asForm()
                ->timeout(10)
                ->post($tokenUrl, [
                    'client_id' => (string) config('services.kemenkes_api.client_id'),
                    'client_secret' => (string) config('services.kemenkes_api.client_secret'),
                ]);

            if (!$resp->successful()) {
                return null;
            }

            return $resp->json('access_token');
        });
    }

    /**
     * Tarik daftar kredit SKP terverifikasi dari LMS Plataran Sehat berdasarkan Nomor STR.
     *
     * @return array{configured: bool, ok: bool, data: array<int, mixed>, error: ?string}
     */
    public function fetchDoctorSkpFromPlataranSehat(string $strNumber): array
    {
        if (!$this->isConfigured()) {
            return [
                'configured' => false,
                'ok' => false,
                'data' => [],
                'error' => 'Kredensial API resmi Kemenkes/Plataran Sehat belum dikonfigurasi.',
            ];
        }

        $token = $this->getAccessToken();
        if (!$token) {
            return ['configured' => true, 'ok' => false, 'data' => [], 'error' => 'Gagal memperoleh OAuth2 token Kemenkes.'];
        }

        $base = rtrim((string) config('services.kemenkes_api.base_url'), '/');
        try {
            $resp = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->get("{$base}/plataran-sehat/v1/doctors/" . urlencode($strNumber) . '/skp');

            if ($resp->successful()) {
                return ['configured' => true, 'ok' => true, 'data' => (array) $resp->json('data', []), 'error' => null];
            }

            return ['configured' => true, 'ok' => false, 'data' => [], 'error' => 'HTTP ' . $resp->status()];
        } catch (\Throwable $e) {
            return ['configured' => true, 'ok' => false, 'data' => [], 'error' => 'Koneksi ke API Kemenkes gagal'];
        }
    }

    /**
     * Tarik status SIP aktif dari SATUSEHAT SDMK berdasarkan Nomor STR.
     *
     * @return array{configured: bool, ok: bool, data: ?array<string, mixed>, error: ?string}
     */
    public function fetchSipStatusFromSatusehatSdmk(string $strNumber): array
    {
        if (!$this->isConfigured()) {
            return [
                'configured' => false,
                'ok' => false,
                'data' => null,
                'error' => 'Kredensial API resmi SATUSEHAT SDMK belum dikonfigurasi.',
            ];
        }

        $token = $this->getAccessToken();
        if (!$token) {
            return ['configured' => true, 'ok' => false, 'data' => null, 'error' => 'Gagal memperoleh OAuth2 token Kemenkes.'];
        }

        $base = rtrim((string) config('services.kemenkes_api.base_url'), '/');
        try {
            $resp = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->get("{$base}/sdmk/v1/practitioners/" . urlencode($strNumber) . '/sip');

            if ($resp->successful()) {
                return ['configured' => true, 'ok' => true, 'data' => (array) $resp->json('data', []), 'error' => null];
            }

            return ['configured' => true, 'ok' => false, 'data' => null, 'error' => 'HTTP ' . $resp->status()];
        } catch (\Throwable $e) {
            return ['configured' => true, 'ok' => false, 'data' => null, 'error' => 'Koneksi ke API SATUSEHAT SDMK gagal'];
        }
    }
}
