<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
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

            // Doctor sees Card Grid & Daftar Kegiatan CTA on /events and can self-register
            $eventsRes = $this->get('/events');
            $eventsRes->assertStatus(200)
                ->assertSee('eventsDoctorCardsGrid', false)
                ->assertSee('Daftar Kegiatan');

            $sampleEvent = DB::table('skp_events')->first();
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
}
