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

        $doctors = DB::table('doctors')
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
                DB::raw('COALESCE(p.achieved_total_credits, 0) as total_credits')
            )
            ->get();

        $templateText = 'Yth. [Nama Dokter], pengingat ' . $trigger . ' cutoff bulanan POGI SKP Tracker: kekurangan target Tahun berjalan Anda saat ini [Kekurangan] SKP. Mohon unggah tautan Google Drive bukti kegiatan melalui portal anggota.';
        $campaignId = (string) Str::uuid();
        DB::table('wa_blast_campaigns')->insert([
            'id' => $campaignId,
            'title' => "Pengingat Otomatis {$trigger} Cutoff SKP (" . $now->format('M Y') . ')',
            'trigger_type' => $trigger,
            'template_type' => $trigger === 'H-2' ? 'CUTOFF_H2' : 'CUTOFF_H7',
            'message_template' => $templateText,
            'target_filters' => json_encode(['status' => 'INCOMPLETE', 'channels' => ['whatsapp']]),
            'total_recipients' => $doctors->count(),
            'successful_sends' => 0,
            'failed_sends' => 0,
            'created_by_user_id' => DB::table('users')->where('role', 'SUPER_ADMIN')->value('id'),
            'created_at' => $now,
        ]);

        $queueRows = [];
        foreach ($doctors as $doc) {
            $achieved = (float) ($doc->total_credits ?? 0);
            $pace = SkpEvaluator::calculateAnnualPace($doc->start_date, $doc->end_date, $achieved, $reg, $now, $doc);
            $yearNum = $pace['current_year'];
            $shortfall = $pace['year_shortfall'];
            $msg = "Yth. {$doc->full_name}, pengingat {$trigger} cutoff bulanan POGI SKP Tracker: kekurangan target Tahun ke-{$yearNum} Anda saat ini {$shortfall} SKP (dari target tahunan {$pace['year_target_total']} SKP). Mohon unggah tautan Google Drive bukti kegiatan melalui portal anggota.";

            $queueRows[] = [
                'id' => (string) Str::uuid(),
                'campaign_id' => $campaignId,
                'doctor_id' => $doc->id,
                'recipient_phone' => $doc->whatsapp_number ?: '+6281200000000',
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
            foreach (array_chunk($queueRows, 100) as $chunk) {
                DB::table('wa_message_queue')->insert($chunk);
            }
        }

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => null,
            'action' => "CRON_TRIGGER_{$trigger}",
            'entity_name' => 'wa_blast_campaigns',
            'entity_id' => $campaignId,
            'new_values' => json_encode([
                'message' => "Otomasi {$trigger}: {$doctors->count()} dokter status Incomplete dimasukkan ke antrean WA dengan jitter 1500-3000ms.",
            ]),
            'user_agent' => 'Laravel Scheduler (pogi:wa-reminder)',
            'created_at' => $now,
        ]);

        $this->info("WA Reminder {$trigger}: {$doctors->count()} pesan masuk ke wa_message_queue.");
        return self::SUCCESS;
    }
}

