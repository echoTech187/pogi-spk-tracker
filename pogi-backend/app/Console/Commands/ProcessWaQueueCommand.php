<?php

namespace App\Console\Commands;

use App\Infrastructure\External\WhatsApp\WhatsAppGatewayService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessWaQueueCommand extends Command
{
    protected $signature = 'pogi:wa-process-queue {--limit=15 : Maksimal 15 pesan/menit }';
    protected $description = 'Proses antrean wa_message_queue dengan anti-ban jitter 1500-3000ms (maks 15 pesan/menit)';

    public function handle(WhatsAppGatewayService $gateway): int
    {
        $limit = min(15, max(1, (int) $this->option('limit')));

        $messages = DB::table('wa_message_queue')
            ->where('status', 'QUEUED')
            ->where('scheduled_at', '<=', Carbon::now('Asia/Jakarta'))
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        if ($messages->isEmpty()) {
            return self::SUCCESS;
        }

        $sentCount = 0;
        foreach ($messages as $item) {
            // Compare-and-set claim means overlapping workers cannot send the same row.
            $claimed = DB::table('wa_message_queue')
                ->where('id', $item->id)
                ->where('status', 'QUEUED')
                ->update(['status' => 'PROCESSING']);
            if ($claimed !== 1) {
                continue;
            }

            $jitterMs = max(1500, min(3000, (int) ($item->jitter_ms ?: rand(1500, 3000))));
            usleep($jitterMs * 1000);

            $result = $gateway->sendText($item->recipient_phone, (string) $item->message_body, 10);
            if (!$result['configured']) {
                $status = 'PENDING_MANUAL_WA';
                $failureReason = $result['error'];
            } elseif ($result['sent']) {
                $status = 'SENT';
                $failureReason = null;
            } else {
                $status = 'FAILED';
                $failureReason = $result['error'];
            }

            $now = Carbon::now('Asia/Jakarta');
            DB::table('wa_message_queue')
                ->where('id', $item->id)
                ->where('status', 'PROCESSING')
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
