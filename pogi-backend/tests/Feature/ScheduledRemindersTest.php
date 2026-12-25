<?php

namespace Tests\Feature;

use App\Mail\SkpFollowUpReminderMail;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScheduledRemindersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sip_expiry_milestones_h180_h90_h30_queue_wa_and_email_idempotently(): void
    {
        Mail::fake();

        $doctor = DB::table('doctors')
            ->whereNull('deleted_at')
            ->first();
        $this->assertNotNull($doctor, 'Test database must have at least one active doctor.');

        $today = Carbon::create(2027, 6, 15, 8, 0, 0, 'Asia/Jakarta');
        $expiryH90 = $today->copy()->addDays(90)->toDateString();

        DB::table('doctors')->where('id', $doctor->id)->update([
            'sip_expiry_date' => $expiryH90,
            'email' => 'dr.sip.reminder.test@pogi.or.id',
            'whatsapp_number' => '081234567890',
        ]);

        $beforeQueueCount = DB::table('wa_message_queue')->where('doctor_id', $doctor->id)->count();

        $exitCode = Artisan::call('pogi:scheduled-reminders', [
            '--type' => 'sip',
            '--milestones' => '180,90,30',
            '--date' => $today->toDateString(),
        ]);
        $this->assertSame(0, $exitCode);

        $summary = json_decode(trim(Artisan::output()), true);
        $this->assertIsArray($summary);
        $this->assertGreaterThanOrEqual(1, $summary['sip']['H-90']['matched']);
        $this->assertGreaterThanOrEqual(1, $summary['sip']['H-90']['wa_queued']);
        $this->assertGreaterThanOrEqual(1, $summary['sip']['H-90']['email_queued']);

        $afterFirstRun = DB::table('wa_message_queue')->where('doctor_id', $doctor->id)->count();
        $this->assertSame($beforeQueueCount + 1, $afterFirstRun);

        Mail::assertQueued(SkpFollowUpReminderMail::class, function (SkpFollowUpReminderMail $mail) {
            return str_contains($mail->targetLabel, 'H-90');
        });

        // Re-running on the exact same date must be 100% idempotent (no duplicate WA messages)
        $exitCode2 = Artisan::call('pogi:scheduled-reminders', [
            '--type' => 'sip',
            '--milestones' => '180,90,30',
            '--date' => $today->toDateString(),
        ]);
        $this->assertSame(0, $exitCode2);
        $summary2 = json_decode(trim(Artisan::output()), true);
        $this->assertTrue((bool) ($summary2['sip']['H-90']['skipped_duplicate'] ?? false));
        $this->assertSame($afterFirstRun, DB::table('wa_message_queue')->where('doctor_id', $doctor->id)->count());
    }

    public function test_annual_skp_lag_reminder_queues_wa_and_email_for_lagging_doctor(): void
    {
        Mail::fake();

        $doctor = DB::table('doctors as d')
            ->join('doctor_skp_periods as p', function ($j) {
                $j->on('d.id', '=', 'p.doctor_id')->where('p.is_active', true);
            })
            ->whereNull('d.deleted_at')
            ->select('d.id', 'p.id as period_id')
            ->first();
        $this->assertNotNull($doctor, 'Test database must have an active doctor with an active SKP period.');

        $today = Carbon::create(2027, 7, 1, 8, 30, 0, 'Asia/Jakarta');

        DB::table('doctors')->where('id', $doctor->id)->update([
            'status' => 'INCOMPLETE',
            'email' => 'dr.skp.lag.test@pogi.or.id',
            'whatsapp_number' => '081298765432',
        ]);
        DB::table('doctor_skp_periods')->where('id', $doctor->period_id)->update([
            'start_date' => $today->copy()->subYears(2)->toDateString(),
            'end_date' => $today->copy()->addYears(3)->toDateString(),
            'achieved_pelayanan_credits' => 5,
            'achieved_pembelajaran_credits' => 2,
            'achieved_pengabdian_credits' => 0,
            'achieved_total_credits' => 7,
        ]);

        $exitCode = Artisan::call('pogi:scheduled-reminders', [
            '--type' => 'skp',
            '--date' => $today->toDateString(),
        ]);
        $this->assertSame(0, $exitCode);

        $summary = json_decode(trim(Artisan::output()), true);
        $this->assertGreaterThanOrEqual(1, $summary['skp_annual_lag']['matched']);
        $this->assertGreaterThanOrEqual(1, $summary['skp_annual_lag']['wa_queued']);
        $this->assertGreaterThanOrEqual(1, $summary['skp_annual_lag']['email_queued']);

        Mail::assertQueued(SkpFollowUpReminderMail::class, function (SkpFollowUpReminderMail $mail) {
            return str_contains($mail->targetLabel, 'Capaian SKP Tahunan');
        });
    }

    public function test_cron_scheduled_reminders_endpoint_enforces_cron_secret(): void
    {
        config(['services.cron.secret' => 'test-cron-secret-pogi-2026']);

        $this->getJson('/api/cron/scheduled-reminders')
            ->assertStatus(401);

        $this->withHeaders(['X-Cron-Secret' => 'test-cron-secret-pogi-2026'])
            ->postJson('/api/cron/scheduled-reminders', [
                'type' => 'sip',
                'dry_run' => true,
                'date' => '2027-08-10',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('executed', true)
            ->assertJsonPath('type', 'sip');
    }
}
