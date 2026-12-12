<?php

namespace App\Console\Commands;

use App\Domain\Services\SkpEvaluator;
use App\Models\SkpRegulationSetting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RunWaReminderCommand extends Command
{
    protected $signature = 'pogi:wa-reminder {--trigger=H-7 : H-7 atau H-2 sebelum akhir bulan}';
    protected $description = 'Jadwalkan antrean WhatsApp Blast otomatis H-7 & H-2 sebelum akhir bulan (cutoff bulanan)';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $trigger = strtoupper((string) $this->option('trigger')) === 'H-2' ? 'H-2' : 'H-7';
        $reg = SkpRegulationSetting::getActiveSettings();

        $templateText = 'Yth. [Nama Dokter], pengingat ' . $trigger . ' cutoff bulanan POGI SKP Tracker: kekurangan target Tahun berjalan Anda saat ini [Kekurangan] SKP. Mohon unggah tautan Google Drive bukti kegiatan melalui portal anggota.';
        // A deterministic campaign key makes repeat and overlapping cron invocations idempotent.
        $campaignId = (string) \Ramsey\Uuid\Uuid::uuid5(\Ramsey\Uuid\Uuid::NAMESPACE_URL, 'pogi-wa-reminder:' . $now->format('Y-m') . ':' . $trigger);
        $campaignInserted = false;
        $queuedCount = 0;
        $skippedNoPhone = 0;

        DB::transaction(function () use ($now, $trigger, $reg, $templateText, $campaignId, &$campaignInserted, &$queuedCount, &$skippedNoPhone) {
            $inserted = DB::table('wa_blast_campaigns')->insertOrIgnore([
                'id' => $campaignId,
                'title' => "Pengingat Otomatis {$trigger} Cutoff SKP (" . $now->format('M Y') . ')',
                'trigger_type' => $trigger,
                'template_type' => $trigger === 'H-2' ? 'CUTOFF_H2' : 'CUTOFF_H7',
                'message_template' => $templateText,
                'target_filters' => json_encode(['status' => 'INCOMPLETE', 'channels' => ['whatsapp']]),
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

            DB::table('doctors')
                ->leftJoin('doctor_skp_periods as p', function ($j) {
                    $j->on('doctors.id', '=', 'p.doctor_id')->where('p.is_active', true);
                })
                ->whereNull('doctors.deleted_at')
                ->where('doctors.status', '!=', 'COMPLETE')
                ->select(
                    'doctors.id',
                    'doctors.full_name',
                    'doctors.whatsapp_number',
                    'p.start_date',
                    'p.end_date',
                    'p.target_total_credits',
                    'p.target_pelayanan_credits',
                    'p.target_pembelajaran_credits',
                    'p.target_pengabdian_credits',
                    DB::raw('COALESCE(p.achieved_pelayanan_credits, 0) as pel_credits'),
                    DB::raw('COALESCE(p.achieved_pembelajaran_credits, 0) as pemb_credits'),
                    DB::raw('COALESCE(p.achieved_pengabdian_credits, 0) as peng_credits'),
                    DB::raw('COALESCE(p.achieved_total_credits, 0) as total_credits')
                )
                ->orderBy('doctors.id')
                ->chunkById(250, function ($chunkDoctors) use ($campaignId, $reg, $now, $trigger, &$queuedCount, &$skippedNoPhone) {
                    $queueRows = [];
                    foreach ($chunkDoctors as $doc) {
                        $rawPhone = trim((string) ($doc->whatsapp_number ?? ''));
                        $waDigits = preg_replace('/\D+/', '', $rawPhone);
                        if ($waDigits !== '') {
                            if (str_starts_with($waDigits, '0')) {
                                $waDigits = '62' . substr($waDigits, 1);
                            } elseif (!str_starts_with($waDigits, '62')) {
                                $waDigits = '62' . $waDigits;
                            }
                        }

                        if ($waDigits === '' || strlen($waDigits) < 9) {
                            $skippedNoPhone++;
                            continue;
                        }

                        $achieved = $reg->effectiveTotalCredits(
                            (float) ($doc->pel_credits ?? 0),
                            (float) ($doc->pemb_credits ?? 0),
                            (float) ($doc->peng_credits ?? 0)
                        );
                        $pace = SkpEvaluator::calculateAnnualPace($doc->start_date, $doc->end_date, $achieved, $reg, $now, $doc);
                        $yearNum = $pace['current_year'];
                        $shortfall = $pace['year_shortfall'];
                        $msg = "Yth. {$doc->full_name}, pengingat {$trigger} cutoff bulanan POGI SKP Tracker: kekurangan target Tahun ke-{$yearNum} Anda saat ini {$shortfall} SKP (dari target tahunan {$pace['year_target_total']} SKP). Mohon unggah tautan Google Drive bukti kegiatan melalui portal anggota.";

                        $queueRows[] = [
                            'id' => (string) Str::uuid(),
                            'campaign_id' => $campaignId,
                            'doctor_id' => $doc->id,
                            'recipient_phone' => '+' . $waDigits,
                            'recipient_name' => $doc->full_name,
                            'message_body' => $msg,
                            'status' => 'QUEUED',
                            'retry_count' => 0,
                            'jitter_ms' => rand(1500, 3000),
                            'scheduled_at' => $now,
                            'created_at' => $now,
                        ];
                    }

                    if (!empty($queueRows)) {
                        DB::table('wa_message_queue')->insert($queueRows);
                        $queuedCount += count($queueRows);
                    }
                }, 'doctors.id', 'id');

            DB::table('wa_blast_campaigns')
                ->where('id', $campaignId)
                ->update([
                    'total_recipients' => $queuedCount,
                    'target_filters' => json_encode([
                        'status' => 'INCOMPLETE',
                        'channels' => ['whatsapp'],
                        'queued_count' => $queuedCount,
                        'skipped_no_phone' => $skippedNoPhone,
                    ]),
                ]);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => null,
                'action' => "CRON_TRIGGER_{$trigger}",
                'entity_name' => 'wa_blast_campaigns',
                'entity_id' => $campaignId,
                'new_values' => json_encode([
                    'queued_count' => $queuedCount,
                    'skipped_no_phone' => $skippedNoPhone,
                    'message' => "Otomasi {$trigger}: {$queuedCount} dokter masuk antrean WA dengan jitter 1500-3000ms" . ($skippedNoPhone > 0 ? " ({$skippedNoPhone} dilewati karena nomor WA kosong/tidak valid)." : '.'),
                ]),
                'user_agent' => 'Laravel Scheduler (pogi:wa-reminder)',
                'created_at' => $now,
            ]);
        });

        if (!$campaignInserted) {
            $this->info("WA Reminder {$trigger} untuk {$now->format('Y-m')} sudah dijadwalkan; tidak ada duplikasi.");
            return self::SUCCESS;
        }

        $this->info("WA Reminder {$trigger}: {$queuedCount} pesan masuk ke wa_message_queue, {$skippedNoPhone} dilewati (tanpa nomor WA valid).");
        return self::SUCCESS;
    }
}

