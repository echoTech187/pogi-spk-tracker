<?php

namespace App\Console\Commands;

use App\Domain\Services\NotificationService;
use App\Domain\Services\SkpEvaluator;
use App\Infrastructure\External\WhatsApp\WhatsAppGatewayService;
use App\Mail\SkpFollowUpReminderMail;
use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/**
 * Otomasi Notifikasi Terjadwal (WA Gateway + Email + In-App) untuk:
 * 1. Pengingat masa berlaku SIP kedaluwarsa tepat pada H-180, H-90, dan H-30 (SIP utama & SIP jejaring).
 * 2. Pengingat capaian SKP tahunan tertinggal dari target tahunan berjalan (KMK 1111/2026).
 */
class RunScheduledRemindersCommand extends Command
{
    protected $signature = 'pogi:scheduled-reminders
        {--type=all : Jenis pengingat yang dijalankan: all, sip, atau skp}
        {--milestones=180,90,30 : Daftar hari sebelum SIP kedaluwarsa (default H-180, H-90, H-30)}
        {--date= : Tanggal acuan WIB (YYYY-MM-DD), default hari ini}
        {--dry-run : Simulasi tanpa menulis antrean WA atau mengirim Email}';

    protected $description = 'Jadwalkan notifikasi otomatis WA Gateway + Email untuk SIP H-180/H-90/H-30 & SKP tahunan tertinggal';

    public function handle(WhatsAppGatewayService $gateway): int
    {
        $dateOpt = trim((string) $this->option('date'));
        $now = $dateOpt !== ''
            ? Carbon::parse($dateOpt, 'Asia/Jakarta')->setTime(8, 0, 0)
            : Carbon::now('Asia/Jakarta');

        $type = strtolower(trim((string) $this->option('type')));
        if (!in_array($type, ['all', 'sip', 'skp'], true)) {
            $type = 'all';
        }

        $dryRun = (bool) $this->option('dry-run');
        $milestones = collect(explode(',', (string) $this->option('milestones')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0 && $v <= 365)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if (empty($milestones)) {
            $milestones = [180, 90, 30];
        }

        $summary = [
            'date_wib' => $now->toDateString(),
            'dry_run' => $dryRun,
            'sip' => [],
            'skp_annual_lag' => null,
        ];

        if ($type === 'all' || $type === 'sip') {
            foreach ($milestones as $days) {
                $summary['sip']["H-{$days}"] = $this->runSipMilestone($now, $days, $gateway, $dryRun);
            }
        }

        if ($type === 'all' || $type === 'skp') {
            $summary['skp_annual_lag'] = $this->runAnnualSkpLag($now, $gateway, $dryRun);
        }

        $this->line(json_encode($summary, JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    /**
     * Cek SIP utama (doctors.sip_expiry_date) & SIP jejaring (doctor_additional_institutions.sip_expiry_date)
     * yang tepat jatuh tempo pada H-{$days} dari $now.
     *
     * @return array<string, mixed>
     */
    private function runSipMilestone(Carbon $now, int $days, WhatsAppGatewayService $gateway, bool $dryRun): array
    {
        $targetDate = $now->copy()->addDays($days)->toDateString();
        $templateType = "SIP_EXPIRY_H{$days}";
        $campaignId = (string) Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            "pogi-sip-reminder:{$now->toDateString()}:H-{$days}"
        );

        // 1. SIP Utama dari tabel doctors
        $primaryMatches = DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('institutions as inst', 'd.primary_institution_id', '=', 'inst.id')
            ->whereNull('d.deleted_at')
            ->whereDate('d.sip_expiry_date', $targetDate)
            ->select(
                'd.id as doctor_id',
                'd.user_id',
                'd.full_name',
                'd.email',
                'd.whatsapp_number',
                'd.sip_number',
                'd.sip_expiry_date',
                'b.branch_name',
                'inst.name as institution_name'
            )
            ->get()
            ->map(fn ($r) => [
                'doctor_id' => (string) $r->doctor_id,
                'user_id' => $r->user_id ? (string) $r->user_id : null,
                'full_name' => (string) $r->full_name,
                'email' => trim((string) ($r->email ?? '')),
                'whatsapp_number' => (string) ($r->whatsapp_number ?? ''),
                'sip_number' => (string) ($r->sip_number ?: 'SIP Utama'),
                'sip_expiry_date' => Carbon::parse($r->sip_expiry_date)->format('d M Y'),
                'branch_name' => (string) ($r->branch_name ?? 'PP POGI'),
                'institution_name' => (string) ($r->institution_name ?: 'Faskes Utama'),
                'sip_scope' => 'SIP Utama',
            ]);

        // 2. SIP Jejaring dari doctor_additional_institutions (jika tabel ada)
        $additionalMatches = collect();
        if (Schema::hasTable('doctor_additional_institutions')) {
            $additionalMatches = DB::table('doctor_additional_institutions as dai')
                ->join('doctors as d', 'dai.doctor_id', '=', 'd.id')
                ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
                ->leftJoin('institutions as inst', 'dai.institution_id', '=', 'inst.id')
                ->whereNull('d.deleted_at')
                ->whereNotNull('dai.sip_expiry_date')
                ->whereDate('dai.sip_expiry_date', $targetDate)
                ->select(
                    'd.id as doctor_id',
                    'd.user_id',
                    'd.full_name',
                    'd.email',
                    'd.whatsapp_number',
                    'dai.sip_number',
                    'dai.sip_expiry_date',
                    'b.branch_name',
                    'inst.name as institution_name'
                )
                ->get()
                ->map(fn ($r) => [
                    'doctor_id' => (string) $r->doctor_id,
                    'user_id' => $r->user_id ? (string) $r->user_id : null,
                    'full_name' => (string) $r->full_name,
                    'email' => trim((string) ($r->email ?? '')),
                    'whatsapp_number' => (string) ($r->whatsapp_number ?? ''),
                    'sip_number' => (string) ($r->sip_number ?: 'SIP Praktik Jejaring'),
                    'sip_expiry_date' => Carbon::parse($r->sip_expiry_date)->format('d M Y'),
                    'branch_name' => (string) ($r->branch_name ?? 'PP POGI'),
                    'institution_name' => (string) ($r->institution_name ?: 'Faskes Jejaring'),
                    'sip_scope' => 'SIP Jejaring',
                ]);
        }

        // Deduplikasi per dokter+nomor SIP agar tidak mengirim dobel
        $recipients = $primaryMatches
            ->concat($additionalMatches)
            ->unique(fn ($item) => $item['doctor_id'] . '|' . $item['sip_number'])
            ->values();

        if ($recipients->isEmpty()) {
            return [
                'target_expiry_date' => $targetDate,
                'matched' => 0,
                'wa_queued' => 0,
                'email_queued' => 0,
                'skipped_duplicate' => false,
            ];
        }

        if ($dryRun) {
            return [
                'target_expiry_date' => $targetDate,
                'matched' => $recipients->count(),
                'wa_queued' => 0,
                'email_queued' => 0,
                'dry_run' => true,
            ];
        }

        $urgencyLabel = $days <= 30
            ? 'PERINGATAN MENDESAK (H-30)'
            : ($days <= 90 ? 'Pengingat Persiapan (H-90)' : 'Pengingat Dini (H-180)');

        $waQueued = 0;
        $emailQueued = 0;
        $skippedNoPhone = 0;
        $campaignInserted = false;

        DB::transaction(function () use (
            $now,
            $days,
            $targetDate,
            $templateType,
            $campaignId,
            $urgencyLabel,
            $recipients,
            $gateway,
            &$waQueued,
            &$emailQueued,
            &$skippedNoPhone,
            &$campaignInserted
        ) {
            $inserted = DB::table('wa_blast_campaigns')->insertOrIgnore([
                'id' => $campaignId,
                'title' => "Otomasi Pengingat SIP H-{$days} ({$now->format('d M Y')})",
                'trigger_type' => 'INDIVIDUAL_REMINDER',
                'template_type' => $templateType,
                'message_template' => "Yth. [Nama Dokter], {$urgencyLabel}: masa berlaku [SIP] berakhir [Tanggal] ({$days} hari lagi).",
                'target_filters' => json_encode([
                    'kind' => 'SIP_EXPIRY',
                    'days_before' => $days,
                    'target_expiry_date' => $targetDate,
                    'channels' => ['whatsapp', 'email'],
                ]),
                'total_recipients' => 0,
                'successful_sends' => 0,
                'failed_sends' => 0,
                'created_by_user_id' => DB::table('users')->where('role', 'SUPER_ADMIN')->value('id'),
                'created_at' => $now,
            ]);

            if ($inserted !== 1) {
                return;
            }
            $campaignInserted = true;

            $queueRows = [];
            $portalUrl = rtrim((string) config('app.url'), '/') . '/doctor/login';

            foreach ($recipients as $item) {
                $messageBody = "Yth. {$item['full_name']}, {$urgencyLabel} dari POGI SKP Tracker: "
                    . "{$item['sip_scope']} ({$item['sip_number']}) di {$item['institution_name']} akan berakhir pada {$item['sip_expiry_date']} ({$days} hari lagi). "
                    . "Mohon segera periksa kecukupan 160 SKP dan ajukan rekomendasi perpanjangan SIP melalui Portal Mandiri Dokter: {$portalUrl}";

                $waDigits = $gateway->normalizeDigits($item['whatsapp_number']);
                if ($waDigits !== '' && strlen($waDigits) >= 9) {
                    $queueRows[] = [
                        'id' => (string) Str::uuid(),
                        'campaign_id' => $campaignId,
                        'doctor_id' => $item['doctor_id'],
                        'recipient_phone' => '+' . $waDigits,
                        'recipient_name' => $item['full_name'],
                        'message_body' => $messageBody,
                        'status' => 'QUEUED',
                        'retry_count' => 0,
                        'jitter_ms' => rand(1500, 3000),
                        'scheduled_at' => $now,
                        'created_at' => $now,
                    ];
                } else {
                    $skippedNoPhone++;
                }

                if ($item['email'] !== '' && filter_var($item['email'], FILTER_VALIDATE_EMAIL)) {
                    try {
                        Mail::to($item['email'])->queue(new SkpFollowUpReminderMail(
                            doctorName: $item['full_name'],
                            branchName: $item['branch_name'],
                            messageBody: $messageBody,
                            targetLabel: "Pengingat Masa Berlaku SIP • H-{$days}"
                        ));
                        $emailQueued++;
                    } catch (\Throwable $e) {
                        Log::warning('Scheduled SIP email reminder failed to queue', [
                            'doctor_id' => $item['doctor_id'],
                            'days' => $days,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                $this->recordDoctorInAppNotification(
                    $item['user_id'],
                    "sip_expiry_h{$days}:{$item['doctor_id']}:{$targetDate}",
                    "Pengingat SIP H-{$days}",
                    "{$item['sip_scope']} ({$item['sip_number']}) berakhir {$item['sip_expiry_date']} ({$days} hari lagi). Segera siapkan perpanjangan SIP.",
                    '/portal/sip'
                );
            }

            if (!empty($queueRows)) {
                DB::table('wa_message_queue')->insert($queueRows);
                $waQueued = count($queueRows);
            }

            DB::table('wa_blast_campaigns')->where('id', $campaignId)->update([
                'total_recipients' => $waQueued,
                'target_filters' => json_encode([
                    'kind' => 'SIP_EXPIRY',
                    'days_before' => $days,
                    'target_expiry_date' => $targetDate,
                    'channels' => ['whatsapp', 'email'],
                    'wa_queued' => $waQueued,
                    'email_queued' => $emailQueued,
                    'skipped_no_phone' => $skippedNoPhone,
                ]),
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => null,
                'action' => "CRON_SIP_REMINDER_H{$days}",
                'entity_name' => 'wa_blast_campaigns',
                'entity_id' => $campaignId,
                'new_values' => json_encode([
                    'days_before' => $days,
                    'target_expiry_date' => $targetDate,
                    'matched' => $recipients->count(),
                    'wa_queued' => $waQueued,
                    'email_queued' => $emailQueued,
                    'skipped_no_phone' => $skippedNoPhone,
                ]),
                'user_agent' => 'Laravel Scheduler (pogi:scheduled-reminders)',
                'created_at' => $now,
            ]);
        });

        return [
            'target_expiry_date' => $targetDate,
            'matched' => $recipients->count(),
            'wa_queued' => $waQueued,
            'email_queued' => $emailQueued,
            'skipped_no_phone' => $skippedNoPhone,
            'skipped_duplicate' => !$campaignInserted,
        ];
    }

    /**
     * Deteksi dokter dengan capaian SKP tahunan tertinggal dari target tahunan berjalan
     * (KMK No. HK.01.07/MENKES/1111/2026) dan kirim pengingat otomatis WA + Email (idempoten per bulan).
     *
     * @return array<string, mixed>
     */
    private function runAnnualSkpLag(Carbon $now, WhatsAppGatewayService $gateway, bool $dryRun): array
    {
        $reg = SkpRegulationSetting::getActiveSettings();
        $campaignId = (string) Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            'pogi-skp-annual-lag:' . $now->format('Y-m')
        );

        $laggingDoctors = [];

        DB::table('doctors as d')
            ->join('doctor_skp_periods as p', function ($j) {
                $j->on('d.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->whereNull('d.deleted_at')
            ->where('d.status', '!=', 'COMPLETE')
            ->select(
                'd.id',
                'd.user_id',
                'd.full_name',
                'd.email',
                'd.whatsapp_number',
                'b.branch_name',
                'p.start_date',
                'p.end_date',
                'p.target_total_credits',
                'p.target_pelayanan_credits',
                'p.target_pembelajaran_credits',
                'p.target_pengabdian_credits',
                DB::raw('COALESCE(p.achieved_pelayanan_credits, 0) as pel_credits'),
                DB::raw('COALESCE(p.achieved_pembelajaran_credits, 0) as pemb_credits'),
                DB::raw('COALESCE(p.achieved_pengabdian_credits, 0) as peng_credits')
            )
            ->orderBy('d.id')
            ->chunkById(250, function ($chunk) use ($reg, $now, &$laggingDoctors) {
                foreach ($chunk as $doc) {
                    $achieved = $reg->effectiveTotalCredits(
                        (float) ($doc->pel_credits ?? 0),
                        (float) ($doc->pemb_credits ?? 0),
                        (float) ($doc->peng_credits ?? 0)
                    );
                    $pace = SkpEvaluator::calculateAnnualPace($doc->start_date, $doc->end_date, $achieved, $reg, $now, $doc);
                    $shortfall = (float) ($pace['year_shortfall'] ?? 0);
                    if ($shortfall > 0.0) {
                        $laggingDoctors[] = [
                            'doctor_id' => (string) $doc->id,
                            'user_id' => $doc->user_id ? (string) $doc->user_id : null,
                            'full_name' => (string) $doc->full_name,
                            'email' => trim((string) ($doc->email ?? '')),
                            'whatsapp_number' => (string) ($doc->whatsapp_number ?? ''),
                            'branch_name' => (string) ($doc->branch_name ?? 'PP POGI'),
                            'current_year' => (int) ($pace['current_year'] ?? 1),
                            'achieved' => round($achieved, 1),
                            'year_target_total' => (float) ($pace['year_target_total'] ?? 32),
                            'year_shortfall' => round($shortfall, 1),
                        ];
                    }
                }
            }, 'd.id', 'id');

        if (empty($laggingDoctors)) {
            return [
                'month' => $now->format('Y-m'),
                'matched' => 0,
                'wa_queued' => 0,
                'email_queued' => 0,
                'skipped_duplicate' => false,
            ];
        }

        if ($dryRun) {
            return [
                'month' => $now->format('Y-m'),
                'matched' => count($laggingDoctors),
                'wa_queued' => 0,
                'email_queued' => 0,
                'dry_run' => true,
            ];
        }

        $waQueued = 0;
        $emailQueued = 0;
        $skippedNoPhone = 0;
        $campaignInserted = false;

        DB::transaction(function () use (
            $now,
            $campaignId,
            $laggingDoctors,
            $gateway,
            &$waQueued,
            &$emailQueued,
            &$skippedNoPhone,
            &$campaignInserted
        ) {
            $inserted = DB::table('wa_blast_campaigns')->insertOrIgnore([
                'id' => $campaignId,
                'title' => 'Otomasi Pengingat Capaian SKP Tahunan Tertinggal (' . $now->format('M Y') . ')',
                'trigger_type' => 'INDIVIDUAL_REMINDER',
                'template_type' => 'SKP_ANNUAL_LAG',
                'message_template' => 'Yth. [Nama Dokter], capaian SKP Tahun ke-[Tahun] Anda masih tertinggal [Kekurangan] SKP dari target tahunan [Target] SKP.',
                'target_filters' => json_encode([
                    'kind' => 'SKP_ANNUAL_LAG',
                    'month' => $now->format('Y-m'),
                    'channels' => ['whatsapp', 'email'],
                ]),
                'total_recipients' => 0,
                'successful_sends' => 0,
                'failed_sends' => 0,
                'created_by_user_id' => DB::table('users')->where('role', 'SUPER_ADMIN')->value('id'),
                'created_at' => $now,
            ]);

            if ($inserted !== 1) {
                return;
            }
            $campaignInserted = true;

            $queueRows = [];
            $portalUrl = rtrim((string) config('app.url'), '/') . '/doctor/login';

            foreach ($laggingDoctors as $item) {
                $messageBody = "Yth. {$item['full_name']}, pengingat bulanan POGI SKP Tracker: "
                    . "capaian SKP Tahun ke-{$item['current_year']} Anda saat ini {$item['achieved']} SKP "
                    . "(tertinggal {$item['year_shortfall']} SKP dari target kumulatif {$item['year_target_total']} SKP). "
                    . "Silakan unggah bukti sertifikat atau cek Detektor Kekurangan di Portal Mandiri Dokter: {$portalUrl}";

                $waDigits = $gateway->normalizeDigits($item['whatsapp_number']);
                if ($waDigits !== '' && strlen($waDigits) >= 9) {
                    $queueRows[] = [
                        'id' => (string) Str::uuid(),
                        'campaign_id' => $campaignId,
                        'doctor_id' => $item['doctor_id'],
                        'recipient_phone' => '+' . $waDigits,
                        'recipient_name' => $item['full_name'],
                        'message_body' => $messageBody,
                        'status' => 'QUEUED',
                        'retry_count' => 0,
                        'jitter_ms' => rand(1500, 3000),
                        'scheduled_at' => $now,
                        'created_at' => $now,
                    ];
                } else {
                    $skippedNoPhone++;
                }

                if ($item['email'] !== '' && filter_var($item['email'], FILTER_VALIDATE_EMAIL)) {
                    try {
                        Mail::to($item['email'])->queue(new SkpFollowUpReminderMail(
                            doctorName: $item['full_name'],
                            branchName: $item['branch_name'],
                            messageBody: $messageBody,
                            targetLabel: "Pengingat Capaian SKP Tahunan • Tahun ke-{$item['current_year']}"
                        ));
                        $emailQueued++;
                    } catch (\Throwable $e) {
                        Log::warning('Scheduled SKP lag email reminder failed to queue', [
                            'doctor_id' => $item['doctor_id'],
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                $this->recordDoctorInAppNotification(
                    $item['user_id'],
                    "skp_annual_lag:{$item['doctor_id']}:{$now->format('Y-m')}",
                    'Capaian SKP Tahunan Tertinggal',
                    "Kekurangan Tahun ke-{$item['current_year']} sebesar {$item['year_shortfall']} SKP. Cek Detektor Kekurangan untuk rincian per ranah.",
                    '/portal/deficits'
                );
            }

            if (!empty($queueRows)) {
                foreach (array_chunk($queueRows, 250) as $batch) {
                    DB::table('wa_message_queue')->insert($batch);
                }
                $waQueued = count($queueRows);
            }

            DB::table('wa_blast_campaigns')->where('id', $campaignId)->update([
                'total_recipients' => $waQueued,
                'target_filters' => json_encode([
                    'kind' => 'SKP_ANNUAL_LAG',
                    'month' => $now->format('Y-m'),
                    'channels' => ['whatsapp', 'email'],
                    'wa_queued' => $waQueued,
                    'email_queued' => $emailQueued,
                    'skipped_no_phone' => $skippedNoPhone,
                ]),
            ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => null,
                'action' => 'CRON_SKP_ANNUAL_LAG',
                'entity_name' => 'wa_blast_campaigns',
                'entity_id' => $campaignId,
                'new_values' => json_encode([
                    'month' => $now->format('Y-m'),
                    'matched' => count($laggingDoctors),
                    'wa_queued' => $waQueued,
                    'email_queued' => $emailQueued,
                    'skipped_no_phone' => $skippedNoPhone,
                ]),
                'user_agent' => 'Laravel Scheduler (pogi:scheduled-reminders)',
                'created_at' => $now,
            ]);
        });

        return [
            'month' => $now->format('Y-m'),
            'matched' => count($laggingDoctors),
            'wa_queued' => $waQueued,
            'email_queued' => $emailQueued,
            'skipped_no_phone' => $skippedNoPhone,
            'skipped_duplicate' => !$campaignInserted,
        ];
    }

    private function recordDoctorInAppNotification(
        ?string $userId,
        string $notifKey,
        string $title,
        string $message,
        string $actionUrl
    ): void {
        if (!$userId || !NotificationService::hasTable()) {
            return;
        }

        try {
            $exists = DB::table('user_notifications')
                ->where('user_id', $userId)
                ->where('notif_key', $notifKey)
                ->exists();
            if ($exists) {
                return;
            }
            $now = Carbon::now('Asia/Jakarta');
            DB::table('user_notifications')->insert([
                'user_id' => $userId,
                'notif_key' => $notifKey,
                'type' => 'FOLLOW_UP',
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (\Throwable) {
            // Non-fatal
        }
    }
}
