<?php

namespace App\Infrastructure\Security;

/**
 * Layanan enkripsi AES-256-GCM & HMAC-SHA256 deterministik untuk NIK (UU PDP No. 27/2022).
 */
class NikCipher
{
    private const CIPHER = 'aes-256-gcm';

    /**
     * Turunkan kunci AES-256 32-byte dari secret base64/string secara fail-closed (tanpa hardcoded fallback).
     */
    private static function deriveKey(string $raw): string
    {
        $trimmed = trim($raw);
        if (str_starts_with($trimmed, 'base64:')) {
            $decoded = base64_decode(substr($trimmed, 7), true);
            if ($decoded === false || $decoded === '') {
                throw new \RuntimeException('Format base64 pada kunci enkripsi NIK tidak valid.');
            }
            $trimmed = $decoded;
        }

        return hash('sha256', $trimmed, true);
    }

    /**
     * Ambil kunci utama 32-byte dari config('app.encryption_master_key') atau config('app.key').
     */
    private static function key(): string
    {
        $raw = (string) (config('app.encryption_master_key') ?: config('app.key'));
        if (trim($raw) === '') {
            throw new \RuntimeException('Kunci enkripsi NIK (ENCRYPTION_MASTER_KEY / APP_KEY) belum dikonfigurasi.');
        }

        return self::deriveKey($raw);
    }

    /**
     * Daftar kandidat kunci untuk dekripsi aman saat masa transisi/rotasi kunci.
     *
     * @return array<int, string>
     */
    private static function decryptCandidateKeys(): array
    {
        $candidates = [];
        foreach ([config('app.encryption_master_key'), config('app.key')] as $raw) {
            if (is_string($raw) && trim($raw) !== '') {
                $candidates[] = self::deriveKey($raw);
            }
        }
        $prevKeys = config('app.previous_keys', []);
        if (is_array($prevKeys)) {
            foreach ($prevKeys as $raw) {
                if (is_string($raw) && trim($raw) !== '') {
                    $candidates[] = self::deriveKey($raw);
                }
            }
        }
        if (empty($candidates)) {
            throw new \RuntimeException('Kunci enkripsi NIK (ENCRYPTION_MASTER_KEY / APP_KEY) belum dikonfigurasi.');
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Enkripsi NIK menggunakan AES-256-GCM (IV 12-byte + Auth Tag 16-byte + Ciphertext).
     */
    public static function encrypt(string $nik): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(trim($nik), self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        if ($ciphertext === false) {
            throw new \RuntimeException('Gagal mengenkripsi NIK dengan AES-256-GCM.');
        }

        return 'GCM1:' . base64_encode($iv . $tag . $ciphertext);
    }

    /**
     * Dekripsi payload AES-256-GCM (mendukung kunci utama maupun kunci transisi/rotasi).
     */
    public static function decrypt(string $payload): ?string
    {
        if (!str_starts_with($payload, 'GCM1:')) {
            return null;
        }

        $bin = base64_decode(substr($payload, 5), true);
        if ($bin === false || strlen($bin) < 29) {
            return null;
        }

        $iv = substr($bin, 0, 12);
        $tag = substr($bin, 12, 16);
        $ciphertext = substr($bin, 28);

        foreach (self::decryptCandidateKeys() as $candidateKey) {
            $plain = openssl_decrypt($ciphertext, self::CIPHER, $candidateKey, OPENSSL_RAW_DATA, $iv, $tag);
            if ($plain !== false) {
                return $plain;
            }
        }

        return null;
    }

    /**
     * Hasilkan hash deterministik HMAC-SHA256 untuk lookup tanpa dekripsi (RULES.md #9.2).
     */
    public static function hash(string $nik): string
    {
        return hash_hmac('sha256', trim($nik), self::key());
    }
}
