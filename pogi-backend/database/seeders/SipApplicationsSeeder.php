<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SipApplicationsSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('sip_applications')->count() > 0) {
            return;
        }

        $now = Carbon::now('Asia/Jakarta');
        $adminUser = DB::table('users')->whereIn('role', ['SUPER_ADMIN', 'ADMIN_POGI'])->first();
        $handlerId = $adminUser?->id;

        // Ambil dokter prioritas yang masa SIP-nya paling dekat habis atau sudah lewat terlebih dahulu
        $doctors = DB::table('doctors')
            ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
            ->whereNull('doctors.deleted_at')
            ->select(
                'doctors.id',
                'doctors.full_name',
                'doctors.branch_id',
                'doctors.province_id',
                'doctors.primary_institution_id',
                'doctors.sip_number',
                'doctors.sip_expiry_date',
                'doctors.status as skp_status',
                'institutions.name as institution_name'
            )
            ->orderByRaw('CASE WHEN doctors.sip_expiry_date IS NULL THEN 1 ELSE 0 END, doctors.sip_expiry_date ASC')
            ->limit(24)
            ->get();

        $stagePlan = [
            'PENGAJUAN',
            'PENGAJUAN',
            'CEK_SKP_BERKAS',
            'CEK_SKP_BERKAS',
            'REKOMENDASI_POGI',
            'REKOMENDASI_POGI',
            'PROSES_DINKES_PTSP',
            'PROSES_DINKES_PTSP',
            'SIP_TERBIT',
            'SIP_TERBIT',
        ];

        $rows = [];
        foreach ($doctors as $idx => $doc) {
            $seq = $idx + 1;
            $stage = $stagePlan[$idx % count($stagePlan)];
            $appType = ($idx % 5 === 0) ? 'BARU' : (($idx % 4 === 0) ? 'MUTASI_TEMPAT' : 'PERPANJANGAN');
            $submittedAt = $now->copy()->subDays(max(1, 28 - $idx));

            $skpVerified = in_array($stage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)
                || ($stage === 'CEK_SKP_BERKAS' && $doc->skp_status === 'COMPLETE');
            $docsComplete = in_array($stage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true);

            $recNo = null;
            $recAt = null;
            if (in_array($stage, ['REKOMENDASI_POGI', 'PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
                $recNo = sprintf('REK-POGI/%04d/%02d/%03d', (int) $now->year, (int) $now->month, $seq);
                $recAt = $submittedAt->copy()->addDays(2);
            }

            $dinkesNo = null;
            $dinkesAt = null;
            if (in_array($stage, ['PROSES_DINKES_PTSP', 'SIP_TERBIT'], true)) {
                $dinkesNo = sprintf('PTSP-SIP/%04d/%04d', (int) $now->year, 3100 + $seq);
                $dinkesAt = $submittedAt->copy()->addDays(4);
            }

            $issuedSip = null;
            $issuedExpiry = null;
            $issuedAt = null;
            if ($stage === 'SIP_TERBIT') {
                $issuedSip = $doc->sip_number ?: sprintf('503/SIP.SpOG/%04d/%03d', (int) $now->year, $seq);
                $issuedExpiry = $now->copy()->addYears(5)->toDateString();
                $issuedAt = $submittedAt->copy()->addDays(6);
            }

            $rows[] = [
                'id' => (string) Str::uuid(),
                'doctor_id' => $doc->id,
                'branch_id' => $doc->branch_id,
                'province_id' => $doc->province_id,
                'institution_id' => $doc->primary_institution_id,
                'application_code' => sprintf('SIP-%04d%02d-%04d', (int) $now->year, (int) $now->month, $seq),
                'application_type' => $appType,
                'stage' => $stage,
                'skp_verified' => $skpVerified,
                'documents_complete' => $docsComplete,
                'recommendation_letter_number' => $recNo,
                'recommendation_issued_at' => $recAt,
                'dinkes_submission_number' => $dinkesNo,
                'dinkes_submitted_at' => $dinkesAt,
                'issued_sip_number' => $issuedSip,
                'issued_sip_expiry_date' => $issuedExpiry,
                'issued_at' => $issuedAt,
                'facility_name' => $doc->institution_name ?: 'RS Jejaring Pendidikan Obgyn',
                'notes' => match ($stage) {
                    'PENGAJUAN' => 'Permohonan diterima melalui portal admin POGI; menunggu verifikasi SKP & kelengkapan berkas.',
                    'CEK_SKP_BERKAS' => 'Sedang dilakukan pengecekan kecukupan 160 SKP (60-80% Pelayanan, 20-40% Pembelajaran, 2-10% Pengabdian) & keabsahan STR.',
                    'REKOMENDASI_POGI' => 'Kecukupan SKP & berkas memenuhi syarat; surat rekomendasi POGI Cabang telah diterbitkan.',
                    'PROSES_DINKES_PTSP' => 'Berkas & rekomendasi POGI sedang diproses penerbitan oleh Dinas Kesehatan / PTSP setempat.',
                    'SIP_TERBIT' => 'SIP resmi terbit dan masa berlaku telah tersinkron dengan profil anggota POGI.',
                },
                'handled_by_user_id' => $handlerId,
                'submitted_at' => $submittedAt,
                'created_at' => $submittedAt,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('sip_applications')->insert($rows);
        }
    }
}
