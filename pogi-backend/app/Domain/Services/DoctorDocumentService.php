<?php

namespace App\Domain\Services;

use App\Domain\Entities\SystemRole;
use App\Models\SkpRegulationSetting;
use App\Support\SchemaColumnCache;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DoctorDocumentService
{
    public function __construct(private readonly DoctorPortfolioService $portfolioService)
    {
    }

    private function googleDriveUrlRules(): array
    {
        return [
            'required',
            'url',
            'max:1000',
            static function (string $attribute, mixed $value, \Closure $fail): void {
                $url = trim((string) $value);
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

                if ($scheme !== 'https' || !in_array($host, ['drive.google.com', 'docs.google.com'], true) || $path === '') {
                    $fail('Tautan wajib menggunakan HTTPS resmi dari drive.google.com atau docs.google.com dengan path berkas/folder yang valid.');
                }
            },
        ];
    }

    /**
     * Unggah berkas baru dokter ke database.
     */
    public function uploadDocument(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.upload_doc', 'btn.portal.upload_doc'], $user)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akses ditolak: Peran Anda tidak memiliki izin mengunggah berkas SKP dokter pada Matriks RBAC.',
            ], 403);
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokter tidak ditemukan.'], 404);
        }
        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Anda hanya berwenang mengunggah berkas dokter dalam cakupan peran Anda.'], 403);
        }

        $hasUploadedFile = $request->hasFile('document_file');
        $maxCreditCap = max(160, (float) (SkpRegulationSetting::getActiveSettings($doctor->regulation_tier_code ?? null)->target_total_credits ?: 160));
        $request->validate([
            'filename' => 'required|string|max:255',
            'category' => 'required|string|in:Pembelajaran,Pelayanan,Pengabdian,Administrasi',
            'skp_value' => 'nullable|numeric|min:0|max:' . $maxCreditCap,
            'google_drive_url' => $hasUploadedFile ? 'nullable|string|max:1000' : $this->googleDriveUrlRules(),
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'certificate_number' => 'nullable|string|max:120',
            'service_period_start' => 'nullable|date',
            'service_period_end' => 'nullable|date|after_or_equal:service_period_start',
            'doc_req_code' => 'nullable|string|max:50',
            'doc_req_name' => 'nullable|string|max:255',
            'skp_entry_id' => 'nullable|string|max:36',
            'submit_now' => 'nullable|boolean',
        ], [
            'google_drive_url.required' => 'Tautan Google Drive wajib diisi sesuai kebijakan Anti-Storage Bloat (RULES.md Bab 8).',
            'google_drive_url.url' => 'Format tautan Google Drive tidak valid.',
            'document_file.mimes' => 'Format file harus PDF, JPG, JPEG, PNG, atau WEBP (maks. 10 MB).',
        ]);

        $certificateNumber = trim((string) $request->input('certificate_number', ''));
        if ($certificateNumber !== '' && SchemaColumnCache::has('doctor_documents', 'certificate_number')) {
            $dupCert = DB::table('doctor_documents')
                ->where('doctor_id', $id)
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(TRIM(certificate_number)) = ?', [strtolower($certificateNumber)])
                ->exists();
            if ($dupCert) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => "Nomor sertifikat \"{$certificateNumber}\" sudah terdaftar untuk dokter ini. Unggahan duplikat ditolak untuk mencegah penghitungan ganda SKP.",
                ], 422);
            }
        }

        $docId = (string) Str::uuid();
        $storageDisk = null;
        $storagePath = null;
        $fileSizeBytes = null;
        $mimeType = 'application/pdf';

        if ($hasUploadedFile) {
            $uploadedFile = $request->file('document_file');
            $storageDisk = 'local';
            $storagePath = Storage::disk($storageDisk)->putFile("doctor-documents/{$id}", $uploadedFile);
            $fileSizeBytes = $uploadedFile->getSize() ?: null;
            $mimeType = $uploadedFile->getMimeType() ?: 'application/pdf';
            $driveUrl = url("/doctors/{$id}/documents/{$docId}/file");
            $urlChecksum = hash_file('sha256', $uploadedFile->getRealPath()) ?: hash('sha256', $driveUrl);
            $rawChecksum = $urlChecksum;
        } else {
            $driveUrl = rtrim(trim((string) $request->input('google_drive_url')), '/');
            $urlChecksum = hash('sha256', $driveUrl);
            $rawChecksum = hash('sha256', trim((string) $request->input('google_drive_url')));
        }
        $servicePeriodStart = $request->input('service_period_start') ?: null;
        $servicePeriodEnd = $request->input('service_period_end') ?: null;
        $now = Carbon::now();
        $domain = strtoupper($request->input('category', 'PEMBELAJARAN'));
        $skpValue = (float) ($request->input('skp_value') ?: 0);
        $docReqCode = $request->input('doc_req_code');
        $docReqName = $request->input('doc_req_name');
        $reqEntryId = trim((string) $request->input('skp_entry_id', ''));

        $existingEntry = null;
        if ($reqEntryId !== '') {
            $existingEntry = DB::table('skp_entries')
                ->where('id', $reqEntryId)
                ->where('doctor_id', $id)
                ->first();

            if (!$existingEntry) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Entri kegiatan SKP tidak ditemukan untuk dokter ini.',
                ], 404);
            }
            if ($this->isSkpEntryVerifiedLocked($existingEntry)) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Entri kegiatan SKP yang sudah terverifikasi tidak dapat ditimpa atau diunggah ulang.',
                ], 422);
            }
        }

        $entryStatus = $request->boolean('submit_now', $existingEntry !== null) ? 'SUBMITTED' : 'NOT_SUBMITTED';
        $entryTitle = $existingEntry
            ? (string) $existingEntry->title
            : ($docReqCode
                ? "[{$docReqCode}] " . ($docReqName ?: 'Pemenuhan Dokumen') . ': ' . $request->input('filename')
                : 'Pengajuan Bukti Fisik: ' . $request->input('filename'));
        
        $period = DB::table('doctor_skp_periods')->where('doctor_id', $id)->where('is_active', true)->first();
        if (!$period) {
            $period = DB::table('doctor_skp_periods')->where('doctor_id', $id)->first();
        }
        if (!$period) {
            $periodId = (string) Str::uuid();
            $regSettings = SkpRegulationSetting::getActiveSettings($doctor->regulation_tier_code ?? null);
            $cycleYears = max(1, (int) ($regSettings->cycle_years ?? 5));
            DB::table('doctor_skp_periods')->insert([
                'id' => $periodId,
                'doctor_id' => $id,
                'cycle_number' => 1,
                'start_date' => $now->toDateString(),
                'end_date' => Carbon::now()->addYears($cycleYears)->toDateString(),
                'target_total_credits' => (float) $regSettings->target_total_credits,
                'target_pembelajaran_credits' => (float) $regSettings->target_pembelajaran_credits,
                'target_pelayanan_credits' => (float) $regSettings->target_pelayanan_credits,
                'target_pengabdian_credits' => (float) $regSettings->target_pengabdian_credits,
                'target_flexibility_credits' => (float) $regSettings->target_flexibility_credits,
                'achieved_pembelajaran_credits' => 0.0,
                'achieved_pelayanan_credits' => 0.0,
                'achieved_pengabdian_credits' => 0.0,
                'achieved_total_credits' => 0.0,
                'is_active' => true,
                'is_completed' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $period = (object) ['id' => $periodId];
        }

        $categoryRow = DB::table('event_categories')->where('domain', $domain)->first()
            ?? DB::table('event_categories')->first();
        if (!$categoryRow) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Master kategori SKP belum tersedia.',
            ], 422);
        }
        $categoryId = $categoryRow->id;

        $resolvedDomain = $existingEntry
            ? (string) ($existingEntry->domain ?: (in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN']) ? $domain : 'PEMBELAJARAN'))
            : (in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN']) ? $domain : 'PEMBELAJARAN');
        $resolvedSkpValue = ($existingEntry && $skpValue <= 0)
            ? (float) ($existingEntry->credit_amount ?? 0)
            : $skpValue;

        if ($existingEntry && !empty($existingEntry->period_id)) {
            $entryPeriod = DB::table('doctor_skp_periods')->where('id', $existingEntry->period_id)->first();
            if ($entryPeriod) {
                $period = $entryPeriod;
            }
        }

        // 1 & 2. Transaksi atomik simpan/tautkan SKP Entry & Doctor Document (Google Drive URL atau Direct File Upload)
        $rawDriveUrl = $hasUploadedFile ? $driveUrl : trim((string) $request->input('google_drive_url'));
        $docType = $docReqCode ?: ('SERTIFIKAT_' . ($domain === 'ADMINISTRASI' ? 'ADMINISTRASI' : $resolvedDomain));
        $entryId = $existingEntry ? (string) $existingEntry->id : (string) Str::uuid();

        $recalc = DB::transaction(function () use (
            $existingEntry,
            $entryId,
            $id,
            $period,
            $categoryId,
            $resolvedDomain,
            $entryTitle,
            $resolvedSkpValue,
            $entryStatus,
            $now,
            $docId,
            $docType,
            $request,
            $rawDriveUrl,
            $driveUrl,
            $urlChecksum,
            $rawChecksum,
            $user,
            $hasUploadedFile,
            $fileSizeBytes,
            $mimeType,
            $storageDisk,
            $storagePath,
            $certificateNumber,
            $servicePeriodStart,
            $servicePeriodEnd
        ) {
            DB::table('doctors')->where('id', $id)->lockForUpdate()->first();
            $duplicateDoc = DB::table('doctor_documents')
                ->where('doctor_id', $id)
                ->whereNull('deleted_at')
                ->where(function ($q) use ($urlChecksum, $rawChecksum, $driveUrl) {
                    $q->where('sha256_checksum', $urlChecksum)
                        ->orWhere('sha256_checksum', $rawChecksum)
                        ->orWhere('google_drive_url', $driveUrl);
                })
                ->exists();
            if ($duplicateDoc) {
                abort(422, 'Tautan sertifikat Google Drive ini sudah pernah diunggah aktif pada portofolio dokter.');
            }
            if ($existingEntry) {
                $lockedEntry = DB::table('skp_entries')
                    ->where('id', $entryId)
                    ->where('doctor_id', $id)
                    ->lockForUpdate()
                    ->first();
                if (!$lockedEntry || $this->isSkpEntryVerifiedLocked($lockedEntry)) {
                    abort(422, 'Entri kegiatan SKP yang sudah terverifikasi tidak dapat ditimpa.');
                }
                DB::table('skp_entries')->where('id', $entryId)->update([
                    'credit_amount' => $resolvedSkpValue,
                    'status' => $entryStatus,
                    'rejection_reason' => null,
                    'verified_by_user_id' => null,
                    'verified_at' => null,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('skp_entries')->insert([
                    'id' => $entryId,
                    'doctor_id' => $id,
                    'period_id' => $period->id,
                    'event_id' => null,
                    'category_id' => $categoryId,
                    'domain' => $resolvedDomain,
                    'title' => $entryTitle,
                    'activity_date' => $now->toDateString(),
                    'credit_amount' => $resolvedSkpValue,
                    'status' => $entryStatus,
                    'verified_by_user_id' => null,
                    'verified_at' => null,
                    'rejection_reason' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $docPayload = [
                'id' => $docId,
                'doctor_id' => $id,
                'skp_entry_id' => $entryId,
                'document_type' => $docType,
                'file_name' => $request->input('filename'),
                'google_drive_url' => $hasUploadedFile ? $driveUrl : $rawDriveUrl,
                'file_size_bytes' => $fileSizeBytes,
                'mime_type' => $mimeType,
                'storage_bucket' => $hasUploadedFile ? 'local-private' : 'google-drive',
                'storage_object_key' => $storagePath,
                'sha256_checksum' => $urlChecksum,
                'is_verified' => false,
                'verified_by_user_id' => null,
                'verified_at' => null,
                'uploaded_by_user_id' => $user->id,
                'created_at' => $now,
                'deleted_at' => null,
            ];
            if (SchemaColumnCache::has('doctor_documents', 'storage_disk')) {
                $docPayload['storage_disk'] = $storageDisk;
            }
            if (SchemaColumnCache::has('doctor_documents', 'storage_path')) {
                $docPayload['storage_path'] = $storagePath;
            }
            if (SchemaColumnCache::has('doctor_documents', 'certificate_number')) {
                $docPayload['certificate_number'] = $certificateNumber !== '' ? $certificateNumber : null;
            }
            if (SchemaColumnCache::has('doctor_documents', 'service_period_start')) {
                $docPayload['service_period_start'] = $servicePeriodStart;
            }
            if (SchemaColumnCache::has('doctor_documents', 'service_period_end')) {
                $docPayload['service_period_end'] = $servicePeriodEnd;
            }

            DB::table('doctor_documents')->insert($docPayload);

            DB::table('doctors')->where('id', $id)->update([
                'dashboard_updated_at' => $now,
                'updated_at' => $now,
            ]);

            return $entryStatus === 'SUBMITTED' ? $this->portfolioService->recalculateSkpState($id, $now) : null;
        });

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'UPLOAD_DOCUMENT',
            'entity_name' => 'doctor_documents',
            'entity_id' => $docId,
            'new_values' => json_encode([
                'doctor_id' => $id,
                'skp_entry_id' => $entryId,
                'file_name' => $request->input('filename'),
                'domain' => $resolvedDomain,
                'credit_amount' => $resolvedSkpValue,
                'google_drive_url' => $rawDriveUrl,
                'status' => $entryStatus,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        $cycleYearNow = 1;
        $targetDate = ($existingEntry && !empty($existingEntry->activity_date))
            ? Carbon::parse($existingEntry->activity_date)
            : $now;
        if (!empty($period->start_date)) {
            $periodStart = Carbon::parse($period->start_date);
            if ($targetDate->gte($periodStart)) {
                $cycleYearNow = min(5, max(1, (int) floor($periodStart->diffInMonths($targetDate) / 12) + 1));
            }
        }

        if ($roleVal === 'DOKTER' && $entryStatus === 'SUBMITTED') {
            try {
                \App\Domain\Services\NotificationService::notifyAdminsForDoctorEvent(
                    (string) $doctor->id,
                    'DOCUMENT',
                    'Dokumen Bukti SKP Baru',
                    ($doctor->full_name ?: 'Dokter') . ' mengunggah dokumen bukti SKP dan menunggu verifikasi admin.',
                    '/doctor-detail?id=' . urlencode((string) $doctor->id),
                    "doc_upload:{$entryId}"
                );
            } catch (\Throwable $e) {
                // Non-blocking notification insert
            }
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'skp_entry_id' => $entryId,
            'entry_status' => $entryStatus,
            'message' => $entryStatus === 'SUBMITTED'
                ? 'Tautan bukti SKP berhasil disimpan dan diajukan untuk verifikasi.'
                : 'Tautan bukti SKP berhasil disimpan sebagai draf.',
            'entry' => [
                'id' => $entryId,
                'title' => $entryTitle,
                'category' => $request->input('category'),
                'domain' => $request->input('category'),
                'cycle_year' => $cycleYearNow,
                'credit' => $resolvedSkpValue,
                'credits' => $resolvedSkpValue,
                'status' => $entryStatus,
            ],
            'document' => [
                'id' => $docId,
                'skp_entry_id' => $entryId,
                'filename' => $request->input('filename'),
                'name' => $request->input('filename'),
                'category' => $request->input('category'),
                'domain' => $request->input('category'),
                'cycle_year' => $cycleYearNow,
                'skpValue' => $resolvedSkpValue,
                'driveUrl' => $driveUrl,
                'size' => null,
                'status' => $entryStatus,
                'uploadedInternal' => $now->format('d M Y, H.i') . ' WIB',
                'uploadedKemenkes' => 'Menunggu Verifikasi',
                'doc_req_code' => $docReqCode,
            ],
        ]);
    }

    /**
     * Ubah status siklus verifikasi dokumen dokter di database sesuai alur kepatuhan.
     */
    public function updateDocumentStatus(Request $request, string $id, string $docId): JsonResponse
    {
        $user = Auth::user();
        $roleVal = $user?->role instanceof SystemRole ? $user->role->value : strtoupper((string) ($user?->role ?? ''));
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.doc_status', 'btn.portal.upload_doc'], $user)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $doctorTier = $this->portfolioService->resolveDoctorRegulationTier($id);
        $maxCreditCap = max(160, (float) (SkpRegulationSetting::getActiveSettings($doctorTier)->target_total_credits ?: 160));
        $request->validate([
            'status' => 'required|string|in:NOT_SUBMITTED,SUBMITTED,DONE,REJECTED',
            'verified_credit_amount' => 'nullable|numeric|min:0|max:' . $maxCreditCap,
            'reason' => 'nullable|string|max:500',
        ]);

        $status = strtoupper((string) $request->input('status'));
        $now = Carbon::now();

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Dokter tidak ditemukan.'], 404);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        if (!$scopeService->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
        }
        $userScope = $scopeService->resolveScope($user);
        if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
            if ($status !== 'SUBMITTED') {
                return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Dokter hanya berwenang mengajukan berkas miliknya sendiri.'], 403);
            }
        } elseif (in_array($status, ['DONE', 'REJECTED'], true) && !\App\Support\Rbac::can('btn.doctor_detail.doc_status', $user)) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => 'Akses ditolak: Peran Anda tidak memiliki izin mengesahkan atau menolak berkas pada Matriks RBAC.'], 403);
        }

        $outcome = DB::transaction(function () use ($id, $docId, $status, $user, $now, $request, $doctor) {
            $doc = DB::table('doctor_documents')
                ->where('id', $docId)
                ->where('doctor_id', $id)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            if (!$doc) {
                return ['ok' => false, 'status' => 404, 'message' => 'Dokumen tidak ditemukan.'];
            }

            $entry = $doc->skp_entry_id
                ? DB::table('skp_entries')->where('id', $doc->skp_entry_id)->lockForUpdate()->first()
                : null;
            $currentStatus = strtoupper((string) ($entry?->status ?? ($doc->is_verified ? 'DONE' : 'NOT_SUBMITTED')));

            if ($currentStatus === 'DONE') {
                return ['ok' => false, 'status' => 422, 'message' => 'Dokumen yang sudah disahkan (DONE) bersifat final dan tidak dapat diubah kembali.'];
            }
            if ($currentStatus === 'NOT_SUBMITTED' && $status !== 'SUBMITTED') {
                return ['ok' => false, 'status' => 422, 'message' => 'Berkas masih berstatus Draf dan harus diajukan (SUBMITTED) sebelum diverifikasi.'];
            }
            if ($currentStatus === 'REJECTED' && $status !== 'SUBMITTED') {
                return ['ok' => false, 'status' => 422, 'message' => 'Berkas yang ditolak harus diajukan ulang (SUBMITTED) terlebih dahulu.'];
            }
            if (in_array($currentStatus, ['SUBMITTED', 'PENDING'], true) && !in_array($status, ['DONE', 'REJECTED'], true)) {
                return ['ok' => false, 'status' => 422, 'message' => 'Berkas yang telah diajukan hanya dapat disahkan (DONE) atau ditolak (REJECTED).'];
            }

            $isVerified = ($status === 'DONE');
            $oldCredit = $entry ? (float) $entry->credit_amount : null;
            $newCredit = $oldCredit;
            if ($isVerified && $request->filled('verified_credit_amount') && $entry) {
                $newCredit = round((float) $request->input('verified_credit_amount'), 2);
                $reg = SkpRegulationSetting::getActiveSettings($doctor->regulation_tier_code ?? null);
                $domainUpper = strtoupper((string) ($entry->domain ?? 'PEMBELAJARAN'));
                $domainMaxCap = match ($domainUpper) {
                    'PELAYANAN' => (float) ($reg->max_pelayanan_credits ?: $reg->target_total_credits ?: 160),
                    'PEMBELAJARAN' => (float) ($reg->max_pembelajaran_credits ?: $reg->target_total_credits ?: 160),
                    'PENGABDIAN' => (float) ($reg->max_pengabdian_credits ?: $reg->target_total_credits ?: 160),
                    default => (float) ($reg->target_total_credits ?: 160),
                };
                if ($newCredit > $domainMaxCap) {
                    return ['ok' => false, 'status' => 422, 'message' => "Nilai kredit satuan melebihi batas plafon ranah {$domainUpper} ({$domainMaxCap} SKP)."];
                }
            }

            DB::table('doctor_documents')->where('id', $docId)->update([
                'is_verified' => $isVerified,
                'verified_by_user_id' => $isVerified ? $user->id : null,
                'verified_at' => $isVerified ? $now : null,
            ]);

            if ($doc->skp_entry_id) {
                $entryUpdate = [
                    'status' => $status,
                    'verified_by_user_id' => $isVerified ? $user->id : null,
                    'verified_at' => $isVerified ? $now : null,
                    'rejection_reason' => $status === 'REJECTED' ? ($request->input('reason') ?: 'Ditolak oleh Admin Verifikator') : null,
                    'updated_at' => $now,
                ];
                if ($isVerified && $request->filled('verified_credit_amount')) {
                    $entryUpdate['credit_amount'] = $newCredit;
                }
                DB::table('skp_entries')->where('id', $doc->skp_entry_id)->update($entryUpdate);
            }

            $recalc = $this->portfolioService->recalculateSkpState($id, $now);

            if (in_array($status, ['DONE', 'REJECTED'], true)) {
                $submittedAt = Carbon::parse($entry?->updated_at ?? $doc->created_at ?? $now);
                $turnaroundSeconds = max(1, (int) $submittedAt->diffInSeconds($now));

                DB::table('verifier_performance_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'verifier_user_id' => $user->id,
                    'doctor_id' => $id,
                    'document_id' => $docId,
                    'action_type' => $status === 'DONE' ? 'DOCUMENT_VERIFIED' : 'DOCUMENT_REJECTED',
                    'turnaround_time_seconds' => $turnaroundSeconds,
                    'created_at' => $now,
                ]);
                DB::table('audit_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'action' => $status === 'DONE' ? 'VERIFY_DOCUMENT_INLINE' : 'REJECT_DOCUMENT_INLINE',
                    'entity_name' => 'doctor_documents',
                    'entity_id' => $docId,
                    'old_values' => json_encode([
                        'status' => $currentStatus,
                        'credit_amount' => $oldCredit,
                    ]),
                    'new_values' => json_encode([
                        'doctor_id' => $id,
                        'file_name' => $doc->file_name,
                        'status' => $status,
                        'old_credit' => $oldCredit,
                        'new_credit' => $newCredit,
                        'total_credits' => $recalc['totalCredits'],
                    ]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => $now,
                ]);
            } elseif ($status === 'SUBMITTED') {
                DB::table('audit_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'action' => 'SUBMIT_DOCUMENT',
                    'entity_name' => 'doctor_documents',
                    'entity_id' => $docId,
                    'old_values' => json_encode(['status' => $currentStatus]),
                    'new_values' => json_encode([
                        'doctor_id' => $id,
                        'file_name' => $doc->file_name,
                        'status' => 'SUBMITTED',
                    ]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => $now,
                ]);
            }

            return ['ok' => true, 'doc' => $doc, 'recalc' => $recalc];
        });

        if (empty($outcome['ok'])) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => $outcome['message'],
            ], $outcome['status'] ?? 422);
        }

        $doc = $outcome['doc'];
        $recalc = $outcome['recalc'];

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => "Status berkas {$doc->file_name} berhasil diperbarui menjadi: {$status}",
            'timestamp' => $recalc['timestamp'],
            'data' => $recalc,
        ]);
    }

    /**
     * Validasi otorisasi operasional & lingkup PIC/Cabang untuk perubahan dokumen atau entri SKP.
     *
     * @return array{doctor: ?object, error: ?JsonResponse}
     */
    public function resolveOperationalDoctorScope(string $id): array
    {
        $user = Auth::user();
        if (!$user || !\App\Support\Rbac::can(['btn.doctor_detail.doc_status', 'btn.doctor_detail.upload_doc', 'btn.portal.upload_doc'], $user)) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403)];
        }

        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Dokter tidak ditemukan.'], 404)];
        }

        if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return ['doctor' => null, 'error' => response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403)];
        }

        return ['doctor' => $doctor, 'error' => null];
    }

    /**
     * Periksa apakah dokumen bukti sudah disahkan/terverifikasi sehingga bersifat final.
     */
    public function isDocumentVerifiedLocked(object $doc): bool
    {
        if (!empty($doc->is_verified)) {
            return true;
        }
        if (!empty($doc->skp_entry_id)) {
            $entryStatus = strtoupper((string) (DB::table('skp_entries')->where('id', $doc->skp_entry_id)->value('status') ?? ''));
            if (in_array($entryStatus, ['DONE', 'VERIFIED'], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Periksa apakah entri kegiatan SKP sudah terverifikasi sehingga bersifat final.
     */
    public function isSkpEntryVerifiedLocked(object $entry): bool
    {
        return in_array(strtoupper((string) ($entry->status ?? '')), ['DONE', 'VERIFIED'], true);
    }

    /**
     * Perbarui metadata berkas bukti SKP (nama berkas, tautan G-Drive, ranah, & nilai SKP terkait).
     */
    public function updateDocument(Request $request, string $id, string $docId): JsonResponse
    {
        $scope = $this->resolveOperationalDoctorScope($id);
        if ($scope['error']) {
            return $scope['error'];
        }

        $doctorTier = $this->portfolioService->resolveDoctorRegulationTier($id);
        $maxCreditCap = max(160, (float) (SkpRegulationSetting::getActiveSettings($doctorTier)->target_total_credits ?: 160));
        $validated = $request->validate([
            'file_name' => 'required|string|max:255',
            'google_drive_url' => $this->googleDriveUrlRules(),
            'domain' => 'nullable|string|in:PEMBELAJARAN,PELAYANAN,PENGABDIAN',
            'credit_amount' => 'nullable|numeric|min:0|max:' . $maxCreditCap,
        ], [
            'google_drive_url.required' => 'Tautan Google Drive wajib diisi sesuai kebijakan Anti-Storage Bloat (RULES.md Bab 8).',
            'google_drive_url.url' => 'Format tautan Google Drive tidak valid.',
        ]);

        $user = Auth::user();
        $now = Carbon::now();
        $newFileName = trim($validated['file_name']);
        $newDriveUrl = rtrim(trim($validated['google_drive_url']), '/');
        $rawChecksum = hash('sha256', trim($validated['google_drive_url']));
        $normChecksum = hash('sha256', $newDriveUrl);

        $dupDriveExists = DB::table('doctor_documents')
            ->where('doctor_id', $id)
            ->where('id', '!=', $docId)
            ->whereNull('deleted_at')
            ->where(function ($q) use ($newDriveUrl, $rawChecksum, $normChecksum) {
                $q->where('google_drive_url', $newDriveUrl)
                    ->orWhere('sha256_checksum', $normChecksum)
                    ->orWhere('sha256_checksum', $rawChecksum);
            })
            ->exists();
        if ($dupDriveExists) {
            return response()->json([
                'success' => false,
                'message' => 'Tautan Google Drive ini sudah terpasang pada berkas lain milik dokter ini.',
            ], 422);
        }

        $submitNow = $request->boolean('submit_now');

        $doc = DB::transaction(function () use ($id, $docId, $validated, $newFileName, $newDriveUrl, $normChecksum, $now, $submitNow) {
            $lockedDoc = DB::table('doctor_documents')
                ->where('id', $docId)
                ->where('doctor_id', $id)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            if (!$lockedDoc) {
                abort(404, 'Dokumen tidak ditemukan.');
            }
            if ($this->isDocumentVerifiedLocked($lockedDoc)) {
                abort(422, 'Berkas yang sudah disahkan/terverifikasi bersifat final dan tidak dapat diedit atau dihapus.');
            }

            $docUpdate = [
                'file_name' => $newFileName,
                'google_drive_url' => $newDriveUrl,
                'sha256_checksum' => $normChecksum,
            ];
            if (!empty($validated['domain'])) {
                $docUpdate['document_type'] = 'SERTIFIKAT_' . $validated['domain'];
            }
            DB::table('doctor_documents')->where('id', $docId)->update($docUpdate);

            if ($lockedDoc->skp_entry_id) {
                $entryUpdate = ['updated_at' => $now];
                if (!empty($validated['domain'])) {
                    $catRow = DB::table('event_categories')->where('domain', $validated['domain'])->first();
                    $entryUpdate['domain'] = $validated['domain'];
                    if ($catRow) {
                        $entryUpdate['category_id'] = $catRow->id;
                    }
                }
                if (array_key_exists('credit_amount', $validated) && $validated['credit_amount'] !== null) {
                    $entryUpdate['credit_amount'] = round((float) $validated['credit_amount'], 2);
                }
                if ($submitNow) {
                    $entryUpdate['status'] = 'SUBMITTED';
                    $entryUpdate['rejection_reason'] = null;
                }
                DB::table('skp_entries')->where('id', $lockedDoc->skp_entry_id)->update($entryUpdate);
            }

            return $lockedDoc;
        });

        $recalc = $this->portfolioService->recalculateSkpState($id, $now);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'UPDATE_DOCTOR_DOCUMENT',
            'entity_name' => 'doctor_documents',
            'entity_id' => $docId,
            'old_values' => json_encode([
                'file_name' => $doc->file_name,
                'google_drive_url' => $doc->google_drive_url,
            ]),
            'new_values' => json_encode([
                'doctor_id' => $id,
                'file_name' => $newFileName,
                'google_drive_url' => $newDriveUrl,
                'total_credits' => $recalc['totalCredits'],
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berkas {$newFileName} berhasil diperbarui.",
            'data' => $recalc,
        ]);
    }

    /**
     * Hapus lunak (soft-delete) berkas bukti SKP dokter & hitung ulang akumulasi pending/total SKP.
     */
    public function deleteDocument(Request $request, string $id, string $docId): JsonResponse
    {
        $scope = $this->resolveOperationalDoctorScope($id);
        if ($scope['error']) {
            return $scope['error'];
        }

        $user = Auth::user();
        $now = Carbon::now();

        $doc = DB::transaction(function () use ($id, $docId, $now) {
            $lockedDoc = DB::table('doctor_documents')
                ->where('id', $docId)
                ->where('doctor_id', $id)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            if (!$lockedDoc) {
                abort(404, 'Dokumen tidak ditemukan.');
            }
            if ($this->isDocumentVerifiedLocked($lockedDoc)) {
                abort(422, 'Berkas yang sudah disahkan/terverifikasi bersifat final dan tidak dapat diedit atau dihapus.');
            }

            DB::table('doctor_documents')->where('id', $docId)->update([
                'deleted_at' => $now,
                'is_verified' => false,
            ]);

            if ($lockedDoc->skp_entry_id) {
                $remainingDocs = DB::table('doctor_documents')
                    ->where('skp_entry_id', $lockedDoc->skp_entry_id)
                    ->whereNull('deleted_at')
                    ->count();
                if ($remainingDocs === 0) {
                    $entry = DB::table('skp_entries')->where('id', $lockedDoc->skp_entry_id)->lockForUpdate()->first();
                    if ($entry && strtoupper((string) $entry->status) !== 'DONE') {
                        DB::table('skp_entries')->where('id', $lockedDoc->skp_entry_id)->update([
                            'status' => 'NOT_SUBMITTED',
                            'updated_at' => $now,
                        ]);
                    }
                }
            }

            return $lockedDoc;
        });

        $recalc = $this->portfolioService->recalculateSkpState($id, $now);

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'action' => 'DELETE_DOCTOR_DOCUMENT',
            'entity_name' => 'doctor_documents',
            'entity_id' => $docId,
            'old_values' => json_encode([
                'doctor_id' => $id,
                'file_name' => $doc->file_name,
                'google_drive_url' => $doc->google_drive_url,
            ]),
            'new_values' => json_encode([
                'deleted_at' => $now->toIso8601String(),
                'total_credits' => $recalc['totalCredits'],
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berkas {$doc->file_name} berhasil dihapus.",
            'data' => $recalc,
        ]);
    }

    /**
     * Unduh / tampilkan file sertifikat langsung yang tersimpan di private storage dengan kontrol RBAC & scope.
     */
    public function streamDocumentFile(Request $request, string $id, string $docId): BinaryFileResponse|JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }
        $doctor = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$doctor || !app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $doc = DB::table('doctor_documents')
            ->where('id', $docId)
            ->where('doctor_id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$doc || empty($doc->storage_path)) {
            return response()->json(['success' => false, 'message' => 'Berkas fisik tidak ditemukan.'], 404);
        }

        $disk = $doc->storage_disk ?: 'local';
        if (!Storage::disk($disk)->exists($doc->storage_path)) {
            return response()->json(['success' => false, 'message' => 'File tidak tersedia di penyimpanan.'], 404);
        }

        return response()->file(Storage::disk($disk)->path($doc->storage_path), [
            'Content-Type' => $doc->mime_type ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename((string) ($doc->file_name ?: 'dokumen.pdf')) . '"',
        ]);
    }
}
