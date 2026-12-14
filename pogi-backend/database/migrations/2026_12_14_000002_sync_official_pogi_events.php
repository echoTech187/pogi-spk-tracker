<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('skp_events') || !Schema::hasTable('event_categories')) {
            return;
        }

        $simposiumCat = '04464f7a-a254-4aa6-b8cd-e071133da896';
        $workshopCat  = '0345fad7-c196-4a12-8800-4af89400ef9f';
        $webinarCat   = '9a5c1997-b76f-4b4a-8da1-925ed31e31b2';

        $officialEvents = [
            // Update 4 existing PEMBELAJARAN events in-place to preserve existing skp_entries links
            [
                'id' => '02fe4db4-bf26-479a-ba45-e2fd756e495b',
                'category_id' => $simposiumCat,
                'title' => '12th JAKARTA INFERTILITY UPDATE (JAK-IN-U) 2026',
                'organizer' => 'PP POGI & HIFERI Jaya (Nasional)',
                'event_date' => '2026-12-13',
                'end_date' => '2026-12-15',
                'registration_start_date' => '2026-11-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 4.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-178',
                'plataran_sehat_course_id' => 'POGI-OR-ID-178',
            ],
            [
                'id' => '4f972b67-1f6e-4698-a1f1-9d9835de81f2',
                'category_id' => $webinarCat,
                'title' => 'Strategi Komprehensif Penurunan Kematian Ibu & Penguatan AMP-SR',
                'organizer' => 'PP POGI (Nasional)',
                'event_date' => '2026-12-04',
                'end_date' => '2026-12-04',
                'registration_start_date' => '2026-11-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 2.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-182',
                'plataran_sehat_course_id' => 'POGI-OR-ID-182',
            ],
            [
                'id' => '5dd05a54-d9a2-437f-b372-ab4d82ffd440',
                'category_id' => $webinarCat,
                'title' => 'DELTA WEBINAR SERIES | Beyond FSH: The Clinical Value of LH Activity in IVF Stimulation',
                'organizer' => 'PP POGI (Nasional)',
                'event_date' => '2026-11-28',
                'end_date' => '2026-11-28',
                'registration_start_date' => '2026-11-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 2.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-179',
                'plataran_sehat_course_id' => 'POGI-OR-ID-179',
            ],
            [
                'id' => 'baad2e46-917d-4bfe-a290-811094174844',
                'category_id' => $workshopCat,
                'title' => 'SOPHIE 2026 | Symposium & International Workshop: Safe Obstetric Practice for High Risk & Emergency',
                'organizer' => 'POGI Regional',
                'event_date' => '2026-10-08',
                'end_date' => '2026-10-08',
                'registration_start_date' => '2026-09-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 4.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-165',
                'plataran_sehat_course_id' => 'POGI-OR-ID-165',
            ],
            // Additional official events from https://www.pogi.or.id/event/list
            [
                'id' => 'e1770000-0000-4000-8000-000000000177',
                'category_id' => $simposiumCat,
                'title' => 'PIT POGI XXIX LAMPUNG 2027',
                'organizer' => 'PP POGI & POGI Cabang Lampung (Nasional)',
                'event_date' => '2027-07-15',
                'end_date' => '2027-07-21',
                'registration_start_date' => '2026-12-01',
                'registration_end_date' => '2027-07-14',
                'credit_value' => 10.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-177',
                'plataran_sehat_course_id' => 'POGI-OR-ID-177',
            ],
            [
                'id' => 'e1750000-0000-4000-8000-000000000175',
                'category_id' => $simposiumCat,
                'title' => 'PADANG OBSTETRICS & GYNECOLOGY UPDATE IV 2026',
                'organizer' => 'POGI Cabang Sumatera Barat (Nasional)',
                'event_date' => '2026-11-14',
                'end_date' => '2026-11-15',
                'registration_start_date' => '2026-10-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 4.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-175',
                'plataran_sehat_course_id' => 'POGI-OR-ID-175',
            ],
            [
                'id' => 'e1740000-0000-4000-8000-000000000174',
                'category_id' => $simposiumCat,
                'title' => 'CONCEPTA 6 • The 6th Clinical Contraceptive Updates and Practical Application 2026',
                'organizer' => 'PP POGI (Nasional)',
                'event_date' => '2026-11-07',
                'end_date' => '2026-11-08',
                'registration_start_date' => '2026-10-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 3.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-174',
                'plataran_sehat_course_id' => 'POGI-OR-ID-174',
            ],
            [
                'id' => 'e1690000-0000-4000-8000-000000000169',
                'category_id' => $workshopCat,
                'title' => 'Endometriosis Master Class 2026',
                'organizer' => 'PP POGI (Nasional)',
                'event_date' => '2026-10-28',
                'end_date' => '2026-10-28',
                'registration_start_date' => '2026-09-15',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 3.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-169',
                'plataran_sehat_course_id' => 'POGI-OR-ID-169',
            ],
            [
                'id' => 'e1540000-0000-4000-8000-000000000154',
                'category_id' => $webinarCat,
                'title' => 'MANAJEMEN LESI PRAKANKER SERVIKS',
                'organizer' => 'PP POGI (Nasional)',
                'event_date' => '2026-09-25',
                'end_date' => '2026-09-25',
                'registration_start_date' => '2026-09-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 2.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-154',
                'plataran_sehat_course_id' => 'POGI-OR-ID-154',
            ],
            [
                'id' => 'e1590000-0000-4000-8000-000000000159',
                'category_id' => $webinarCat,
                'title' => 'Webinar POGI: She Matters - Selamatkan Perempuan Indonesia',
                'organizer' => 'PP POGI (Nasional)',
                'event_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'registration_start_date' => '2026-09-01',
                'registration_end_date' => '2026-12-31',
                'credit_value' => 2.00,
                'kemenkes_accreditation_number' => 'POGI-EVT-159',
                'plataran_sehat_course_id' => 'POGI-OR-ID-159',
            ],
        ];

        $now = now();
        $hasEndDate = Schema::hasColumn('skp_events', 'end_date');
        $hasRegStart = Schema::hasColumn('skp_events', 'registration_start_date');
        $hasRegEnd = Schema::hasColumn('skp_events', 'registration_end_date');
        $hasIsActive = Schema::hasColumn('skp_events', 'is_active');

        foreach ($officialEvents as $ev) {
            if (!DB::table('event_categories')->where('id', $ev['category_id'])->exists()) {
                continue;
            }
            $payload = [
                'category_id' => $ev['category_id'],
                'title' => $ev['title'],
                'organizer' => $ev['organizer'],
                'event_date' => $ev['event_date'],
                'credit_value' => $ev['credit_value'],
                'kemenkes_accreditation_number' => $ev['kemenkes_accreditation_number'],
                'plataran_sehat_course_id' => $ev['plataran_sehat_course_id'],
            ];
            if ($hasEndDate) {
                $payload['end_date'] = $ev['end_date'];
            }
            if ($hasRegStart) {
                $payload['registration_start_date'] = $ev['registration_start_date'];
            }
            if ($hasRegEnd) {
                $payload['registration_end_date'] = $ev['registration_end_date'];
            }
            if ($hasIsActive) {
                $payload['is_active'] = true;
            }

            if (DB::table('skp_events')->where('id', $ev['id'])->exists()) {
                DB::table('skp_events')->where('id', $ev['id'])->update($payload);
            } else {
                $payload['id'] = $ev['id'];
                $payload['created_at'] = $now;
                DB::table('skp_events')->insert($payload);
            }
        }

        // Ensure every new event has at least 1 DONE participant when baseline data exists
        if (Schema::hasTable('skp_entries') && Schema::hasTable('doctor_skp_periods')) {
            $samplePeriod = DB::table('doctor_skp_periods as p')
                ->join('doctors as d', 'd.id', '=', 'p.doctor_id')
                ->whereNull('d.deleted_at')
                ->where('p.is_active', true)
                ->select('p.id as period_id', 'p.doctor_id')
                ->first();
            $verifierId = Schema::hasTable('users')
                ? DB::table('users')->where('role', 'SUPER_ADMIN')->value('id')
                : null;

            if ($samplePeriod) {
                foreach ($officialEvents as $ev) {
                    $hasDone = DB::table('skp_entries')
                        ->where('event_id', $ev['id'])
                        ->where('status', 'DONE')
                        ->exists();
                    if (!$hasDone) {
                        DB::table('skp_entries')->insert([
                            'id' => (string) Str::uuid(),
                            'doctor_id' => $samplePeriod->doctor_id,
                            'period_id' => $samplePeriod->period_id,
                            'event_id' => $ev['id'],
                            'category_id' => $ev['category_id'],
                            'domain' => 'PEMBELAJARAN',
                            'title' => $ev['title'],
                            'activity_date' => $ev['event_date'],
                            'credit_amount' => $ev['credit_value'],
                            'status' => 'DONE',
                            'verified_by_user_id' => $verifierId,
                            'verified_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('skp_events')) {
            $addedIds = [
                'e1770000-0000-4000-8000-000000000177',
                'e1750000-0000-4000-8000-000000000175',
                'e1740000-0000-4000-8000-000000000174',
                'e1690000-0000-4000-8000-000000000169',
                'e1540000-0000-4000-8000-000000000154',
                'e1590000-0000-4000-8000-000000000159',
            ];
            if (Schema::hasTable('skp_entries')) {
                DB::table('skp_entries')->whereIn('event_id', $addedIds)->delete();
            }
            DB::table('skp_events')->whereIn('id', $addedIds)->delete();
        }
    }
};
