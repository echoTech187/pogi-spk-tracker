<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ProcessWaQueueCommand extends Command
{
    protected $signature = 'pogi:wa-process-queue {--limit=15 : Maksimal 15 pesan/menit }';
    protected $description = 'Proses antrean wa_message_queue dengan anti-ban jitter 1500-3000ms (maks 15 pesan/menit)';

    public function handle(): int
    {
        $limit = min(15, max(1, (int) $this->option('limit')));
        $gatewayUrl = config('services.whatsapp.gateway_url');
        $gatewayToken = config('services.whatsapp.gateway_token');

        $messages = DB::table('wa_message_queue')
            ->where('status', 'QUEUED')
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        if ($messages->isEmpty()) {
            return self::SUCCESS;
        }

        $sentCount = 0;
        foreach ($messages as $item) {
            $jitterMs = max(1500, min(3000, (int) ($item->jitter_ms ?: rand(1500, 3000))));
            usleep($jitterMs * 1000);

            $status = 'PENDING_MANUAL_WA';
            $failureReason = 'Gateway WhatsApp API belum dikonfigurasi — gunakan pengiriman wa.me manual.';

            if (!empty($gatewayUrl)) {
                try {
                    $resp = Http::withToken((string) $gatewayToken)
                        ->timeout(10)
                        ->post($gatewayUrl, [
                            'to' => $item->recipient_phone,
                            'message' => $item->message_body,
                        ]);
                    if ($resp->successful()) {
                        $status = 'SENT';
                        $failureReason = null;
                    } else {
                        $status = 'FAILED';
                        $failureReason = 'Gateway HTTP ' . $resp->status();
                    }
                } catch (\Throwable $e) {
                    $status = 'FAILED';
                    $failureReason = 'Gateway timeout / koneksi gagal';
                }
            }

            $now = Carbon::now('Asia/Jakarta');
            DB::table('wa_message_queue')
                ->where('id', $item->id)
                ->update([
                    'status' => $status,
                    'retry_count' => $status === 'FAILED' ? ((int) $item->retry_count + 1) : (int) $item->retry_count,
                    'sent_at' => $status === 'SENT' ? $now : null,
                    'failure_reason' => $failureReason,
                ]);

            if (!empty($item->campaign_id)) {
                if ($status === 'SENT') {
                    DB::table('wa_blast_campaigns')->where('id', $item->campaign_id)->increment('successful_sends');
                } elseif ($status === 'FAILED') {
                    DB::table('wa_blast_campaigns')->where('id', $item->campaign_id)->increment('failed_sends');
                }
            }

            $sentCount++;
        }

        $this->info("Berhasil memproses {$sentCount} pesan antrean WA.");
        return self::SUCCESS;
    }
}
