<?php

namespace App\Domain\Chat;

/**
 * Katalog pertanyaan terpandu (Rule-Based, tanpa AI) dengan bahasa sopan, santun, dan ramah
 * untuk triase konsultasi Dokter Sp.OG sebelum tersambung ke Admin PIC POGI.
 */
final class GuidedChatCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function topics(): array
    {
        return [
            [
                'code' => 'SKP',
                'label' => 'Kecukupan & Verifikasi SKP',
                'icon' => 'verified',
                'subtitle' => 'Target 160 SKP / 5 tahun, 3 ranah KMK 1111/2026, & status verifikasi.',
                'services' => [
                    [
                        'code' => 'SKP_VERIF_DELAY',
                        'label' => 'Status Verifikasi Berkas SKP',
                        'self_help' => 'Terima kasih, Dok. Berkas yang baru diunggah akan diperiksa Admin PIC POGI dalam 1–2 hari kerja. Jika berkas sudah melewati batas waktu tersebut, silakan lanjutkan chat agar PIC segera menindaklanjuti.',
                    ],
                    [
                        'code' => 'SKP_KEMENKES_DIFF',
                        'label' => 'Perbedaan Saldo dengan SKP Platform Kemenkes',
                        'self_help' => 'Mohon maaf atas ketidaknyamanannya, Dok. Perbedaan angka biasanya terjadi karena jeda sinkronisasi dengan SKP Platform Kemenkes. Silakan lanjutkan chat dengan menyebutkan angka terbaru di SKP Platform agar PIC dapat melakukan rekonsiliasi cepat.',
                    ],
                    [
                        'code' => 'SKP_DEFICIT_ADVICE',
                        'label' => 'Konsultasi Kekurangan Ranah SKP',
                        'self_help' => 'Dokter dapat melihat rincian kekurangan tiap ranah (Pembelajaran 20%–40%, Pelayanan 60%–80%, Pengabdian 2%–10%) pada menu Detektor Kekurangan. Jika membutuhkan rekomendasi kegiatan terdekat, silakan lanjutkan chat ke PIC.',
                    ],
                ],
            ],
            [
                'code' => 'SIP',
                'label' => 'Pengajuan & Perpanjangan SIP',
                'icon' => 'assignment_turned_in',
                'subtitle' => 'Perpanjangan 5 tahunan, SIP ke-2/ke-3, mutasi RS, & proses Dinkes/MPP.',
                'services' => [
                    [
                        'code' => 'SIP_RENEWAL',
                        'label' => 'Perpanjangan SIP 5 Tahunan',
                        'self_help' => 'Untuk perpanjangan SIP, pastikan kecukupan 160 SKP sudah terpenuhi dan ajukan melalui menu Status & Pengajuan SIP Saya. Silakan lanjutkan chat bila Dokter membutuhkan pendampingan pengurusan berkas.',
                    ],
                    [
                        'code' => 'SIP_ADDITIONAL',
                        'label' => 'Pengajuan SIP Baru (Tempat Praktik ke-2 / ke-3)',
                        'self_help' => 'Sesuai regulasi, Dokter dapat memiliki hingga 3 SIP aktif. Silakan lanjutkan chat dengan menyebutkan nama RS/Klinik tujuan agar PIC membantu pengecekan slot SIP Anda.',
                    ],
                    [
                        'code' => 'SIP_DINKES_ISSUE',
                        'label' => 'Kendala Rekomendasi / Proses Dinkes & MPP',
                        'self_help' => 'Kami siap membantu, Dok. Mohon lanjutkan chat dan sampaikan kendala atau catatan revisi dari Dinkes/MPP setempat agar PIC dan POGI Cabang dapat segera mendampingi.',
                    ],
                ],
            ],
            [
                'code' => 'BERKAS',
                'label' => 'Unggah Sertifikat & Rekap Pelayanan',
                'icon' => 'upload_file',
                'subtitle' => 'Upload PDF/Foto, rekap pelayanan RS semesteran, & kendala link Drive.',
                'services' => [
                    [
                        'code' => 'BERKAS_UPLOAD_HELP',
                        'label' => 'Bantuan Unggah Sertifikat / Foto dari HP',
                        'self_help' => 'Sekarang Dokter dapat langsung memilih file PDF atau foto dari HP pada menu Berkas & Bukti SKP (tab Upload PDF / Foto) tanpa perlu menyalin link Google Drive. Bila masih mengalami kendala, silakan lanjutkan chat dengan PIC.',
                    ],
                    [
                        'code' => 'BERKAS_SERVICE_RECAP',
                        'label' => 'Format Rekap Pelayanan RS (Semesteran / Tahunan)',
                        'self_help' => 'Untuk Ranah Pelayanan, Dokter dapat mengunggah rekap pelayanan 6 atau 12 bulan yang disahkan Direktur RS/Komite Medik dengan mengisi tanggal Periode Rekap Pelayanan. Silakan chat PIC bila membutuhkan contoh format surat.',
                    ],
                    [
                        'code' => 'BERKAS_REVISION',
                        'label' => 'Klarifikasi Berkas Berstatus Perlu Revisi',
                        'self_help' => 'Silakan lanjutkan chat dengan menyebutkan nama dokumen yang ditolak agar PIC dapat menjelaskan bagian yang perlu diperbaiki secara rinci.',
                    ],
                ],
            ],
            [
                'code' => 'CONSENT',
                'label' => 'Surat Kuasa & Akses Kemenkes',
                'icon' => 'draw',
                'subtitle' => 'Tanda tangan elektronik, kode OTP, & akses Plataran Sehat.',
                'services' => [
                    [
                        'code' => 'CONSENT_OTP',
                        'label' => 'Kendala Kode OTP / Link Undangan Kuasa',
                        'self_help' => 'Apabila kode OTP belum masuk ke WhatsApp atau sudah kedaluwarsa, silakan lanjutkan chat agar PIC dapat menerbitkan ulang tautan undangan dan kode OTP baru.',
                    ],
                    [
                        'code' => 'CONSENT_LMS_ACCESS',
                        'label' => 'Pembaruan Akun / Kata Sandi Plataran Sehat',
                        'self_help' => 'Dokter dapat memperbarui kredensial Plataran Sehat secara aman (terenkripsi AES-256-GCM) melalui menu Surat Akses Kemenkes. Bila memerlukan bantuan teknis, silakan lanjutkan chat ke PIC.',
                    ],
                ],
            ],
            [
                'code' => 'PROFIL',
                'label' => 'Pembaruan Data Profil & Cabang',
                'icon' => 'badge',
                'subtitle' => 'Nomor STR seumur hidup, nomor WA, mutasi cabang POGI, & faskes.',
                'services' => [
                    [
                        'code' => 'PROFIL_DATA_UPDATE',
                        'label' => 'Perbaikan Nomor STR / NPA POGI / Kontak WA',
                        'self_help' => 'Silakan lanjutkan chat dengan menuliskan data terbaru (No. STR / NPA / No. WhatsApp) agar Admin PIC dapat memperbarui data pangkalan POGI Anda.',
                    ],
                    [
                        'code' => 'PROFIL_BRANCH_MUTATION',
                        'label' => 'Mutasi Cabang POGI atau Perubahan RS Utama',
                        'self_help' => 'Silakan lanjutkan chat dengan menyebutkan Cabang POGI atau Rumah Sakit tujuan mutasi agar kami bantu koordinasi perpindahan data wilayah Anda.',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{topic: array<string, mixed>, service: array<string, mixed>}|null
     */
    public static function resolve(string $topicCode, string $serviceCode): ?array
    {
        $tNorm = strtoupper(trim($topicCode));
        $sNorm = strtoupper(trim($serviceCode));
        foreach (self::topics() as $topic) {
            if ($topic['code'] !== $tNorm) {
                continue;
            }
            foreach ($topic['services'] as $service) {
                if ($service['code'] === $sNorm) {
                    return ['topic' => $topic, 'service' => $service];
                }
            }
        }
        return null;
    }

    public static function politeGreeting(string $name): string
    {
        $hour = (int) now('Asia/Jakarta')->format('G');
        $salutation = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $cleanName = trim($name) !== '' ? trim($name) : 'Dokter';
        return "{$salutation}, {$cleanName}. Terima kasih telah menghubungi Layanan Pendampingan POGI. Mohon pilih topik keperluan dan layanan di bawah ini agar Admin PIC kami dapat melayani Anda dengan cepat dan tepat.";
    }
}
