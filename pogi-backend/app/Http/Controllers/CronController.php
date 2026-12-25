<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CronController extends Controller
{
    /**
     * Validasi header/token CRON_SECRET secara fail-closed (Vercel Cron & external scheduler).
     */
    private function authorizeCron(Request $request): ?JsonResponse
    {
        $expected = trim((string) config('services.cron.secret'));
        if ($expected === '') {
            return response()->json([
                'success' => false,
                'message' => 'CRON_SECRET belum dikonfigurasi pada environment server.',
            ], 401);
        }

        $provided = trim((string) ($request->bearerToken() ?: $request->header('X-Cron-Secret', '')));
        if ($provided === '' || !hash_equals($expected, $provided)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Token CRON_SECRET tidak valid atau tidak disertakan.',
            ], 401);
        }

        return null;
    }

    /**
     * Endpoint Vercel Cron / Scheduler untuk pengingat otomatis H-7 & H-2 sebelum cutoff bulanan.
     */
    public function waReminder(Request $request): JsonResponse
    {
        if ($authErr = $this->authorizeCron($request)) {
            return $authErr;
        }

        $now = Carbon::now('Asia/Jakarta');
        $requestedTrigger = strtoupper(trim((string) $request->input('trigger', '')));
        $force = $request->boolean('force');

        $triggerToRun = null;
        if (in_array($requestedTrigger, ['H-7', 'H-2'], true)) {
            $triggerToRun = $requestedTrigger;
        } elseif ($force) {
            $triggerToRun = 'H-7';
        } else {
            $h7Day = $now->copy()->endOfMonth()->subDays(7)->day;
            $h2Day = $now->copy()->endOfMonth()->subDays(2)->day;
            if ($now->day === $h7Day) {
                $triggerToRun = 'H-7';
            } elseif ($now->day === $h2Day) {
                $triggerToRun = 'H-2';
            }
        }

        if ($triggerToRun === null) {
            return response()->json([
                'success' => true,
                'executed' => false,
                'reason' => 'Hari ini bukan jadwal H-7 maupun H-2 akhir bulan (WIB).',
                'date_wib' => $now->toDateString(),
            ]);
        }

        $exitCode = Artisan::call('pogi:wa-reminder', ['--trigger' => $triggerToRun]);

        return response()->json([
            'success' => $exitCode === 0,
            'executed' => true,
            'trigger' => $triggerToRun,
            'output' => trim(Artisan::output()),
        ], $exitCode === 0 ? 200 : 500);
    }

    /**
     * Endpoint pemroses antrean WhatsApp (dibatasi aman untuk eksekusi HTTP serverless).
     */
    public function waProcessQueue(Request $request): JsonResponse
    {
        if ($authErr = $this->authorizeCron($request)) {
            return $authErr;
        }

        $limit = min(15, max(1, (int) $request->input('limit', 5)));
        $exitCode = Artisan::call('pogi:wa-process-queue', ['--limit' => $limit]);

        return response()->json([
            'success' => $exitCode === 0,
            'executed' => true,
            'limit' => $limit,
            'output' => trim(Artisan::output()),
        ], $exitCode === 0 ? 200 : 500);
    }

    /**
     * Endpoint Vercel Cron / Scheduler untuk eksekusi Monthly Cutoff Snapshot akhir bulan.
     */
    public function monthlyCutoff(Request $request): JsonResponse
    {
        if ($authErr = $this->authorizeCron($request)) {
            return $authErr;
        }

        $now = Carbon::now('Asia/Jakarta');
        $year = $request->input('year');
        $month = $request->input('month');
        $force = $request->boolean('force');

        $isDue = $force || ($year !== null && $month !== null) || $now->isLastOfMonth();
        if (!$isDue) {
            return response()->json([
                'success' => true,
                'executed' => false,
                'reason' => 'Hari ini bukan tanggal akhir bulan (WIB).',
                'date_wib' => $now->toDateString(),
            ]);
        }

        $params = [];
        if ($year !== null) {
            $params['--year'] = (int) $year;
        }
        if ($month !== null) {
            $params['--month'] = (int) $month;
        }

        $exitCode = Artisan::call('pogi:monthly-cutoff', $params);

        return response()->json([
            'success' => $exitCode === 0,
            'executed' => true,
            'output' => trim(Artisan::output()),
        ], $exitCode === 0 ? 200 : 500);
    }

    /**
     * Endpoint Vercel Cron / Scheduler untuk pengingat otomatis SIP H-180/H-90/H-30 & SKP tahunan tertinggal (WA + Email).
     */
    public function scheduledReminders(Request $request): JsonResponse
    {
        if ($authErr = $this->authorizeCron($request)) {
            return $authErr;
        }

        $type = strtolower(trim((string) $request->input('type', 'all')));
        if (!in_array($type, ['all', 'sip', 'skp'], true)) {
            $type = 'all';
        }

        $params = [
            '--type' => $type,
            '--milestones' => (string) $request->input('milestones', '180,90,30'),
        ];
        if ($request->boolean('dry_run')) {
            $params['--dry-run'] = true;
        }
        $date = trim((string) $request->input('date', ''));
        if ($date !== '') {
            $params['--date'] = $date;
        }

        $exitCode = Artisan::call('pogi:scheduled-reminders', $params);
        $rawOutput = trim(Artisan::output());
        $decoded = json_decode($rawOutput, true);

        return response()->json([
            'success' => $exitCode === 0,
            'executed' => true,
            'type' => $type,
            'summary' => is_array($decoded) ? $decoded : $rawOutput,
        ], $exitCode === 0 ? 200 : 500);
    }

    /**
     * Unified cron tick: jalankan reminder H-7/H-2, SIP H-180/H-90/H-30, SKP tahunan tertinggal, cutoff akhir bulan, & antrean WA/Email.
     */
    public function tick(Request $request): JsonResponse
    {
        if ($authErr = $this->authorizeCron($request)) {
            return $authErr;
        }

        $now = Carbon::now('Asia/Jakarta');
        $ran = [];

        // Pengingat harian SIP H-180, H-90, H-30 (idempoten per tanggal)
        Artisan::call('pogi:scheduled-reminders', ['--type' => 'sip', '--milestones' => '180,90,30']);
        $ran['sip_reminders'] = json_decode(trim(Artisan::output()), true) ?: trim(Artisan::output());

        // Pengingat bulanan SKP tahunan tertinggal pada tanggal 1 (idempoten per bulan)
        if ($now->day === 1) {
            Artisan::call('pogi:scheduled-reminders', ['--type' => 'skp']);
            $ran['skp_annual_lag'] = json_decode(trim(Artisan::output()), true) ?: trim(Artisan::output());
        }

        $h7Day = $now->copy()->endOfMonth()->subDays(7)->day;
        $h2Day = $now->copy()->endOfMonth()->subDays(2)->day;
        if ($now->day === $h7Day) {
            Artisan::call('pogi:wa-reminder', ['--trigger' => 'H-7']);
            $ran['wa_reminder'] = ['trigger' => 'H-7', 'output' => trim(Artisan::output())];
        } elseif ($now->day === $h2Day) {
            Artisan::call('pogi:wa-reminder', ['--trigger' => 'H-2']);
            $ran['wa_reminder'] = ['trigger' => 'H-2', 'output' => trim(Artisan::output())];
        }

        // Jalankan cutoff bulanan hanya menjelang tutup hari akhir bulan (23:55+ WIB) agar tick pagi tidak mengunci terlalu dini
        if ($now->isLastOfMonth() && $now->hour === 23 && $now->minute >= 55) {
            Artisan::call('pogi:monthly-cutoff');
            $ran['monthly_cutoff'] = ['output' => trim(Artisan::output())];
        }

        if (DB::table('wa_message_queue')->where('status', 'QUEUED')->exists()) {
            $limit = min(15, max(1, (int) $request->input('limit', 5)));
            Artisan::call('pogi:wa-process-queue', ['--limit' => $limit]);
            $ran['wa_process_queue'] = ['limit' => $limit, 'output' => trim(Artisan::output())];
        }

        if (Schema::hasTable('jobs') && DB::table('jobs')->exists()) {
            Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-time' => 15,
                '--tries' => 3,
            ]);
            $ran['mail_queue'] = trim(Artisan::output());
        }

        return response()->json([
            'success' => true,
            'date_wib' => $now->toIso8601String(),
            'tasks_executed' => $ran,
        ]);
    }
}
