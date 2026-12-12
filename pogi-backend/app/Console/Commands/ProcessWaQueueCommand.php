<?php

namespace App\Console\Commands;

use App\Infrastructure\External\WhatsApp\WhatsAppGatewayService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessWaQueueCommand extends Command
{
    protected $signature = 'pogi:wa-process-queue {--limit=15 : Maksimal 15 pesan/menit }';
    protected $description = 'Proses antrean wa_message_queue dengan anti-ban jitter 1500-3000ms (maks 15 pesan/menit)';

    public function handle(WhatsAppGatewayService $gateway): int
    {
        $lock = null;
        try {
            $lock = Cache::lock('pogi:wa-process-queue', 120);
            if (!$lock->get()) {
                return self::SUCCESS;
            }
        } catch (\Throwable) {
            $lock = null;
        }

        try {
            $limit = min(15, max(1, (int) $this->option('limit')));
            $staleCutoff = Carbon::now('Asia/Jakarta')->subMinutes(5);

            try {
                $messages = $this->claimEligibleQueueBatch($staleCutoff, $limit);
            } catch (QueryException $e) {
                if (!$this->isTransientConnectionError($e)) {
                    throw $e;
                }
                // Brief Docker/WSL2 DNS or TiDB Cloud cold-connect hiccup: retry once before skipping this 1-minute tick.
                usleep(1500000);
                try {
                    DB::reconnect();
                    $messages = $this->claimEligibleQueueBatch($staleCutoff, $limit);
                } catch (QueryException $retryEx) {
                    if (!$this->isTransientConnectionError($retryEx)) {
                        throw $retryEx;
                    }
                    Log::warning('pogi:wa-process-queue skipped tick due to transient DB connection error', [
                        'error' => $retryEx->getMessage(),
                    ]);
                    $this->warn('Koneksi database/DNS sedang bermasalah sementara; antrean akan dicoba ulang pada tick berikutnya.');
                    return self::SUCCESS;
                }
            }

            if ($messages->isEmpty()) {
                return self::SUCCESS;
            }

        $gatewayConfigured = trim((string) config('services.whatsapp.gateway_url', '')) !== '';
        $sentCount = 0;
        foreach ($messages as $item) {
            // Compare-and-set claim means overlapping workers cannot send the same row.
            $claimed = DB::table('wa_message_queue')
                ->where('id', $item->id)
                ->where('status', 'QUEUED')
                ->update([
                    'status' => 'PROCESSING',
                    'scheduled_at' => Carbon::now('Asia/Jakarta'),
                ]);
            if ($claimed !== 1) {
                continue;
            }

            if ($gatewayConfigured) {
                $jitterMs = max(1500, min(3000, (int) ($item->jitter_ms ?: rand(1500, 3000))));
                usleep($jitterMs * 1000);
            }

            $result = $gateway->sendText($item->recipient_phone, (string) $item->message_body, 10);
            $newRetryCount = (int) $item->retry_count;
            $scheduledRetryAt = $item->scheduled_at;
            if (!$result['configured']) {
                $status = 'PENDING_MANUAL_WA';
                $failureReason = $result['error'];
            } elseif ($result['sent']) {
                $status = 'SENT';
                $failureReason = null;
            } else {
                $newRetryCount++;
                $statusCode = $result['status_code'] ?? null;
                $isTransient = $statusCode === null || $statusCode >= 500;
                if ($isTransient && $newRetryCount < 3) {
                    $status = 'QUEUED';
                    $scheduledRetryAt = Carbon::now('Asia/Jakarta')->addMinutes(2);
                } else {
                    $status = 'FAILED';
                }
                $failureReason = $result['error'];
            }

            $now = Carbon::now('Asia/Jakarta');
            DB::table('wa_message_queue')
                ->where('id', $item->id)
                ->where('status', 'PROCESSING')
                ->update([
                    'status' => $status,
                    'retry_count' => $newRetryCount,
                    'scheduled_at' => $scheduledRetryAt,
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
        } finally {
            try {
                $lock?->release();
            } catch (\Throwable) {
                // Non-fatal
            }
        }
    }

    private function claimEligibleQueueBatch(Carbon $staleCutoff, int $limit)
    {
        // Recover rows orphaned in PROCESSING by crashed/timed-out workers
        DB::table('wa_message_queue')
            ->where('status', 'PROCESSING')
            ->where('scheduled_at', '<=', $staleCutoff)
            ->where('retry_count', '<', 3)
            ->update([
                'status' => 'QUEUED',
                'retry_count' => DB::raw('retry_count + 1'),
                'failure_reason' => 'Recovered stale PROCESSING lock',
            ]);
        $staleFailedCampaigns = DB::table('wa_message_queue')
            ->where('status', 'PROCESSING')
            ->where('scheduled_at', '<=', $staleCutoff)
            ->where('retry_count', '>=', 3)
            ->whereNotNull('campaign_id')
            ->select('campaign_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('campaign_id')
            ->get();

        $failedMarked = DB::table('wa_message_queue')
            ->where('status', 'PROCESSING')
            ->where('scheduled_at', '<=', $staleCutoff)
            ->where('retry_count', '>=', 3)
            ->update([
                'status' => 'FAILED',
                'failure_reason' => 'Exceeded max retries after stale PROCESSING lock',
            ]);
        if ($failedMarked > 0) {
            foreach ($staleFailedCampaigns as $sfc) {
                DB::table('wa_blast_campaigns')
                    ->where('id', $sfc->campaign_id)
                    ->increment('failed_sends', (int) $sfc->cnt);
            }
        }

        return DB::table('wa_message_queue')
            ->where('status', 'QUEUED')
            ->where('scheduled_at', '<=', Carbon::now('Asia/Jakarta'))
            ->orderBy('created_at')
            ->limit($limit)
            ->get();
    }

    private function isTransientConnectionError(QueryException $e): bool
    {
        $msg = strtolower($e->getMessage());
        return str_contains($msg, 'getaddrinfo')
            || str_contains($msg, 'name or service not known')
            || str_contains($msg, '[2002]')
            || str_contains($msg, '[2006]')
            || str_contains($msg, 'gone away')
            || str_contains($msg, 'connection refused')
            || str_contains($msg, 'timed out');
    }
}
