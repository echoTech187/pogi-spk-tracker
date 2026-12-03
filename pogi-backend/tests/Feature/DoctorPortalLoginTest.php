<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DoctorPortalLoginTest extends TestCase
{
    public function test_doctor_login_page_renders_successfully(): void
    {
        $response = $this->get('/doctor/login');

        $response->assertStatus(200)
            ->assertSee('Masuk Portal Dokter Sp.OG')
            ->assertSee('No. HP / Nomor STR / Email / Username LMS')
            ->assertSee('Kata Sandi LMS Plataran Sehat');
    }

    public function test_doctor_can_login_with_phone_str_or_email_using_lms_password_and_auto_links_user(): void
    {
        $docId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();
        $provinceId = $branch?->province_id ?? '31';
        $plainLmsPass = 'PlataranSehat#2026';
        $uniqueEmail = 'b2c.dokter.' . substr($docId, 0, 8) . '@pogi.or.id';
        $uniqueStr = '32.73.999.2.26.' . rand(1000, 9999);
        $uniquePhoneIntl = '+628199' . rand(1000000, 9999999);
        $uniquePhoneLocal = '0' . substr($uniquePhoneIntl, 3);
        $uniqueUsername = 'lms_' . substr($docId, 0, 8);

        $createdUserId = null;

        Doctor::create([
            'id'                           => $docId,
            'full_name'                    => 'dr. B2C Portal Uji, Sp.OG',
            'specialization_title'         => 'Sp.OG',
            'npa_pogi'                     => 'POGI-UJI-' . rand(1000, 9999),
            'str_number'                   => $uniqueStr,
            'email'                        => $uniqueEmail,
            'whatsapp_number'              => $uniquePhoneIntl,
            'branch_id'                    => $branch?->id,
            'province_id'                  => $provinceId,
            'plataran_sehat_username'      => $uniqueUsername,
            'plataran_sehat_pass_encrypted' => $plainLmsPass,
            'status'                       => 'INCOMPLETE',
        ]);

        try {
            // 1. Login with wrong LMS password must fail
            $badRes = $this->post('/doctor/login', [
                'identifier' => $uniquePhoneLocal,
                'password'   => 'SalahPassword!',
            ]);
            $badRes->assertSessionHasErrors('password');
            $this->assertGuest();

            // 2. Login via local HP number (08...) + LMS password auto-creates DOKTER user and redirects to /portal/skp
            $phoneRes = $this->post('/doctor/login', [
                'identifier' => $uniquePhoneLocal,
                'password'   => $plainLmsPass,
            ]);
            $phoneRes->assertRedirect(route('doctor.portal.overview'));
            $this->assertAuthenticated();

            $createdUserId = Doctor::find($docId)?->user_id;
            $this->assertNotNull($createdUserId);
            $portalUser = User::find($createdUserId);
            $this->assertNotNull($portalUser);
            $this->assertTrue($portalUser->isDoctor());

            // 3 distinct standalone B2C pages render cleanly
            $this->get('/portal/skp')
                ->assertStatus(200)
                ->assertSee('Capaian Kredit SKP Periode Berjalan')
                ->assertSee('Ringkasan SKP Saya')
                ->assertDontSee('Cari nama dokter, cabang POGI');

            $this->get('/portal/documents')
                ->assertStatus(200)
                ->assertSee('Berkas &amp; Bukti SKP Saya', false)
                ->assertSee('Unggah Bukti SKP (Google Drive)');

            $this->get('/portal/deficits')
                ->assertStatus(200)
                ->assertSee('Detektor Kekurangan SKP (KMK 1111/2026)')
                ->assertSee('Rekomendasi Kegiatan Ilmiah Terakreditasi');

            $portalCat = DB::table('event_categories')->first();
            $sampleEventId = (string) Str::uuid();
            DB::table('skp_events')->insert([
                'id' => $sampleEventId,
                'category_id' => $portalCat?->id,
                'title' => 'Simposium Uji Portal Mandiri Dokter',
                'organizer' => 'PP POGI',
                'event_date' => Carbon::today()->addDays(15)->toDateString(),
                'event_time' => '09:00:00',
                'registration_start_date' => Carbon::today()->subDay()->toDateString(),
                'registration_end_date' => Carbon::today()->addDays(10)->toDateString(),
                'is_active' => true,
                'credit_value' => 2.0,
                'created_at' => Carbon::now(),
            ]);

            // Doctor sees Card Grid & Daftar Kegiatan CTA on /events and can self-register
            $eventsRes = $this->get('/events');
            $eventsRes->assertStatus(200)
                ->assertSee('eventsDoctorCardsGrid', false)
                ->assertSee('Daftar Kegiatan');

            $sampleEvent = DB::table('skp_events')->where('id', $sampleEventId)->first();
            if ($sampleEvent) {
                $regRes = $this->postJson('/events/' . $sampleEvent->id . '/register');
                $regRes->assertStatus(200)
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('already_registered', false)
                    ->assertJsonPath('status', 'NOT_SUBMITTED');

                $this->assertDatabaseHas('skp_entries', [
                    'doctor_id' => $docId,
                    'event_id'  => $sampleEvent->id,
                    'status'    => 'NOT_SUBMITTED',
                ]);

                // Idempotent second registration
                $repeatRes = $this->postJson('/events/' . $sampleEvent->id . '/register');
                $repeatRes->assertStatus(200)
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('already_registered', true);
            }

            $this->get('/dashboard')->assertStatus(403);

            $otherDoc = DB::table('doctors')->where('id', '!=', $docId)->whereNull('deleted_at')->first();
            if ($otherDoc) {
                $this->get('/doctor-detail?id=' . $otherDoc->id)->assertStatus(403);
            }

            // Logout redirects back to /doctor/login
            $logoutRes = $this->post('/logout');
            $logoutRes->assertRedirect(route('doctor.login'));
            $this->assertGuest();

            // Admin (B2B) viewing /events must see the registered doctor in participants
            if ($sampleEvent) {
                $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
                $adminEventsRes = $this->actingAs($superAdmin)->get('/events');
                $adminEventsRes->assertStatus(200)
                    ->assertSee('dr. B2C Portal Uji, Sp.OG');
                $this->post('/logout');
            }

            // 3. Login via Nomor STR + LMS password
            $strRes = $this->post('/doctor/login', [
                'identifier' => $uniqueStr,
                'password'   => $plainLmsPass,
            ]);
            $strRes->assertRedirect(route('doctor.portal.overview'));
            $this->assertAuthenticatedAs($portalUser);
            $this->post('/logout');

            // 4. Login via Email + LMS password
            $emailRes = $this->post('/doctor/login', [
                'identifier' => $uniqueEmail,
                'password'   => $plainLmsPass,
            ]);
            $emailRes->assertRedirect(route('doctor.portal.overview'));
            $this->assertAuthenticatedAs($portalUser);
        } finally {
            DB::table('skp_entries')->where('doctor_id', $docId)->delete();
            if (!empty($sampleEventId)) {
                DB::table('skp_events')->where('id', $sampleEventId)->delete();
            }
            DB::table('doctor_skp_periods')->where('doctor_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
            if ($createdUserId) {
                DB::table('users')->where('id', $createdUserId)->delete();
            }
        }
    }

    public function test_doctor_without_lms_password_cannot_login(): void
    {
        $docId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();
        $uniqueEmail = 'nolms.' . substr($docId, 0, 8) . '@pogi.or.id';

        Doctor::create([
            'id'                   => $docId,
            'full_name'            => 'dr. Belum Ada LMS, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi'             => 'POGI-NOLMS-' . rand(100, 999),
            'str_number'           => '32.73.999.2.26.' . rand(1000, 9999),
            'email'                => $uniqueEmail,
            'branch_id'            => $branch?->id,
            'province_id'          => $branch?->province_id ?? '31',
            'status'               => 'INCOMPLETE',
        ]);

        try {
            $res = $this->post('/doctor/login', [
                'identifier' => $uniqueEmail,
                'password'   => 'AnyPass123',
            ]);
            $res->assertSessionHasErrors('password');
            $this->assertGuest();
        } finally {
            DB::table('doctors')->where('id', $docId)->delete();
        }
    }

    public function test_doctor_portal_only_displays_and_allows_registration_for_active_events(): void
    {
        $category = DB::table('event_categories')->first();
        $this->assertNotNull($category);

        $docId = (string) Str::uuid();
        $createdDocUser = User::create([
            'id'           => (string) Str::uuid(),
            'full_name'    => 'dr. Active Event Test, Sp.OG',
            'email'         => 'active.event.' . substr($docId, 0, 8) . '@pogi.or.id',
            'password_hash' => bcrypt('TestPass123!'),
            'role'          => 'DOKTER',
            'is_active'    => true,
        ]);
        $branch = DB::table('pogi_branches')->first();
        Doctor::create([
            'id'                   => $docId,
            'user_id'              => $createdDocUser->id,
            'full_name'            => 'dr. Active Event Test, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi'             => 'POGI-AE-' . rand(100, 999),
            'str_number'           => '32.73.888.2.26.' . rand(1000, 9999),
            'email'                => $createdDocUser->email,
            'branch_id'            => $branch?->id,
            'province_id'          => $branch?->province_id ?? '31',
            'status'               => 'INCOMPLETE',
        ]);
        $doctorUser = $createdDocUser;

        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        $upcomingId = (string) Str::uuid();
        $ongoingId = (string) Str::uuid();
        $pastId = (string) Str::uuid();
        $deactivatedId = (string) Str::uuid();
        $managedEventId = null;

        $today = Carbon::today();
        $now = Carbon::now();

        $openRegId = $upcomingId;
        $futureRegId = $ongoingId;
        $closedRegId = $pastId;
        $sameDayOpenId = (string) Str::uuid();
        $sameDayPastId = (string) Str::uuid();
        $missingRegStartId = (string) Str::uuid();
        $missingRegEndId = (string) Str::uuid();

        $todayStr = $now->toDateString();
        $pastMinuteToday = $now->copy()->subMinutes(2);
        $pastTimeStr = $pastMinuteToday->toDateString() === $todayStr
            ? $pastMinuteToday->format('H:i:s')
            : '00:00:00';
        $futureSameDay = $now->copy()->addHours(2);

        DB::table('skp_events')->insert([
            [
                'id' => $openRegId,
                'category_id' => $category->id,
                'title' => 'Event Masa Pendaftaran Sedang Dibuka Test',
                'organizer' => 'PP POGI',
                'event_date' => $today->copy()->addDays(15)->toDateString(),
                'event_time' => '09:00:00',
                'registration_start_date' => $today->copy()->subDays(2)->toDateString(),
                'registration_end_date' => $today->copy()->addDays(5)->toDateString(),
                'is_active' => true,
                'credit_value' => 2.0,
                'created_at' => $now,
            ],
            [
                'id' => $sameDayOpenId,
                'category_id' => $category->id,
                'title' => 'Event Batas Hari Ini Jam Belum Lewat Test',
                'organizer' => 'PP POGI',
                'event_date' => $futureSameDay->toDateString(),
                'event_time' => $futureSameDay->format('H:i:s'),
                'registration_start_date' => $today->copy()->subDays(2)->toDateString(),
                'registration_end_date' => $futureSameDay->toDateString(),
                'is_active' => true,
                'credit_value' => 2.0,
                'created_at' => $now,
            ],
            [
                'id' => $sameDayPastId,
                'category_id' => $category->id,
                'title' => 'Event Batas Hari Ini Jam Sudah Lewat Test',
                'organizer' => 'PP POGI',
                'event_date' => $todayStr,
                'event_time' => $pastTimeStr,
                'registration_start_date' => $today->copy()->subDays(2)->toDateString(),
                'registration_end_date' => $todayStr,
                'is_active' => true,
                'credit_value' => 2.0,
                'created_at' => $now,
            ],
            [
                'id' => $futureRegId,
                'category_id' => $category->id,
                'title' => 'Event Pendaftaran Belum Dibuka Test',
                'organizer' => 'PP POGI',
                'event_date' => $today->copy()->addDays(20)->toDateString(),
                'event_time' => '08:00:00',
                'registration_start_date' => $today->copy()->addDays(5)->toDateString(),
                'registration_end_date' => $today->copy()->addDays(15)->toDateString(),
                'is_active' => true,
                'credit_value' => 3.0,
                'created_at' => $now,
            ],
            [
                'id' => $closedRegId,
                'category_id' => $category->id,
                'title' => 'Event Pendaftaran Sudah Ditutup Meski Pelaksanaan Mendatang Test',
                'organizer' => 'PP POGI',
                'event_date' => $today->copy()->addDays(15)->toDateString(),
                'event_time' => '08:00:00',
                'registration_start_date' => $today->copy()->subDays(10)->toDateString(),
                'registration_end_date' => $today->copy()->subDay()->toDateString(),
                'is_active' => true,
                'credit_value' => 1.5,
                'created_at' => $now,
            ],
            [
                'id' => $deactivatedId,
                'category_id' => $category->id,
                'title' => 'Event Nonaktif Test',
                'organizer' => 'PP POGI',
                'event_date' => $today->copy()->addDays(15)->toDateString(),
                'event_time' => '08:00:00',
                'registration_start_date' => $today->copy()->subDays(2)->toDateString(),
                'registration_end_date' => $today->copy()->addDays(5)->toDateString(),
                'is_active' => false,
                'credit_value' => 1.5,
                'created_at' => $now,
            ],
            [
                'id' => $missingRegStartId,
                'category_id' => $category->id,
                'title' => 'Event Tanpa Tanggal Mulai Pendaftaran Test',
                'organizer' => 'PP POGI',
                'event_date' => $today->copy()->addDays(15)->toDateString(),
                'event_time' => '08:00:00',
                'registration_start_date' => null,
                'registration_end_date' => $today->copy()->addDays(5)->toDateString(),
                'is_active' => true,
                'credit_value' => 1.5,
                'created_at' => $now,
            ],
            [
                'id' => $missingRegEndId,
                'category_id' => $category->id,
                'title' => 'Event Tanpa Tanggal Berakhir Pendaftaran Test',
                'organizer' => 'PP POGI',
                'event_date' => $today->copy()->addDays(15)->toDateString(),
                'event_time' => '08:00:00',
                'registration_start_date' => $today->copy()->subDays(2)->toDateString(),
                'registration_end_date' => null,
                'is_active' => true,
                'credit_value' => 1.5,
                'created_at' => $now,
            ],
        ]);

        try {
            // 1. Doctor sees only events whose registration window and execution cutoff time are still open
            $docEventsRes = $this->actingAs($doctorUser)->get('/events');
            $docEventsRes->assertStatus(200);
            $docEventIds = collect($docEventsRes->viewData('events'))->pluck('id')->all();

            $this->assertContains($openRegId, $docEventIds);
            $this->assertContains($sameDayOpenId, $docEventIds);
            $this->assertNotContains($sameDayPastId, $docEventIds);
            $this->assertNotContains($futureRegId, $docEventIds);
            $this->assertNotContains($closedRegId, $docEventIds);
            $this->assertNotContains($deactivatedId, $docEventIds);
            $this->assertNotContains($missingRegStartId, $docEventIds);
            $this->assertNotContains($missingRegEndId, $docEventIds);

            // 2. Doctor deficit recommendations exclude closed/past-time/future/deactivated/incomplete-schedule events
            $deficitsRes = $this->actingAs($doctorUser)->get('/portal/deficits');
            $deficitsRes->assertStatus(200);
            $recIds = collect($deficitsRes->viewData('recommendedEvents'))->pluck('id')->all();
            $this->assertNotContains($sameDayPastId, $recIds);
            $this->assertNotContains($futureRegId, $recIds);
            $this->assertNotContains($closedRegId, $recIds);
            $this->assertNotContains($deactivatedId, $recIds);
            $this->assertNotContains($missingRegStartId, $recIds);
            $this->assertNotContains($missingRegEndId, $recIds);

            // 3. Doctor registration blocked (422) for missing dates, passed time today, not-yet-open, closed, or deactivated events
            $this->actingAs($doctorUser)->postJson("/events/{$missingRegStartId}/register")->assertStatus(422);
            $this->actingAs($doctorUser)->postJson("/events/{$missingRegEndId}/register")->assertStatus(422);
            $this->actingAs($doctorUser)->postJson("/events/{$sameDayPastId}/register")->assertStatus(422);
            $this->actingAs($doctorUser)->postJson("/events/{$futureRegId}/register")->assertStatus(422);
            $this->actingAs($doctorUser)->postJson("/events/{$closedRegId}/register")->assertStatus(422);
            $this->actingAs($doctorUser)->postJson("/events/{$deactivatedId}/register")->assertStatus(422);

            // 4. Super Admin still sees all events in B2B view
            $adminEventsRes = $this->actingAs($superAdmin)->get('/events');
            $adminEventsRes->assertStatus(200);
            $adminEventIds = collect($adminEventsRes->viewData('events'))->pluck('id')->all();
            $this->assertContains($openRegId, $adminEventIds);
            $this->assertContains($sameDayOpenId, $adminEventIds);
            $this->assertContains($sameDayPastId, $adminEventIds);
            $this->assertContains($futureRegId, $adminEventIds);
            $this->assertContains($closedRegId, $adminEventIds);
            $this->assertContains($deactivatedId, $adminEventIds);
            $this->assertContains($missingRegStartId, $adminEventIds);
            $this->assertContains($missingRegEndId, $adminEventIds);

            // 5. Manage Store rejects event_date < registration_end_date (422)
            $this->actingAs($superAdmin)->postJson('/manage/store', [
                'entity_type' => 'event',
                'name' => 'Simposium Invalid Tanggal Test',
                'category_id' => $category->id,
                'type' => $category->domain ?? 'PEMBELAJARAN',
                'credits' => 2.0,
                'organizer' => 'PP POGI',
                'date' => $today->copy()->addDays(5)->toDateString(),
                'event_time' => '09:00',
                'registration_start_date' => $today->copy()->addDays(1)->toDateString(),
                'registration_end_date' => $today->copy()->addDays(8)->toDateString(),
            ])->assertStatus(422);

            // 6. Manage Store & Update persist event_date, event_time, registration_start_date, and registration_end_date
            $execDateA = $today->copy()->addDays(20)->toDateString();
            $regStartA = $today->copy()->addDays(5)->toDateString();
            $regEndA = $today->copy()->addDays(15)->toDateString();
            $storeRes = $this->actingAs($superAdmin)->postJson('/manage/store', [
                'entity_type' => 'event',
                'name' => 'Simposium Masa Pendaftaran Test',
                'category_id' => $category->id,
                'type' => $category->domain ?? 'PEMBELAJARAN',
                'credits' => 2.5,
                'organizer' => 'PP POGI',
                'date' => $execDateA,
                'event_time' => '09:30',
                'registration_start_date' => $regStartA,
                'registration_end_date' => $regEndA,
            ]);
            $storeRes->assertStatus(200)->assertJsonPath('success', true);
            $managedEventId = $storeRes->json('item.id');
            $this->assertNotNull($managedEventId);

            $storedEvent = DB::table('skp_events')->where('id', $managedEventId)->first();
            $this->assertEquals($execDateA, $storedEvent->event_date);
            $this->assertEquals('09:30:00', $storedEvent->event_time);
            $this->assertEquals($regStartA, $storedEvent->registration_start_date);
            $this->assertEquals($regEndA, $storedEvent->registration_end_date);

            $execDateB = $today->copy()->addDays(30)->toDateString();
            $regStartB = $today->copy()->addDays(10)->toDateString();
            $regEndB = $today->copy()->addDays(25)->toDateString();
            $updateRes = $this->actingAs($superAdmin)->postJson("/manage/event/{$managedEventId}/update", [
                'name' => 'Simposium Masa Pendaftaran Updated',
                'category_id' => $category->id,
                'type' => $category->domain ?? 'PEMBELAJARAN',
                'credits' => 3.0,
                'organizer' => 'PP POGI',
                'date' => $execDateB,
                'event_time' => '13:15',
                'registration_start_date' => $regStartB,
                'registration_end_date' => $regEndB,
            ]);
            $updateRes->assertStatus(200)->assertJsonPath('success', true);

            $updatedEvent = DB::table('skp_events')->where('id', $managedEventId)->first();
            $this->assertEquals($execDateB, $updatedEvent->event_date);
            $this->assertEquals('13:15:00', $updatedEvent->event_time);
            $this->assertEquals($regStartB, $updatedEvent->registration_start_date);
            $this->assertEquals($regEndB, $updatedEvent->registration_end_date);
        } finally {
            DB::table('skp_events')->whereIn('id', array_filter([
                $upcomingId,
                $ongoingId,
                $pastId,
                $sameDayOpenId,
                $sameDayPastId,
                $missingRegStartId,
                $missingRegEndId,
                $deactivatedId,
                $managedEventId,
            ]))->delete();
            if ($docId) {
                DB::table('doctor_skp_periods')->where('doctor_id', $docId)->delete();
                DB::table('doctors')->where('id', $docId)->delete();
            }
            if ($createdDocUser) {
                DB::table('users')->where('id', $createdDocUser->id)->delete();
            }
        }
    }

    public function test_portal_documents_does_not_mark_unverified_sibling_document_as_verified(): void
    {
        $docId = (string) Str::uuid();
        $periodId = (string) Str::uuid();
        $entryId = (string) Str::uuid();
        $oldDocId = (string) Str::uuid();
        $verifiedDocId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();

        $doctorUser = User::create([
            'id' => (string) Str::uuid(),
            'full_name' => 'dr. Portal Sibling Status Test, Sp.OG',
            'email' => 'portal.sibling.' . substr($docId, 0, 8) . '@pogi.or.id',
            'password_hash' => bcrypt('TestPass123!'),
            'role' => 'DOKTER',
            'is_active' => true,
        ]);

        Doctor::create([
            'id' => $docId,
            'user_id' => $doctorUser->id,
            'full_name' => 'dr. Portal Sibling Status Test, Sp.OG',
            'specialization_title' => 'Sp.OG',
            'npa_pogi' => 'POGI-SIB-' . rand(100, 999),
            'str_number' => '32.73.777.2.26.' . rand(1000, 9999),
            'email' => $doctorUser->email,
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'status' => 'INCOMPLETE',
        ]);

        DB::table('doctor_skp_periods')->insert([
            'id' => $periodId,
            'doctor_id' => $docId,
            'cycle_number' => 1,
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->addYears(4)->toDateString(),
            'target_total_credits' => 160.0,
            'target_pembelajaran_credits' => 32.0,
            'target_pelayanan_credits' => 96.0,
            'target_pengabdian_credits' => 3.2,
            'target_flexibility_credits' => 0.0,
            'achieved_pembelajaran_credits' => 1.5,
            'achieved_pelayanan_credits' => 0.0,
            'achieved_pengabdian_credits' => 0.0,
            'achieved_total_credits' => 1.5,
            'is_active' => true,
            'is_completed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $categoryId = DB::table('event_categories')->value('id');

        DB::table('skp_entries')->insert([
            'id' => $entryId,
            'doctor_id' => $docId,
            'period_id' => $periodId,
            'category_id' => $categoryId,
            'domain' => 'PEMBELAJARAN',
            'title' => 'Simposium Sibling Status Test',
            'activity_date' => now()->toDateString(),
            'credit_amount' => 1.5,
            'status' => 'DONE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('doctor_documents')->insert([
            [
                'id' => $oldDocId,
                'doctor_id' => $docId,
                'skp_entry_id' => $entryId,
                'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
                'file_name' => 'Berkas_Lama_Tidak_Disahkan.pdf',
                'google_drive_url' => 'https://drive.google.com/file/d/old/view',
                'storage_bucket' => 'google-drive',
                'is_verified' => false,
                'verified_by_user_id' => null,
                'verified_at' => null,
                'uploaded_by_user_id' => $doctorUser->id,
                'created_at' => now()->subHour(),
            ],
            [
                'id' => $verifiedDocId,
                'doctor_id' => $docId,
                'skp_entry_id' => $entryId,
                'document_type' => 'SERTIFIKAT_PEMBELAJARAN',
                'file_name' => 'Berkas_Baru_Disahkan.pdf',
                'google_drive_url' => 'https://drive.google.com/file/d/new/view',
                'storage_bucket' => 'google-drive',
                'is_verified' => true,
                'verified_by_user_id' => User::where('role', 'SUPER_ADMIN')->value('id'),
                'verified_at' => now(),
                'uploaded_by_user_id' => $doctorUser->id,
                'created_at' => now(),
            ],
        ]);

        try {
            $res = $this->actingAs($doctorUser)->get('/portal/documents');
            $res->assertStatus(200)
                ->assertViewHas('metrics', fn($m) => $m['total_docs'] === 2 && $m['verified_docs'] === 1)
                ->assertSee('Tidak Disahkan (Diganti)')
                ->assertSee('Berkas_Baru_Disahkan.pdf')
                ->assertSee('Berkas_Lama_Tidak_Disahkan.pdf');

            $docs = $res->viewData('documents');
            $oldRow = $docs->firstWhere('id', $oldDocId);
            $newRow = $docs->firstWhere('id', $verifiedDocId);
            $this->assertEquals('NOT_SUBMITTED', $oldRow->computed_status);
            $this->assertTrue($oldRow->is_superseded_unverified);
            $this->assertEquals('DONE', $newRow->computed_status);
            $this->assertFalse($newRow->is_superseded_unverified);
        } finally {
            DB::table('doctor_documents')->where('doctor_id', $docId)->delete();
            DB::table('skp_entries')->where('doctor_id', $docId)->delete();
            DB::table('doctor_skp_periods')->where('doctor_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
            DB::table('users')->where('id', $doctorUser->id)->delete();
        }
    }

    public function test_doctor_portal_kemenkes_consent_two_step_sign_credentials_and_admin_view(): void
    {
        $docId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();
        $picAdmin = User::where('role', 'ADMIN_POGI')->first();
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();

        $doctorUser = User::create([
            'id' => (string) Str::uuid(),
            'full_name' => 'dr. Uji Consent Kemenkes, Sp.OG',
            'email' => 'consent.test.' . substr($docId, 0, 8) . '@pogi.or.id',
            'password_hash' => bcrypt('InitialPass123!'),
            'role' => 'DOKTER',
            'is_active' => true,
        ]);

        Doctor::create([
            'id' => $docId,
            'user_id' => $doctorUser->id,
            'full_name' => 'dr. Uji Consent Kemenkes, Sp.OG',
            'specialization_title' => 'Spesialis Obstetri dan Ginekologi (Sp.OG)',
            'npa_pogi' => 'POGI-CON-' . rand(100, 999),
            'str_number' => '32.73.444.2.26.' . rand(1000, 9999),
            'email' => $doctorUser->email,
            'whatsapp_number' => '081234567890',
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'assigned_pic_id' => $picAdmin?->id,
            'status' => 'INCOMPLETE',
        ]);

        // Valid minimal 1x1 PNG (padded slightly > 100 bytes for signature validator)
        $img = imagecreatetruecolor(120, 40);
        $bg = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 15, 23, 42);
        imagefill($img, 0, 0, $bg);
        imageline($img, 10, 20, 100, 25, $ink);
        ob_start();
        imagepng($img);
        $pngBytes = ob_get_clean();
        imagedestroy($img);
        $sigDataUrl = 'data:image/png;base64,' . base64_encode($pngBytes);

        try {
            // 1. Halaman /portal/consent tampil untuk dokter
            $this->actingAs($doctorUser)->get('/portal/consent')
                ->assertStatus(200)
                ->assertSee('Surat Pernyataan &amp; Pemberian Akses Kemenkes', false)
                ->assertSee('consentSignatureCanvas', false);

            // 2. Step 2 tidak boleh disimpan sebelum Step 1 ditandatangani
            $this->actingAs($doctorUser)->postJson('/portal/consent/credentials', [
                'plataran_sehat_username' => 'kemenkes.uji@pogi.or.id',
                'plataran_sehat_password' => 'RahasiaKemenkes99!',
            ])->assertStatus(422);

            // 3. Step 1: Tandatangani formulir & simpan biodata TTL + alamat
            $validUntil = Carbon::today()->addMonths(6)->toDateString();
            $signRes = $this->actingAs($doctorUser)->postJson('/portal/consent/sign', [
                'kemenkes_membership_id' => 'KEMENKES-ID-' . substr($docId, 0, 6),
                'birth_place' => 'Surabaya',
                'birth_date' => '1988-05-14',
                'address' => 'Jl. Dharmahusada No. 10, Surabaya',
                'purpose' => 'Verifikasi SKP POGI dan pemantauan Kemenkes',
                'valid_until' => $validUntil,
                'signed_location' => 'Surabaya',
                'signature_data_url' => $sigDataUrl,
            ]);

            $signRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('next_step', 2);

            $consentId = $signRes->json('consent.id');
            $this->assertNotNull($consentId);

            $updatedDoc = DB::table('doctors')->where('id', $docId)->first();
            $this->assertEquals('Surabaya', $updatedDoc->birth_place);
            $this->assertEquals('1988-05-14', $updatedDoc->birth_date);
            $this->assertEquals('Jl. Dharmahusada No. 10, Surabaya', $updatedDoc->address);
            $this->assertEquals('KEMENKES-ID-' . substr($docId, 0, 6), $updatedDoc->plataran_sehat_username);

            // 4. Step 2: Setelah klik selanjutnya, dokter mengisi password Kemenkes (disimpan terenkripsi)
            $credRes = $this->actingAs($doctorUser)->postJson('/portal/consent/credentials', [
                'plataran_sehat_username' => 'KEMENKES-ID-' . substr($docId, 0, 6),
                'plataran_sehat_password' => 'RahasiaKemenkes99!',
            ]);
            $credRes->assertStatus(200)->assertJsonPath('success', true);

            $rawEncrypted = DB::table('doctors')->where('id', $docId)->value('plataran_sehat_pass_encrypted');
            $this->assertNotEquals('RahasiaKemenkes99!', $rawEncrypted);
            $this->assertStringStartsWith('eyJ', (string) $rawEncrypted);
            $this->assertEquals('RahasiaKemenkes99!', Doctor::find($docId)->plataran_sehat_pass_encrypted);

            // 5. Admin PIC / Super Admin dapat melihat status persetujuan aktif & tombol pratinjau PDF di /doctor-detail
            if ($superAdmin) {
                $detailRes = $this->actingAs($superAdmin)->get('/doctor-detail?id=' . $docId);
                $detailRes->assertStatus(200)
                    ->assertViewHas('hasActiveConsent', true)
                    ->assertViewHas('decryptedLmsPass', 'RahasiaKemenkes99!')
                    ->assertSee('Pratinjau & Verifikasi PDF')
                    ->assertSee('openDoctorConsentPreviewModal()', false);
            }

            // 6. Dokter mencabut persetujuan -> status REVOKED & password terhapus
            $revokeRes = $this->actingAs($doctorUser)->postJson('/portal/consent/revoke');
            $revokeRes->assertStatus(200)->assertJsonPath('success', true);
            $this->assertEquals('REVOKED', DB::table('doctor_kemenkes_consents')->where('id', $consentId)->value('status'));
            $this->assertNull(DB::table('doctors')->where('id', $docId)->value('plataran_sehat_pass_encrypted'));
        } finally {
            DB::table('doctor_kemenkes_consents')->where('doctor_id', $docId)->delete();
            DB::table('audit_logs')->where('entity_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
            DB::table('users')->where('id', $doctorUser->id)->delete();
        }
    }

    public function test_tokenized_consent_invite_solves_pre_login_onboarding_and_auto_activates_portal(): void
    {
        $docId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $cabangUser = User::where('role', 'ADMIN_CABANG')->first();
        $picAdmin = User::where('role', 'ADMIN_POGI')->first();
        $this->assertNotNull($superAdmin);

        $strNo = '32.73.555.2.26.' . rand(1000, 9999);
        $email = 'invite.doc.' . substr($docId, 0, 8) . '@pogi.or.id';
        Doctor::create([
            'id' => $docId,
            'user_id' => null,
            'full_name' => 'dr. Undangan WA PreLogin, Sp.OG',
            'specialization_title' => 'Spesialis Obstetri dan Ginekologi (Sp.OG)',
            'npa_pogi' => 'POGI-INV-' . rand(100, 999),
            'str_number' => $strNo,
            'email' => $email,
            'whatsapp_number' => '+6281377778888',
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'assigned_pic_id' => $picAdmin?->id,
            'plataran_sehat_username' => null,
            'plataran_sehat_pass_encrypted' => null,
            'status' => 'INCOMPLETE',
        ]);

        // Valid PNG signature
        $img = imagecreatetruecolor(120, 40);
        $bg = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 15, 23, 42);
        imagefill($img, 0, 0, $bg);
        imageline($img, 12, 18, 98, 26, $ink);
        ob_start();
        imagepng($img);
        $pngBytes = ob_get_clean();
        imagedestroy($img);
        $sigDataUrl = 'data:image/png;base64,' . base64_encode($pngBytes);

        $createdPortalUserId = null;

        try {
            // 1. Admin Cabang tidak berwenang membuat tautan undangan
            if ($cabangUser) {
                $this->actingAs($cabangUser)->postJson("/doctors/{$docId}/consent-invite")->assertStatus(403);
            }

            // 2. Super Admin membuat tautan undangan WA untuk dokter yang belum punya password (tautan + OTP 6 digit acak)
            $invRes = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/consent-invite");
            $invRes->assertStatus(200)
                ->assertJsonPath('success', true);
            $inviteUrl = $invRes->json('invite_url');
            $otpCode = (string) $invRes->json('otp_code');
            $waMessage = (string) $invRes->json('wa_message');
            $this->assertNotEmpty($inviteUrl);
            $this->assertMatchesRegularExpression('/^\d{6}$/', $otpCode);
            $this->assertStringContainsString('/consent-akses/', $inviteUrl);
            $this->assertStringContainsString($inviteUrl, $waMessage);
            $this->assertStringContainsString($otpCode, $waMessage);
            $this->assertStringContainsString('https://wa.me/6281377778888', (string) $invRes->json('wa_url'));
            $this->assertStringContainsString(rawurlencode($otpCode), (string) $invRes->json('wa_url'));

            $token = basename(parse_url($inviteUrl, PHP_URL_PATH));
            $this->post('/logout');
            $this->assertGuest();

            // 3. Guest membuka tautan -> melihat gerbang verifikasi OTP (bukan form langsung)
            $this->get("/consent-akses/{$token}")
                ->assertStatus(200)
                ->assertSee('Verifikasi Kode OTP')
                ->assertSee('inviteOtpInput', false)
                ->assertDontSee('invSignatureCanvas');

            // 4. Submit Step 1 sebelum verifikasi OTP ditolak (403)
            $this->postJson("/consent-akses/{$token}/sign", [])->assertStatus(403);

            // 5a. Format OTP bukan 6 digit angka ditolak (422)
            $this->postJson("/consent-akses/{$token}/verify", [
                'otp_code' => '12AB',
            ])->assertStatus(422);

            // 5b. Verifikasi Kode OTP salah ditolak (422) & mengurangi sisa percobaan
            $wrongOtp = $otpCode === '847291' ? '395174' : '847291';
            $this->postJson("/consent-akses/{$token}/verify", [
                'otp_code' => $wrongOtp,
            ])->assertStatus(422)->assertJsonPath('remaining_attempts', 4);

            // 6. Verifikasi menggunakan Kode OTP 6 digit dari WhatsApp berhasil & langsung menghanguskan OTP
            $this->postJson("/consent-akses/{$token}/verify", [
                'otp_code' => $otpCode,
            ])->assertStatus(200)->assertJsonPath('success', true);

            $verifiedRow = DB::table('doctor_kemenkes_consent_invites')
                ->where('token_hash', hash('sha256', $token))
                ->first();
            $this->assertNull($verifiedRow->otp_hash);
            $this->assertNotNull($verifiedRow->otp_consumed_at);
            $this->assertNotNull($verifiedRow->verified_session_hash);

            // 6b. Perangkat/User-Agent lain yang mencoba replay OTP atau sign langsung diblokir (403)
            $this->withHeaders(['User-Agent' => 'AttackerBrowser/1.0'])
                ->postJson("/consent-akses/{$token}/verify", ['otp_code' => $otpCode])
                ->assertStatus(403)
                ->assertJsonPath('reason', 'session_mismatch');
            $this->withHeaders(['User-Agent' => 'AttackerBrowser/1.0'])
                ->postJson("/consent-akses/{$token}/sign", [])
                ->assertStatus(403);

            // Setelah verifikasi di sesi/perangkat asli, form 2 langkah tampil
            $this->withHeaders(['User-Agent' => 'Symfony'])
                ->get("/consent-akses/{$token}")
                ->assertStatus(200)
                ->assertSee('invSignatureCanvas', false)
                ->assertSee('Sesi OTP Terikat Perangkat Ini');

            // 7. Dokter isi Langkah 1 (TTD Signature Pad) -> sukses lanjut Langkah 2
            $signRes = $this->postJson("/consent-akses/{$token}/sign", [
                'kemenkes_membership_id' => 'KEMENKES-WA-' . substr($docId, 0, 6),
                'birth_place' => 'Yogyakarta',
                'birth_date' => '1989-11-12',
                'address' => 'Jl. Kesehatan No. 9, Sleman',
                'purpose' => 'Pemberian akses verifikasi SKP POGI',
                'valid_until' => Carbon::today()->addYear()->toDateString(),
                'signed_location' => 'Yogyakarta',
                'signature_data_url' => $sigDataUrl,
            ]);
            $signRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('next_step', 2);

            // 8. Dokter isi Langkah 2 (Password Kemenkes) -> Portal otomatis aktif & auto-login
            $newLmsPass = 'AktivasiMandiri2026!';
            $credRes = $this->postJson("/consent-akses/{$token}/credentials", [
                'plataran_sehat_username' => 'KEMENKES-WA-' . substr($docId, 0, 6),
                'plataran_sehat_password' => $newLmsPass,
            ]);
            $credRes->assertStatus(200)
                ->assertJsonPath('success', true);

            $this->assertAuthenticated();
            $freshDoc = Doctor::find($docId);
            $this->assertNotNull($freshDoc->user_id);
            $createdPortalUserId = $freshDoc->user_id;
            $this->assertEquals($newLmsPass, $freshDoc->plataran_sehat_pass_encrypted);

            // 9. Tautan bersifat sekali pakai: dibuka ulang menampilkan status tidak valid/berakhir
            $this->get("/consent-akses/{$token}")
                ->assertStatus(200)
                ->assertSee('Tautan Tidak Valid atau Sudah Berakhir');

            // 10. Logout lalu login rutin lewat /doctor/login menggunakan STR + password yang baru dibuat berhasil
            $this->post('/logout');
            $this->post('/doctor/login', [
                'identifier' => $strNo,
                'password' => $newLmsPass,
            ])->assertRedirect(route('doctor.portal.overview'));
            $this->assertAuthenticated();
        } finally {
            DB::table('doctor_kemenkes_consent_invites')->where('doctor_id', $docId)->delete();
            DB::table('doctor_kemenkes_consents')->where('doctor_id', $docId)->delete();
            DB::table('audit_logs')->where('entity_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
            if ($createdPortalUserId) {
                DB::table('users')->where('id', $createdPortalUserId)->delete();
            }
        }
    }

    public function test_admin_pogi_and_super_admin_can_verify_and_confirm_kemenkes_consent_document(): void
    {
        $docId = (string) Str::uuid();
        $consentId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();
        $cabangUser = User::where('role', 'ADMIN_CABANG')->first();
        $picAdmins = User::where('role', 'ADMIN_POGI')->orderBy('id')->get();
        $assignedPic = $picAdmins->first();
        $otherPic = $picAdmins->count() > 1 ? $picAdmins->last() : null;

        $this->assertNotNull($assignedPic, 'ADMIN_POGI seed user must exist');

        $doctorUser = User::create([
            'id' => (string) Str::uuid(),
            'full_name' => 'dr. Verifikasi Consent, Sp.OG',
            'email' => 'verify.consent.' . substr($docId, 0, 8) . '@pogi.or.id',
            'password_hash' => bcrypt('Secret123!'),
            'role' => 'DOKTER',
            'is_active' => true,
        ]);

        Doctor::create([
            'id' => $docId,
            'user_id' => $doctorUser->id,
            'assigned_pic_id' => $assignedPic->id,
            'full_name' => 'dr. Verifikasi Consent, Sp.OG',
            'specialization_title' => 'Spesialis Obstetri dan Ginekologi (Sp.OG)',
            'npa_pogi' => 'POGI-VER-' . rand(100, 999),
            'str_number' => '32.73.888.2.26.' . rand(1000, 9999),
            'email' => $doctorUser->email,
            'whatsapp_number' => '081234567891',
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'status' => 'INCOMPLETE',
            'plataran_sehat_username' => 'ID-VER-' . substr($docId, 0, 6),
        ]);

        try {
            $img = imagecreatetruecolor(120, 40);
            $bg = imagecolorallocate($img, 255, 255, 255);
            $ink = imagecolorallocate($img, 15, 23, 42);
            imagefill($img, 0, 0, $bg);
            imageline($img, 10, 20, 100, 25, $ink);
            ob_start();
            imagepng($img);
            $pngBytes = ob_get_clean();
            imagedestroy($img);
            $sigDataUrl = 'data:image/png;base64,' . base64_encode($pngBytes);
            $signRes = $this->actingAs($doctorUser)->postJson('/portal/consent/sign', [
                'kemenkes_membership_id' => 'ID-VER-' . substr($docId, 0, 6),
                'birth_place' => 'Bandung',
                'birth_date' => '1986-04-12',
                'address' => 'Jl. Pasteur No. 38, Bandung',
                'purpose' => 'Verifikasi kecukupan SKP Dokter POGI',
                'valid_until' => now()->addYears(4)->toDateString(),
                'signed_location' => 'Bandung',
                'signature_data_url' => $sigDataUrl,
            ]);
            $signRes->assertStatus(200)->assertJsonPath('success', true);
            $signedConsentId = $signRes->json('consent.id');
            $this->assertNotNull($signedConsentId);

            // Default verification status is PENDING_REVIEW
            $this->assertEquals(
                'PENDING_REVIEW',
                DB::table('doctor_kemenkes_consents')->where('id', $signedConsentId)->value('admin_verification_status')
            );

            // ADMIN_CABANG is forbidden from verifying consent documents
            if ($cabangUser) {
                $this->actingAs($cabangUser)
                    ->postJson("/doctors/{$docId}/consents/{$signedConsentId}/verify", ['status' => 'VERIFIED'])
                    ->assertStatus(403);
            }

            // Unassigned ADMIN_POGI is forbidden from verifying another PIC doctor's consent
            if ($otherPic && $otherPic->id !== $assignedPic->id) {
                $this->actingAs($otherPic)
                    ->postJson("/doctors/{$docId}/consents/{$signedConsentId}/verify", ['status' => 'VERIFIED'])
                    ->assertStatus(403);
            }

            // /doctor-detail shows pending review badge and preview/verify button
            $this->actingAs($assignedPic)
                ->get('/doctor-detail?id=' . $docId)
                ->assertStatus(200)
                ->assertSee('Menunggu Verifikasi Admin')
                ->assertSee('Pratinjau &amp; Verifikasi PDF', false)
                ->assertSee('Konfirmasi &amp; Verifikasi Benar', false);

            // Assigned ADMIN_POGI requests revision with note
            $revRes = $this->actingAs($assignedPic)
                ->postJson("/doctors/{$docId}/consents/{$signedConsentId}/verify", [
                    'status' => 'REVISION_REQUIRED',
                    'notes' => 'Mohon tanda tangan lebih jelas sesuai nama.',
                ]);
            $revRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('consent.admin_verification_status', 'REVISION_REQUIRED')
                ->assertJsonPath('consent.admin_verification_notes', 'Mohon tanda tangan lebih jelas sesuai nama.');

            // Portal Dokter reflects revision note & preview button
            $this->actingAs($doctorUser)
                ->get('/portal/consent')
                ->assertStatus(200)
                ->assertSee('Perlu Perbaikan')
                ->assertSee('Mohon tanda tangan lebih jelas sesuai nama.')
                ->assertSee('Pratinjau PDF Surat');

            // Assigned ADMIN_POGI verifies and confirms the document as correct
            $verRes = $this->actingAs($assignedPic)
                ->postJson("/doctors/{$docId}/consents/{$signedConsentId}/verify", [
                    'status' => 'VERIFIED',
                    'notes' => 'Dokumen PDF dan TTD sudah sesuai.',
                ]);
            $verRes->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('consent.admin_verification_status', 'VERIFIED')
                ->assertJsonPath('consent.admin_verified_by_name', $assignedPic->full_name);

            $row = DB::table('doctor_kemenkes_consents')->where('id', $signedConsentId)->first();
            $this->assertEquals('VERIFIED', $row->admin_verification_status);
            $this->assertEquals($assignedPic->id, $row->admin_verified_by_user_id);
            $this->assertNotNull($row->admin_verified_at);

            $perfExists = DB::table('verifier_performance_logs')
                ->where('verifier_user_id', $assignedPic->id)
                ->where('doctor_id', $docId)
                ->where('action_type', 'KEMENKES_CONSENT_VERIFIED')
                ->exists();
            $this->assertTrue($perfExists);

            $auditExists = DB::table('audit_logs')
                ->where('entity_id', $signedConsentId)
                ->where('action', 'VERIFY_KEMENKES_CONSENT')
                ->exists();
            $this->assertTrue($auditExists);

            // Portal Dokter reflects verified status
            $this->actingAs($doctorUser)
                ->get('/portal/consent')
                ->assertStatus(200)
                ->assertSee('Terverifikasi Admin POGI')
                ->assertSee('Dokumen PDF dan TTD sudah sesuai.');
        } finally {
            DB::table('verifier_performance_logs')->where('doctor_id', $docId)->delete();
            DB::table('audit_logs')->whereIn('entity_id', array_filter([$docId, $signedConsentId ?? null]))->delete();
            DB::table('doctor_kemenkes_consents')->where('doctor_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
            DB::table('users')->where('id', $doctorUser->id)->delete();
        }
    }

    public function test_consent_invite_otp_multilayer_lockout_and_expiry_protection(): void
    {
        $docId = (string) Str::uuid();
        $branch = DB::table('pogi_branches')->first();
        $superAdmin = User::where('role', 'SUPER_ADMIN')->first();
        $this->assertNotNull($superAdmin);

        Doctor::create([
            'id' => $docId,
            'user_id' => null,
            'full_name' => 'dr. Uji Keamanan OTP Berlapis, Sp.OG',
            'specialization_title' => 'Spesialis Obstetri dan Ginekologi (Sp.OG)',
            'npa_pogi' => 'POGI-OTP-' . rand(100, 999),
            'str_number' => '32.73.999.2.26.' . rand(1000, 9999),
            'email' => 'otp.sec.' . substr($docId, 0, 8) . '@pogi.or.id',
            'whatsapp_number' => '081388889999',
            'branch_id' => $branch?->id,
            'province_id' => $branch?->province_id ?? '31',
            'status' => 'INCOMPLETE',
        ]);

        $inviteIds = [];

        try {
            // 1. Buat undangan 1 -> pastikan hash memakai HMAC-SHA256 kunci aplikasi (bukan sha256 mentah)
            $invRes = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/consent-invite");
            $invRes->assertStatus(200)->assertJsonPath('success', true);
            $inviteUrl = (string) $invRes->json('invite_url');
            $otpCode = (string) $invRes->json('otp_code');
            $token = basename(parse_url($inviteUrl, PHP_URL_PATH));

            $row = DB::table('doctor_kemenkes_consent_invites')->where('token_hash', hash('sha256', $token))->first();
            $this->assertNotNull($row);
            $inviteIds[] = $row->id;
            $this->assertNotEquals(hash('sha256', $otpCode), $row->otp_hash);

            $this->post('/logout');

            // 2. Uji 5x salah input OTP dari IP berbeda-beda -> pada kesalahan ke-5, tautan dikunci permanen (HTTP 423)
            $wrongCandidate = $otpCode === '839204' ? '472915' : '839204';
            for ($attempt = 1; $attempt <= 4; $attempt++) {
                $res = $this->withServerVariables(['REMOTE_ADDR' => "10.20.30.{$attempt}"])
                    ->postJson("/consent-akses/{$token}/verify", ['otp_code' => $wrongCandidate]);
                $res->assertStatus(422)
                    ->assertJsonPath('reason', 'invalid_otp')
                    ->assertJsonPath('remaining_attempts', 5 - $attempt);
            }

            $lockRes = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.5'])
                ->postJson("/consent-akses/{$token}/verify", ['otp_code' => $wrongCandidate]);
            $lockRes->assertStatus(423)
                ->assertJsonPath('reason', 'locked')
                ->assertJsonPath('remaining_attempts', 0);

            $lockedRow = DB::table('doctor_kemenkes_consent_invites')->where('id', $row->id)->first();
            $this->assertNotNull($lockedRow->locked_at);
            $this->assertNull($lockedRow->otp_hash);
            $this->assertEquals(5, (int) $lockedRow->otp_attempts);
            $this->assertTrue(
                DB::table('audit_logs')
                    ->where('entity_id', $row->id)
                    ->where('action', 'CONSENT_INVITE_OTP_LOCKED')
                    ->exists()
            );

            // OTP asli pun tidak lagi diterima setelah terkunci (423) & halaman menampilkan layar terkunci
            $this->postJson("/consent-akses/{$token}/verify", ['otp_code' => $otpCode])
                ->assertStatus(423);
            $this->get("/consent-akses/{$token}")
                ->assertStatus(200)
                ->assertSee('Dikunci Demi Keamanan');

            // 3. Buat undangan 2 -> membuat undangan baru menandai undangan sebelumnya sebagai superseded
            $invRes2 = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/consent-invite");
            $invRes2->assertStatus(200);
            $token2 = basename(parse_url((string) $invRes2->json('invite_url'), PHP_URL_PATH));
            $otp2 = (string) $invRes2->json('otp_code');
            $row2 = DB::table('doctor_kemenkes_consent_invites')->where('token_hash', hash('sha256', $token2))->first();
            $inviteIds[] = $row2->id;

            // Buat undangan 3 -> undangan 2 otomatis berstatus Tautan Sudah Digantikan Tautan Baru
            $invRes3 = $this->actingAs($superAdmin)->postJson("/doctors/{$docId}/consent-invite");
            $invRes3->assertStatus(200);
            $token3 = basename(parse_url((string) $invRes3->json('invite_url'), PHP_URL_PATH));
            $row3 = DB::table('doctor_kemenkes_consent_invites')->where('token_hash', hash('sha256', $token3))->first();
            $inviteIds[] = $row3->id;

            $this->get("/consent-akses/{$token2}")
                ->assertStatus(200)
                ->assertSee('Tautan Sudah Digantikan Tautan Baru');

            DB::table('doctor_kemenkes_consent_invites')
                ->where('id', $row2->id)
                ->update(['superseded_at' => null, 'otp_hash' => hash_hmac('sha256', "{$row2->id}|{$docId}|{$row2->token_hash}|{$otp2}", (string) (config('app.encryption_master_key') ?: config('app.key'))), 'otp_expires_at' => Carbon::now()->subMinute()]);

            $this->post('/logout');
            $this->postJson("/consent-akses/{$token2}/verify", ['otp_code' => $otp2])
                ->assertStatus(410)
                ->assertJsonPath('reason', 'expired_otp');
            $this->get("/consent-akses/{$token2}")
                ->assertStatus(200)
                ->assertSee('Kode OTP Sudah Kedaluwarsa');

            // 4. Pastikan halaman /activity (SSR & JSON) menampilkan seluruh jejak audit OTP sebagai kategori Security dengan label ramah
            $this->actingAs($superAdmin)->get('/activity')
                ->assertStatus(200)
                ->assertSee('GENERATE_KEMENKES_CONSENT_INVITE')
                ->assertSee('CONSENT_INVITE_OTP_LOCKED')
                ->assertSee('Dokter (Pra-Login WA)');

            $actJson = $this->actingAs($superAdmin)->getJson('/activity?format=json');
            $actJson->assertStatus(200)->assertJsonPath('success', true);
            $logsCol = collect($actJson->json('logs'));
            $inviteLog = $logsCol->firstWhere('action', 'GENERATE_KEMENKES_CONSENT_INVITE');
            $lockLog = $logsCol->firstWhere('action', 'CONSENT_INVITE_OTP_LOCKED');
            $this->assertNotNull($inviteLog);
            $this->assertEquals('Security', $inviteLog['category']);
            $this->assertEquals('Kirim Tautan & OTP TTD Dokter', $inviteLog['action_name']);
            $this->assertNotNull($lockLog);
            $this->assertEquals('Security', $lockLog['category']);
            $this->assertEquals('Tautan & OTP Dikunci (5x Gagal)', $lockLog['action_name']);
            $this->assertEquals('Dokter (Pra-Login WA)', $lockLog['user_name']);
        } finally {
            DB::table('audit_logs')->whereIn('entity_id', $inviteIds)->delete();
            DB::table('doctor_kemenkes_consent_invites')->where('doctor_id', $docId)->delete();
            DB::table('doctors')->where('id', $docId)->delete();
        }
    }
}
