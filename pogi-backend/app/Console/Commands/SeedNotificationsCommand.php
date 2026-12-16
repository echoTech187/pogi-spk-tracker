<?php

namespace App\Console\Commands;

use App\Domain\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeedNotificationsCommand extends Command
{
    protected $signature = 'pogi:seed-notifications';
    protected $description = 'Isi tabel user_notifications dari data riil (SIP, Dokumen SKP, Consent, Konsultasi, dan Dokter Prioritas)';

    public function handle(): int
    {
        if (!NotificationService::hasTable()) {
            $this->error('Tabel user_notifications belum ada. Jalankan migrasi terlebih dahulu.');
            return self::FAILURE;
        }

        $now = Carbon::now('Asia/Jakarta');
        $created = 0;

        // 1. Pengajuan SIP terbaru -> /sip?application={id}
        if (Schema::hasTable('sip_applications')) {
            $sips = DB::table('sip_applications as s')
                ->join('doctors as d', 's.doctor_id', '=', 'd.id')
                ->whereNull('d.deleted_at')
                ->select('s.id', 's.application_code', 's.application_type', 's.facility_name', 's.doctor_id', 'd.full_name')
                ->orderByDesc('s.created_at')
                ->limit(4)
                ->get();

            foreach ($sips as $sip) {
                NotificationService::notifyAdminsForDoctorEvent(
                    (string) $sip->doctor_id,
                    'SIP',
                    "Pengajuan SIP ({$sip->application_code})",
                    "Dokter {$sip->full_name} mengajukan SIP {$sip->application_type} di " . ($sip->facility_name ?: 'Faskes Jejaring') . '.',
                    '/sip?application=' . urlencode((string) $sip->id),
                    'seed_sip:' . $sip->id
                );
                $created++;
            }
        }

        // 2. Dokumen SKP menunggu verifikasi -> /doctor-detail?id={doctor_id}
        if (Schema::hasTable('skp_entries')) {
            $entries = DB::table('skp_entries as e')
                ->join('doctors as d', 'e.doctor_id', '=', 'd.id')
                ->whereNull('d.deleted_at')
                ->where('e.status', 'SUBMITTED')
                ->select('e.id', 'e.doctor_id', 'e.title', 'e.domain', 'd.full_name')
                ->orderByDesc('e.updated_at')
                ->limit(4)
                ->get();

            foreach ($entries as $entry) {
                NotificationService::notifyAdminsForDoctorEvent(
                    (string) $entry->doctor_id,
                    'DOCUMENT',
                    'Verifikasi Bukti SKP (' . ($entry->domain ?: 'SKP') . ')',
                    "{$entry->full_name} mengunggah bukti: " . mb_strimwidth((string) ($entry->title ?: 'Kegiatan SKP'), 0, 90, '...'),
                    '/doctor-detail?id=' . urlencode((string) $entry->doctor_id),
                    'seed_doc:' . $entry->id
                );
                $created++;
            }
        }

        // 3. Persetujuan Kemenkes -> /doctor-detail?id={doctor_id}
        if (Schema::hasTable('doctor_kemenkes_consents')) {
            $consents = DB::table('doctor_kemenkes_consents as c')
                ->join('doctors as d', 'c.doctor_id', '=', 'd.id')
                ->whereNull('d.deleted_at')
                ->select('c.id', 'c.doctor_id', 'c.letter_number', 'd.full_name')
                ->orderByDesc('c.created_at')
                ->limit(3)
                ->get();

            foreach ($consents as $consent) {
                NotificationService::notifyAdminsForDoctorEvent(
                    (string) $consent->doctor_id,
                    'CONSENT',
                    'Persetujuan Kemenkes (' . ($consent->letter_number ?: 'Aktif') . ')',
                    "Dokter {$consent->full_name} telah menandatangani surat persetujuan akses Kemenkes.",
                    '/doctor-detail?id=' . urlencode((string) $consent->doctor_id),
                    'seed_consent:' . $consent->id
                );
                $created++;
            }
        }

        // 4. Konsultasi PIC (gunakan thread yg ada, atau buat 2 contoh dari dokter riil jika kosong)
        if (Schema::hasTable('pic_chat_threads')) {
            $threads = DB::table('pic_chat_threads as t')
                ->join('doctors as d', 't.doctor_id', '=', 'd.id')
                ->whereNull('d.deleted_at')
                ->select('t.id', 't.ticket_code', 't.doctor_id', 't.topic_label', 't.service_label', 'd.full_name')
                ->orderByDesc('t.last_message_at')
                ->limit(3)
                ->get();

            if ($threads->isEmpty()) {
                $sampleDocs = DB::table('doctors')
                    ->whereNull('deleted_at')
                    ->select('id', 'full_name', 'assigned_pic_id', 'branch_id')
                    ->limit(2)
                    ->get();

                foreach ($sampleDocs as $idx => $doc) {
                    $threadId = (string) Str::uuid();
                    $ticket = 'CHAT-' . $now->format('Ym') . '-' . strtoupper(Str::random(4));
                    $topic = $idx === 0 ? 'Verifikasi SKP' : 'Perpanjangan SIP';
                    $service = $idx === 0 ? 'Status Berkas & Bukti SKP' : 'Syarat & Alur Pengajuan SIP';
                    $body = $idx === 0
                        ? 'Selamat siang Admin PIC, mohon bantuannya memeriksa berkas SKP yang baru saya unggah.'
                        : 'Halo Admin PIC, saya ingin menanyakan status pengajuan perpanjangan SIP saya bulan ini.';

                    DB::table('pic_chat_threads')->insert([
                        'id' => $threadId,
                        'ticket_code' => $ticket,
                        'doctor_id' => $doc->id,
                        'assigned_pic_id' => $doc->assigned_pic_id,
                        'branch_id' => $doc->branch_id,
                        'topic_code' => $idx === 0 ? 'VERIFIKASI_SKP' : 'PERPANJANGAN_SIP',
                        'topic_label' => $topic,
                        'service_code' => $idx === 0 ? 'CEK_BERKAS_SKP' : 'ALUR_SIP',
                        'service_label' => $service,
                        'status' => 'OPEN',
                        'unread_for_pic' => 1,
                        'unread_for_doctor' => 0,
                        'last_message_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('pic_chat_messages')->insert([
                        'id' => (string) Str::uuid(),
                        'thread_id' => $threadId,
                        'sender_user_id' => null,
                        'sender_role' => 'DOKTER',
                        'sender_name' => $doc->full_name,
                        'body' => $body,
                        'created_at' => $now,
                    ]);

                    NotificationService::notifyAdminsForDoctorEvent(
                        (string) $doc->id,
                        'CHAT',
                        "Konsultasi Baru ({$ticket})",
                        "{$doc->full_name}: {$topic} — {$service}.",
                        '/chat?thread=' . urlencode($threadId),
                        'seed_chat:' . $threadId
                    );
                    $created++;
                }
            } else {
                foreach ($threads as $t) {
                    NotificationService::notifyAdminsForDoctorEvent(
                        (string) $t->doctor_id,
                        'CHAT',
                        "Konsultasi ({$t->ticket_code})",
                        "{$t->full_name}: {$t->topic_label} — {$t->service_label}.",
                        '/chat?thread=' . urlencode((string) $t->id),
                        'seed_chat:' . $t->id
                    );
                    $created++;
                }
            }
        }

        // 5. Dokter Prioritas Incomplete -> langsung ke /doctor-detail?id={doctor_id}
        $incompleteDocs = DB::table('doctors as d')
            ->leftJoin('doctor_skp_periods as sp', function ($join) {
                $join->on('sp.doctor_id', '=', 'd.id')->where('sp.is_active', '=', true);
            })
            ->whereNull('d.deleted_at')
            ->where('d.status', 'INCOMPLETE')
            ->select('d.id', 'd.full_name', 'sp.achieved_total_credits', 'sp.target_total_credits')
            ->orderBy('sp.achieved_total_credits')
            ->limit(4)
            ->get();

        foreach ($incompleteDocs as $doc) {
            $ach = number_format((float) ($doc->achieved_total_credits ?? 0), 1);
            $tgt = number_format((float) ($doc->target_total_credits ?? 160), 0);
            NotificationService::notifyAdminsForDoctorEvent(
                (string) $doc->id,
                'FOLLOW_UP',
                "Follow-Up SKP: {$doc->full_name}",
                "Capaian saat ini {$ach} / {$tgt} SKP. Klik untuk lihat detail & kirim pengingat.",
                '/doctor-detail?id=' . urlencode((string) $doc->id),
                'seed_fu:' . $doc->id
            );
            $created++;
        }

        $this->info("Berhasil menyinkronkan {$created} sumber notifikasi spesifik ke tabel user_notifications.");
        return self::SUCCESS;
    }
}
