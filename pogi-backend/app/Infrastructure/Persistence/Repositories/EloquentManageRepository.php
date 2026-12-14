<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Infrastructure\Security\NikCipher;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\DoctorSkpPeriod;
use App\Models\EventCategory;
use App\Models\Institution;
use App\Models\PogiBranch;
use App\Models\Province;
use App\Models\SkpEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EloquentManageRepository
{
    public const ROLE_DISPLAY_MAP = [
        'SUPER_ADMIN'  => 'Super Admin',
        'ADMIN_PUSAT'  => 'Admin Pusat',
        'ADMIN_POGI'   => 'Admin POGI',
        'ADMIN_CABANG' => 'Admin Cabang',
        'DOKTER'       => 'User/Dokter',
    ];

    public const ROLE_ENUM_MAP = [
        'Super Admin'  => 'SUPER_ADMIN',
        'Admin Pusat'  => 'ADMIN_PUSAT',
        'Admin POGI'   => 'ADMIN_POGI',
        'Admin Cabang' => 'ADMIN_CABANG',
        'User/Dokter'  => 'DOKTER',
    ];

    /**
     * Ambil seluruh data master untuk halaman Manage via Eloquent Models.
     */
    public function getAllMasterData(?User $actor = null): array
    {
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $actorScope = $actor ? $scopeService->resolveScope($actor) : \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL;
        $isNational = $actorScope === \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL;
        $ssrCap = max(50, (int) config('app.ssr_doctor_limit', 500));

        $picCounts = Doctor::query()
            ->when(!$isNational, fn ($q) => $scopeService->applyDoctorQueryScope($q, $actor, 'doctors'))
            ->select('assigned_pic_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('assigned_pic_id')
            ->groupBy('assigned_pic_id')
            ->pluck('total', 'assigned_pic_id');

        $auditCounts = AuditLog::query()
            ->select('user_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $users = $isNational
            ? User::query()
                ->leftJoin('pogi_branches', 'users.branch_id', '=', 'pogi_branches.id')
                ->select(
                    'users.id',
                    'users.full_name',
                    'users.full_name as name',
                    'users.email',
                    'users.phone_number',
                    'users.role',
                    'users.branch_id',
                    'users.is_active',
                    'users.account_status',
                    'users.email_verified_at',
                    'users.last_login_at',
                    'users.created_at',
                    'pogi_branches.branch_name'
                )
                ->orderBy('users.full_name')
                ->limit($ssrCap)
                ->get()
                ->map(function ($u) use ($picCounts, $auditCounts) {
                    $obj = (object) $u->toArray();
                    $obj->raw_role = $u->role;
                    $obj->display_role = self::ROLE_DISPLAY_MAP[$u->role] ?? $u->role;
                    $obj->role = $obj->display_role;
                    $obj->is_active = (bool) ($u->is_active ?? true);
                    $obj->account_status = strtoupper((string) ($u->account_status ?: ($obj->is_active ? 'ACTIVE' : 'INACTIVE')));
                    $obj->email_verified = !empty($u->email_verified_at);
                    $obj->last_login = $u->last_login_at ? Carbon::parse($u->last_login_at)->format('d M Y, H.i') . ' WIB' : 'Belum tercatat';
                    $obj->created = $u->created_at ? Carbon::parse($u->created_at)->format('d M Y') : '-';
                    $obj->assigned_doctors_count = (int) ($picCounts[$u->id] ?? 0);
                    $obj->audit_actions_count = (int) ($auditCounts[$u->id] ?? 0);
                    return $obj;
                })
            : collect();

        $branchesQuery = PogiBranch::query()
            ->leftJoin('provinces as prov', 'pogi_branches.province_id', '=', 'prov.id')
            ->select('pogi_branches.*', 'prov.name as province_name')
            ->withCount(['doctors as doctor_count', 'institutions as institutions_count'])
            ->orderBy('branch_name');
        if (!$isNational) {
            $scopeService->applyBranchColumnScope($branchesQuery, $actor, 'pogi_branches.id');
        }
        $branches = $branchesQuery->get();

        $scopedDoctorQuery = Doctor::query();
        if (!$isNational) {
            $scopeService->applyDoctorQueryScope($scopedDoctorQuery, $actor, 'doctors');
        }

        $scopedInstitutionQuery = Institution::query();
        if (!$isNational) {
            if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                if (empty($actor?->branch_id)) {
                    $scopedInstitutionQuery->whereRaw('1 = 0');
                } else {
                    $scopedInstitutionQuery->where('branch_id', $actor->branch_id);
                }
            } else {
                $scopedInstitutionQuery->whereRaw('1 = 0');
            }
        }

        $masterCounts = [
            'user' => $isNational ? User::count() : 0,
            'doctor' => (clone $scopedDoctorQuery)->count(),
            'institution' => (clone $scopedInstitutionQuery)->count(),
            'branch' => $branches->count(),
            'category' => EventCategory::count(),
            'event' => SkpEvent::count(),
        ];

        $regSettings = \App\Models\SkpRegulationSetting::getActiveSettings();
        $doctors = (clone $scopedDoctorQuery)
            ->with(['province', 'branch', 'institution', 'activeSkpPeriod', 'assignedPic'])
            ->orderBy('full_name')
            ->limit($ssrCap)
            ->get()
            ->map(function (Doctor $doc) use ($regSettings) {
                $period = $doc->activeSkpPeriod;
                $targetTotal = (float) ($period->target_total_credits ?? $regSettings->target_total_credits ?? 160);
                $achievedTotal = (float) ($period->achieved_total_credits ?? 0);
                $achievedPel = (float) ($period->achieved_pelayanan_credits ?? 0);
                $achievedPeng = (float) ($period->achieved_pengabdian_credits ?? 0);
                $achievedPemb = (float) ($period->achieved_pembelajaran_credits ?? 0);
                $targetPel = (float) ($period->target_pelayanan_credits ?? $regSettings->target_pelayanan_credits ?? 96);
                $targetPeng = (float) ($period->target_pengabdian_credits ?? $regSettings->target_pengabdian_credits ?? 3.2);
                $targetPemb = (float) ($period->target_pembelajaran_credits ?? $regSettings->target_pembelajaran_credits ?? 32);
                $nameParts = explode(' ', trim($doc->full_name));
                $initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

                return (object) [
                    'id' => $doc->id,
                    'npa_pogi' => $doc->npa_pogi,
                    'pogiId' => $doc->npa_pogi,
                    'name' => $doc->full_name,
                    'specialization_title' => $doc->specialization_title,
                    'birth_place' => $doc->birth_place ?? null,
                    'birth_date' => !empty($doc->birth_date) ? Carbon::parse($doc->birth_date)->format('Y-m-d') : null,
                    'address' => $doc->address ?? null,
                    'nik' => ($doc->nik_hash ? ('3171' . substr($doc->nik_hash, 0, 8) . '0001') : '3171xxxxxxxx0001'),
                    'str_number' => $doc->str_number,
                    'sip_number' => $doc->sip_number,
                    'sip_expiry_date' => $doc->sip_expiry_date,
                    'email' => $doc->email,
                    'phone' => $doc->whatsapp_number,
                    'plataran_sehat_username' => $doc->plataran_sehat_username,
                    'plataran_sehat_password' => $doc->plataran_sehat_pass_encrypted ?? '',
                    'period_start' => $period?->start_date ? Carbon::parse($period->start_date)->format('Y-m-d') : '2026-01-01',
                    'period_end' => $period?->end_date ? Carbon::parse($period->end_date)->format('Y-m-d') : '2030-12-31',
                    'is_active' => (bool) ($doc->is_active ?? true),
                    'status' => ($doc->is_active ?? true) ? 'Active' : 'Non-Active',
                    'raw_status' => ($doc->is_active ?? true) ? 'ACTIVE' : 'INACTIVE',
                    'compliance_status' => $doc->status === 'COMPLETE' ? 'Complete' : 'Incomplete',
                    'assigned_pic_id' => $doc->assigned_pic_id,
                    'assigned_to' => $doc->assignedPic?->full_name,
                    'assigned_pic_name' => $doc->assignedPic?->full_name,
                    'province_id' => $doc->province_id,
                    'province' => $doc->province?->name ?? '-',
                    'branch_id' => $doc->branch_id,
                    'branch' => $doc->branch?->branch_name,
                    'primary_institution_id' => $doc->primary_institution_id,
                    'institution' => $doc->institution?->name,
                    'hospital' => $doc->institution?->name,
                    'target_credits' => $targetTotal,
                    'total5YearAchieved' => $achievedTotal,
                    'qAchieved' => $achievedTotal,
                    'qTarget' => 8.0,
                    'skpDisplay' => "{$achievedTotal} / {$targetTotal}",
                    'pelayanan' => ['achieved' => $achievedPel, 'target' => $targetPel],
                    'pengabdian' => ['achieved' => $achievedPeng, 'target' => $targetPeng],
                    'pembelajaran' => ['achieved' => $achievedPemb, 'target' => $targetPemb],
                    'fleksibilitas' => ['achieved' => 0, 'target' => 0],
                    'pelayananCredits' => $achievedPel,
                    'pengabdianCredits' => $achievedPeng,
                    'pembelajaranCredits' => $achievedPemb,
                    'pendingCredits' => 0,
                    'avatar' => $initials,
                    'initials' => $initials,
                    'lastActivity' => ($doc->updated_at ?? $doc->created_at) ? Carbon::parse($doc->updated_at ?? $doc->created_at)->format('d M Y, H.i') . ' WIB' : '-',
                ];
            });

        $provinces = Province::query()->orderBy('name')->get();

        $institutions = (clone $scopedInstitutionQuery)
            ->with('province')
            ->withCount('doctors as doctorsCount')
            ->orderBy('name')
            ->limit($ssrCap)
            ->get()
            ->map(function (Institution $inst) {
                $lastTimestamp = $inst->updated_at ?? $inst->created_at;
                $formattedTime = $lastTimestamp ? Carbon::parse($lastTimestamp)->format('d M Y, H.i') . ' WIB' : '-';
                $isActive = $inst->is_active !== null ? (bool) $inst->is_active : ($inst->status !== 'INACTIVE' && $inst->status !== 'Nonaktif');
                $statusLabel = $isActive ? 'Aktif' : 'Nonaktif';
                return (object) [
                    'id' => $inst->id,
                    'province_id' => $inst->province_id,
                    'code' => $inst->code,
                    'name' => $inst->name,
                    'institution_type' => $inst->institution_type,
                    'hospital_class' => $inst->hospital_class,
                    'address' => $inst->address,
                    'city' => $inst->city,
                    'province_name' => $inst->province?->name,
                    'province' => $inst->province?->name,
                    'doctorsCount' => (int) ($inst->doctors_count ?? $inst->doctorsCount ?? 0),
                    'type' => $inst->institution_type ?: 'RS Jejaring',
                    'is_active' => $isActive,
                    'status' => $statusLabel,
                    'updated_at' => $inst->updated_at?->toISOString() ?? $inst->created_at?->toISOString(),
                    'lastActivity' => $formattedTime,
                ];
            });

        $defaultTypes = ['RSUD', 'RSUP', 'RS Swasta', 'RS Jejaring', 'Klinik Utama', 'Klinik Pratama', 'Puskesmas'];
        $dbTypes = Institution::query()
            ->whereNotNull('institution_type')
            ->where('institution_type', '!=', '')
            ->distinct()
            ->pluck('institution_type')
            ->toArray();
        $institutionTypes = array_values(array_unique(array_filter(array_merge($defaultTypes, $dbTypes))));
        sort($institutionTypes);

        $categories = EventCategory::query()
            ->orderBy('name')
            ->get()
            ->map(function (EventCategory $cat) {
                return (object) [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'domain' => $cat->domain,
                    'default_credit_value' => $cat->default_credit_value,
                    'description' => $cat->description,
                    'type' => $cat->domain ?? 'Pembelajaran',
                    'standardSkp' => ($cat->default_credit_value ?? 2) . ' SKP',
                    'status' => ($cat->is_active ?? true) ? 'ACTIVE' : 'INACTIVE',
                ];
            });

        $eventCompletions = DB::table('skp_entries')
            ->select('event_id', DB::raw('COUNT(DISTINCT doctor_id) as done_count'))
            ->whereNotNull('event_id')
            ->groupBy('event_id')
            ->pluck('done_count', 'event_id');

        $events = SkpEvent::query()
            ->with('category')
            ->orderBy('event_date', 'desc')
            ->limit($ssrCap)
            ->get()
            ->map(function (SkpEvent $e) use ($eventCompletions) {
                $doneCount = (int) ($eventCompletions[$e->id] ?? 0);
                $now = Carbon::now();
                $today = $now->copy()->startOfDay();
                $regStart = $e->registration_start_date ?? null;
                $effectiveEnd = ($e->registration_end_date ?? null) ?: $e->event_date;
                $eventTimeShort = !empty($e->event_time) ? substr((string) $e->event_time, 0, 5) : '';
                $cutoffAt = !empty($effectiveEnd)
                    ? Carbon::parse($effectiveEnd . ' ' . (!empty($e->event_time) ? $e->event_time : '00:00:00'))
                    : null;
                if (!($e->is_active ?? true)) {
                    $statusLabel = 'Nonaktif';
                } elseif (!empty($regStart) && Carbon::parse($regStart)->startOfDay()->gt($today)) {
                    $statusLabel = 'Belum Dibuka';
                } elseif ($cutoffAt && $now->gte($cutoffAt)) {
                    $statusLabel = 'Berakhir';
                } else {
                    $statusLabel = 'Dibuka';
                }
                return (object) [
                    'id' => $e->id,
                    'category_id' => $e->category_id,
                    'name' => $e->title,
                    'title' => $e->title,
                    'date' => $e->event_date,
                    'event_time' => $eventTimeShort,
                    'registration_start_date' => $e->registration_start_date ?? null,
                    'registration_end_date' => $e->registration_end_date ?? null,
                    'is_active' => (bool) ($e->is_active ?? true),
                    'credits' => $e->credit_value,
                    'creditsDisplay' => (string) $e->credit_value,
                    'organizer' => $e->organizer,
                    'kemenkes_accreditation_number' => $e->kemenkes_accreditation_number,
                    'plataran_sehat_course_id' => $e->plataran_sehat_course_id,
                    'category_name' => $e->category?->name,
                    'category' => $e->category?->name,
                    'type' => $e->category?->domain ?? 'Pembelajaran',
                    'doctors' => "{$doneCount} selesai",
                    'doctorsCompleted' => $doneCount,
                    'status' => $statusLabel,
                ];
            });

        $adminPogiList = User::where('role', 'ADMIN_POGI')
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();

        $skpSettings = \App\Models\SkpRegulationSetting::getActiveSettings();

        return compact('users', 'branches', 'doctors', 'provinces', 'institutions', 'categories', 'events', 'institutionTypes', 'adminPogiList', 'skpSettings', 'masterCounts', 'ssrCap');
    }

    public function createEntity(string $entityType, array $v, ?string $actorId): array
    {
        $now = Carbon::now();
        $item = null;

        if ($entityType === 'doctor') {
            $provQuery = Province::query();
            if (strlen((string) $v['province']) <= 10) {
                $provQuery->where('id', $v['province'])->orWhere('name', 'like', '%' . $v['province'] . '%');
            } else {
                $provQuery->where('name', 'like', '%' . $v['province'] . '%');
            }
            $provinceRow = $provQuery->first() ?? Province::first();

            $branchId = !empty($v['branch_id']) && Str::isUuid((string) $v['branch_id']) ? (string) $v['branch_id'] : null;
            $branchRow = $branchId
                ? PogiBranch::find($branchId)
                : ($provinceRow ? PogiBranch::where('province_id', $provinceRow->id)->first() : null);
            $branchRow = $branchRow ?? PogiBranch::first();

            $instId = !empty($v['institution_id']) && Str::isUuid((string) $v['institution_id']) ? (string) $v['institution_id'] : null;
            $instRow = $instId
                ? Institution::find($instId)
                : (!empty($v['institution']) ? Institution::where('name', 'like', '%' . $v['institution'] . '%')->first() : null);

            $tierCode = !empty($v['regulation_tier_code']) ? strtoupper(trim((string) $v['regulation_tier_code'])) : 'SP_OG';
            $reg = \App\Models\SkpRegulationSetting::getActiveSettings($tierCode);
            $cycleYears = max(1, (int) ($reg->cycle_years ?? 5));

            $npa = !empty($v['npa_pogi']) ? trim($v['npa_pogi']) : ('#POGI-' . $now->year . '-' . rand(2000, 9999));
            $provName = $provinceRow->name ?? $v['province'];
            $strNo = !empty($v['str_number']) ? trim($v['str_number']) : ('31.1.2.' . rand(100, 999) . '.1.26');
            $sipNo = !empty($v['sip_number']) ? trim($v['sip_number']) : ('446/' . rand(100, 999) . '/SIP/' . $now->year);
            $sipExpiry = !empty($v['sip_expiry_date']) ? Carbon::parse($v['sip_expiry_date'])->toDateString() : $now->copy()->addYears($cycleYears)->toDateString();
            $specTitle = !empty($v['specialization_title']) ? trim($v['specialization_title']) : 'Sp.OG';
            $docEmail = !empty($v['email']) ? strtolower(trim($v['email'])) : (Str::slug($v['name'], '.') . '@pogi-member.id');
            $docPhone = !empty($v['phone']) ? trim($v['phone']) : '+6281200000000';
            if (str_starts_with($docPhone, '0')) {
                $docPhone = '+62' . substr($docPhone, 1);
            } elseif (!str_starts_with($docPhone, '+')) {
                $docPhone = '+62' . $docPhone;
            }
            $rawStatus = !empty($v['status']) ? $v['status'] : 'ACTIVE';
            $isActive = array_key_exists('is_active', $v)
                ? (bool) $v['is_active']
                : !in_array(strtoupper(trim((string)$rawStatus)), ['INACTIVE', 'NON-ACTIVE', 'NONAKTIF', '0', 'FALSE'], true);
            $rawNik = (string) (!empty($v['nik']) ? $v['nik'] : $npa);

            $plataranUser = !empty($v['plataran_sehat_username']) ? trim($v['plataran_sehat_username']) : null;
            $plataranPass = !empty($v['plataran_sehat_password']) ? trim($v['plataran_sehat_password']) : null;

            $rawPic = !empty($v['assigned_pic_id']) ? $v['assigned_pic_id'] : (!empty($v['assigned_to']) ? $v['assigned_to'] : null);
            $picUser = null;
            $assignedPicId = null;
            if ($rawPic) {
                if (Str::isUuid((string) $rawPic)) {
                    $picUser = User::find($rawPic);
                } else {
                    $cleanPic = trim(str_ireplace(['(Admin POGI)', 'Admin POGI'], '', (string) $rawPic));
                    $picUser = User::where('full_name', 'like', '%' . $cleanPic . '%')
                        ->orWhere('email', 'like', '%' . $cleanPic . '%')
                        ->first();
                }
                $assignedPicId = $picUser?->id;
            }

            $docData = [
                'id' => (string) Str::uuid(),
                'npa_pogi' => $npa,
                'nik_encrypted' => NikCipher::encrypt($rawNik),
                'nik_hash' => NikCipher::hash($rawNik),
                'str_number' => $strNo,
                'sip_number' => $sipNo,
                'sip_expiry_date' => $sipExpiry,
                'full_name' => $v['name'],
                'specialization_title' => $specTitle,
                'email' => $docEmail,
                'whatsapp_number' => $docPhone,
                'province_id' => $provinceRow?->id,
                'branch_id' => $branchRow?->id,
                'primary_institution_id' => $instRow?->id,
                'assigned_pic_id' => $assignedPicId,
                'plataran_sehat_username' => $plataranUser,
                'plataran_sehat_pass_encrypted' => $plataranPass,
                'status' => 'INCOMPLETE',
            ];
            if (\App\Support\SchemaColumnCache::has('doctors', 'birth_place')) {
                $docData['birth_place'] = !empty($v['birth_place']) ? trim((string) $v['birth_place']) : null;
            }
            if (\App\Support\SchemaColumnCache::has('doctors', 'birth_date')) {
                $docData['birth_date'] = !empty($v['birth_date']) ? Carbon::parse($v['birth_date'])->toDateString() : null;
            }
            if (\App\Support\SchemaColumnCache::has('doctors', 'address')) {
                $docData['address'] = !empty($v['address']) ? trim((string) $v['address']) : null;
            }
            if (\App\Support\SchemaColumnCache::has('doctors', 'is_active')) {
                $docData['is_active'] = $isActive;
            }
            if (\App\Support\SchemaColumnCache::has('doctors', 'regulation_tier_code')) {
                $docData['regulation_tier_code'] = $tierCode;
            }
            $doc = Doctor::create($docData);

            $cleanDate = function($val) {
                if (!$val) return null;
                return str_ireplace(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'], ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], (string) $val);
            };

            try {
                $pStart = !empty($v['period_start']) ? Carbon::parse($cleanDate($v['period_start']))->toDateString() : $now->copy()->startOfYear()->toDateString();
            } catch (\Throwable $e) {
                $pStart = $now->copy()->startOfYear()->toDateString();
            }
            try {
                $pEnd = !empty($v['period_end']) ? Carbon::parse($cleanDate($v['period_end']))->toDateString() : $now->copy()->addYears($cycleYears)->endOfYear()->toDateString();
            } catch (\Throwable $e) {
                $pEnd = $now->copy()->addYears($cycleYears)->endOfYear()->toDateString();
            }

            DoctorSkpPeriod::create([
                'id' => (string) Str::uuid(),
                'doctor_id' => $doc->id,
                'cycle_number' => 1,
                'start_date' => $pStart,
                'end_date' => $pEnd,
                'target_total_credits' => (float) $reg->target_total_credits,
                'target_pembelajaran_credits' => (float) $reg->target_pembelajaran_credits,
                'target_pelayanan_credits' => (float) $reg->target_pelayanan_credits,
                'target_pengabdian_credits' => (float) $reg->target_pengabdian_credits,
                'target_flexibility_credits' => 0.00,
                'achieved_total_credits' => 0,
                'achieved_pelayanan_credits' => 0,
                'achieved_pengabdian_credits' => 0,
                'achieved_pembelajaran_credits' => 0,
                'is_active' => true,
                'is_completed' => false,
            ]);

            $item = [
                'id' => $doc->id,
                'name' => $v['name'],
                'specialization_title' => $specTitle,
                'birth_place' => $doc->birth_place ?? null,
                'birth_date' => !empty($doc->birth_date) ? Carbon::parse($doc->birth_date)->format('Y-m-d') : null,
                'address' => $doc->address ?? null,
                'npa_pogi' => $npa,
                'nik' => !empty($v['nik']) ? (strlen($v['nik']) >= 8 ? substr($v['nik'], 0, 4) . 'xxxxxxxx' . substr($v['nik'], -4) : $v['nik']) : '-',
                'pogiId' => $npa,
                'str_number' => $strNo,
                'sip_number' => $sipNo,
                'sip_expiry_date' => $sipExpiry,
                'email' => $docEmail,
                'province_id' => $provinceRow?->id,
                'province' => $provName,
                'branch_id' => $branchRow?->id,
                'branch' => $branchRow?->branch_name,
                'primary_institution_id' => $instRow?->id,
                'institution' => $instRow->name ?? (!empty($v['institution']) ? $v['institution'] : '-'),
                'hospital' => $instRow->name ?? (!empty($v['institution']) ? $v['institution'] : '-'),
                'assigned_pic_id' => $assignedPicId,
                'assigned_to' => $picUser?->full_name,
                'assigned_pic_name' => $picUser?->full_name,
                'phone' => $docPhone,
                'plataran_sehat_username' => $plataranUser,
                'plataran_sehat_password' => $plataranPass ?? '',
                'period_start' => $pStart,
                'period_end' => $pEnd,
                'qTarget' => 8.0,
                'qAchieved' => 0,
                'skpDisplay' => '0 / 160',
                'total5YearAchieved' => 0,
                'is_active' => $isActive,
                'status' => $isActive ? 'Active' : 'Non-Active',
                'raw_status' => $isActive ? 'ACTIVE' : 'INACTIVE',
                'compliance_status' => 'Incomplete',
            ];
        } elseif ($entityType === 'institution') {
            $provinceRow = Province::where('id', $v['province'])->orWhere('name', 'like', '%' . $v['province'] . '%')->first()
                ?? Province::first();
            $instType = !empty($v['institution_type']) ? $v['institution_type'] : 'RS Jejaring';
            $instAddr = !empty($v['address']) ? $v['address'] : (($provinceRow->name ?? $v['province']) . ' - ' . $instType);

            $rawSt = !empty($v['status']) ? strtoupper(trim($v['status'])) : 'ACTIVE';
            $isActive = array_key_exists('is_active', $v) ? (bool) $v['is_active'] : ($rawSt === 'ACTIVE' || $rawSt === 'AKTIF');
            $stVal = $isActive ? 'ACTIVE' : 'INACTIVE';

            $branchRow = !empty($v['branch_id'])
                ? PogiBranch::find($v['branch_id'])
                : ($provinceRow ? PogiBranch::where('province_id', $provinceRow->id)->first() : null);
            $instPayload = [
                'id' => (string) Str::uuid(),
                'code' => !empty($v['code']) ? trim($v['code']) : null,
                'name' => $v['name'],
                'province_id' => $provinceRow?->id,
                'institution_type' => $instType,
                'hospital_class' => !empty($v['hospital_class']) ? $v['hospital_class'] : null,
                'city' => !empty($v['city']) ? trim($v['city']) : null,
                'address' => $instAddr,
            ];
            if (\App\Support\SchemaColumnCache::has('institutions', 'branch_id')) {
                $instPayload['branch_id'] = $branchRow?->id;
            }
            if (\App\Support\SchemaColumnCache::has('institutions', 'is_active')) {
                $instPayload['is_active'] = $isActive;
            }
            if (\App\Support\SchemaColumnCache::has('institutions', 'status')) {
                $instPayload['status'] = $stVal;
            }
            $inst = Institution::create($instPayload);

            $item = [
                'id' => $inst->id,
                'code' => $inst->code,
                'name' => $inst->name,
                'doctorsCount' => 0,
                'province_id' => $provinceRow?->id,
                'province' => $provinceRow->name ?? $v['province'],
                'city' => $inst->city,
                'address' => $instAddr,
                'institution_type' => $instType,
                'hospital_class' => $inst->hospital_class,
                'type' => $instType,
                'is_active' => $isActive,
                'status' => $isActive ? 'Aktif' : 'Nonaktif',
                'updated_at' => $inst->updated_at?->toISOString() ?? $now->toISOString(),
                'lastActivity' => $now->format('d M Y, H.i') . ' WIB',
            ];
        } elseif ($entityType === 'branch') {
            $provQuery = Province::query();
            if (!empty($v['province_id'])) {
                $provQuery->where('id', $v['province_id']);
            } elseif (!empty($v['province'])) {
                $provQuery->where('id', $v['province'])->orWhere('name', 'like', '%' . $v['province'] . '%');
            }
            $provinceRow = $provQuery->first() ?? Province::first();

            $branchCode = strtoupper(trim((string) $v['branch_code']));
            if (PogiBranch::where('branch_code', $branchCode)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'branch_code' => ['Kode cabang sudah digunakan oleh cabang POGI lain.'],
                ]);
            }

            $branchPayload = [
                'id' => (string) Str::uuid(),
                'province_id' => $provinceRow?->id ?? '31',
                'branch_code' => $branchCode,
                'branch_name' => trim((string) $v['branch_name']),
                'secretariat_address' => !empty($v['secretariat_address']) ? trim((string) $v['secretariat_address']) : null,
                'contact_email' => !empty($v['contact_email']) ? trim((string) $v['contact_email']) : null,
                'contact_phone' => !empty($v['contact_phone']) ? trim((string) $v['contact_phone']) : null,
            ];
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'chair_name')) {
                $branchPayload['chair_name'] = !empty($v['chair_name']) ? trim((string) $v['chair_name']) : null;
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'chair_title')) {
                $branchPayload['chair_title'] = !empty($v['chair_title']) ? trim((string) $v['chair_title']) : ('Ketua ' . $branchPayload['branch_name']);
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'latitude')) {
                $branchPayload['latitude'] = isset($v['latitude']) && $v['latitude'] !== '' ? (float) $v['latitude'] : null;
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'longitude')) {
                $branchPayload['longitude'] = isset($v['longitude']) && $v['longitude'] !== '' ? (float) $v['longitude'] : null;
            }

            $branch = PogiBranch::create($branchPayload);
            $item = [
                'id' => $branch->id,
                'branch_code' => $branch->branch_code,
                'branch_name' => $branch->branch_name,
                'province_id' => $branch->province_id,
                'province_name' => $provinceRow?->name ?? '-',
                'chair_name' => $branch->chair_name ?? null,
                'chair_title' => $branch->chair_title ?? null,
                'secretariat_address' => $branch->secretariat_address,
                'contact_email' => $branch->contact_email,
                'contact_phone' => $branch->contact_phone,
                'latitude' => $branch->latitude ?? null,
                'longitude' => $branch->longitude ?? null,
                'doctor_count' => 0,
                'institutions_count' => 0,
            ];
        } elseif ($entityType === 'event') {
            $domain = strtoupper((string) ($v['type'] ?? 'PEMBELAJARAN'));
            $catRow = !empty($v['category_id'])
                ? EventCategory::find($v['category_id'])
                : (!empty($v['category'])
                    ? EventCategory::where('name', 'like', '%' . $v['category'] . '%')->first()
                    : EventCategory::where('domain', $domain)->first());
            $catRow = $catRow ?? EventCategory::first();

            $eventDate = $now->toDateString();
            if (!empty($v['date'])) {
                try { $eventDate = Carbon::parse($v['date'])->toDateString(); } catch (\Throwable $e) {}
            }
            $regStartDate = null;
            if (!empty($v['registration_start_date'])) {
                try { $regStartDate = Carbon::parse($v['registration_start_date'])->toDateString(); } catch (\Throwable $e) {}
            }
            $regEndDate = null;
            if (!empty($v['registration_end_date'])) {
                try { $regEndDate = Carbon::parse($v['registration_end_date'])->toDateString(); } catch (\Throwable $e) {}
            }
            // Fallback otomatis jika impor event tidak menyertakan rentang pendaftaran agar tetap tampil di /events & /portal/deficits
            if (!$regStartDate) {
                $todayStr = $now->toDateString();
                $regStartDate = ($eventDate < $todayStr) ? $eventDate : $todayStr;
            }
            if (!$regEndDate) {
                $regEndDate = ($eventDate >= $regStartDate) ? $eventDate : $regStartDate;
            }
            $eventTimeRaw = !empty($v['event_time']) ? trim((string) $v['event_time']) : null;
            $eventTimeNorm = $eventTimeRaw ? (strlen($eventTimeRaw) === 5 ? $eventTimeRaw . ':00' : $eventTimeRaw) : null;
            $eventTimeShort = $eventTimeNorm ? substr($eventTimeNorm, 0, 5) : '';
            $organizer = !empty($v['organizer']) ? trim($v['organizer']) : 'PP POGI';

            $createPayload = [
                'id' => (string) Str::uuid(),
                'category_id' => $catRow?->id,
                'title' => $v['name'],
                'event_date' => $eventDate,
                'credit_value' => (float) $v['credits'],
                'organizer' => $organizer,
                'kemenkes_accreditation_number' => !empty($v['kemenkes_accreditation_number']) ? trim($v['kemenkes_accreditation_number']) : null,
                'plataran_sehat_course_id' => !empty($v['plataran_sehat_course_id']) ? trim($v['plataran_sehat_course_id']) : null,
            ];
            if (\App\Support\SchemaColumnCache::has('skp_events', 'event_time')) {
                $createPayload['event_time'] = $eventTimeNorm;
            }
            if (\App\Support\SchemaColumnCache::has('skp_events', 'registration_start_date')) {
                $createPayload['registration_start_date'] = $regStartDate;
            }
            $isActiveEv = array_key_exists('is_active', $v)
                ? (bool) $v['is_active']
                : (!array_key_exists('status', $v) || !in_array(strtoupper(trim((string) $v['status'])), ['INACTIVE', 'DITUTUP', 'CLOSED', '0', 'FALSE'], true));
            if (\App\Support\SchemaColumnCache::has('skp_events', 'registration_end_date')) {
                $createPayload['registration_end_date'] = $regEndDate;
            }
            if (\App\Support\SchemaColumnCache::has('skp_events', 'is_active')) {
                $createPayload['is_active'] = $isActiveEv;
            }
            $ev = SkpEvent::create($createPayload);

            $resolvedDomain = $catRow->domain ?? $domain;
            $item = [
                'id' => $ev->id,
                'category_id' => $catRow?->id,
                'name' => $ev->title,
                'title' => $ev->title,
                'organizer' => $organizer,
                'category' => $catRow->name ?? (!empty($v['category']) ? $v['category'] : 'Simposium Ilmiah'),
                'date' => $eventDate,
                'event_time' => $eventTimeShort,
                'registration_start_date' => $regStartDate,
                'registration_end_date' => $regEndDate,
                'is_active' => $isActiveEv,
                'type' => ucfirst(strtolower($resolvedDomain)),
                'credits' => (float) $v['credits'],
                'creditsDisplay' => (string) $v['credits'],
                'kemenkes_accreditation_number' => $ev->kemenkes_accreditation_number,
                'plataran_sehat_course_id' => $ev->plataran_sehat_course_id,
                'doctors' => '0 selesai',
                'doctorsCompleted' => 0,
                'status' => $isActiveEv ? 'Dibuka' : 'Ditutup',
            ];
        } elseif ($entityType === 'category') {
            $domain = strtoupper($v['type']);
            $defCred = isset($v['default_credit_value']) && $v['default_credit_value'] !== '' ? (float) $v['default_credit_value'] : 2.0;
            $catIsActive = array_key_exists('is_active', $v)
                ? (bool) $v['is_active']
                : (strtoupper(trim((string) ($v['status'] ?? 'ACTIVE'))) !== 'INACTIVE');

            $catCreatePayload = [
                'id' => (string) Str::uuid(),
                'name' => $v['name'],
                'domain' => $domain,
                'default_credit_value' => $defCred,
                'description' => !empty($v['description']) ? trim($v['description']) : null,
            ];
            if (\App\Support\SchemaColumnCache::has('event_categories', 'is_active')) {
                $catCreatePayload['is_active'] = $catIsActive;
            }
            $cat = EventCategory::create($catCreatePayload);

            $item = [
                'id' => $cat->id,
                'name' => $cat->name,
                'domain' => $domain,
                'type' => ucfirst(strtolower($domain)),
                'default_credit_value' => $defCred,
                'standardSkp' => $defCred . ' SKP',
                'description' => $cat->description,
                'status' => $catIsActive ? 'ACTIVE' : 'INACTIVE',
            ];
        } elseif ($entityType === 'user') {
            $dbRole = self::ROLE_ENUM_MAP[$v['role']] ?? strtoupper(str_replace(' ', '_', $v['role']));
            $accStatus = strtoupper((string) ($v['account_status'] ?? 'ACTIVE'));
            $branchRow = !empty($v['branch_id']) ? PogiBranch::find($v['branch_id']) : null;

            $usr = User::create([
                'id' => (string) Str::uuid(),
                'full_name' => $v['name'],
                'email' => strtolower(trim($v['email'])),
                'phone_number' => !empty($v['phone_number']) ? trim($v['phone_number']) : null,
                'role' => $dbRole,
                'branch_id' => $branchRow?->id,
                'password_hash' => Hash::make($v['password']),
                'is_active' => $accStatus === 'ACTIVE',
                'account_status' => $accStatus,
            ]);

            $item = [
                'id' => $usr->id,
                'name' => $usr->full_name,
                'email' => $usr->email,
                'phone_number' => $usr->phone_number,
                'role' => $v['role'],
                'raw_role' => $dbRole,
                'branch_id' => $branchRow?->id,
                'branch_name' => $branchRow?->branch_name,
                'is_active' => $accStatus === 'ACTIVE',
                'account_status' => $accStatus,
                'created' => $now->format('d M Y'),
            ];
        }

        $auditItemName = $item['name'] ?? $item['branch_name'] ?? $item['id'] ?? $entityType;
        $this->recordAudit($actorId, 'CREATE_' . strtoupper($entityType), $entityType, $item['id'], "Menambahkan master {$entityType}: {$auditItemName}");
        return $item;
    }

    public function updateUserStatus(string $id, array $v, ?string $actorId): ?string
    {
        $target = User::find($id);
        if (!$target) {
            return null;
        }

        $accStatus = strtoupper($v['account_status']);
        $updateData = [
            'account_status' => $accStatus,
            'is_active' => $accStatus === 'ACTIVE',
        ];
        if ($accStatus !== 'ACTIVE') {
            $updateData['remember_token'] = null;
        }
        if (!empty($v['name'])) $updateData['full_name'] = $v['name'];
        if (!empty($v['email'])) $updateData['email'] = strtolower(trim($v['email']));
        if (!empty($v['role'])) {
            $updateData['role'] = self::ROLE_ENUM_MAP[$v['role']] ?? strtoupper(str_replace(' ', '_', $v['role']));
        }

        User::where('id', $id)->update($updateData);
        $this->recordAudit($actorId, 'UPDATE_USER_STATUS', 'users', $id, "Status akun {$target->full_name} diubah ke {$accStatus}");

        return $accStatus;
    }

    public function updateEntity(string $type, string $id, array $v, ?string $actorId): void
    {
        $label = $id;

        if ($type === 'doctor') {
            $provQuery = Province::query();
            if (strlen((string) $v['province']) <= 10) {
                $provQuery->where('id', $v['province'])->orWhere('name', 'like', '%' . $v['province'] . '%');
            } else {
                $provQuery->where('name', 'like', '%' . $v['province'] . '%');
            }
            $prov = $provQuery->first();

            $branchId = !empty($v['branch_id']) && Str::isUuid((string) $v['branch_id']) ? (string) $v['branch_id'] : null;
            if (!empty($v['_preserve_branch'])) {
                $branch = $branchId ? PogiBranch::find($branchId) : null;
            } else {
                $branch = $branchId
                    ? PogiBranch::find($branchId)
                    : ($prov ? PogiBranch::where('province_id', $prov->id)->first() : null);
            }

            $instId = !empty($v['institution_id']) && Str::isUuid((string) $v['institution_id']) ? (string) $v['institution_id'] : null;
            $inst = $instId
                ? Institution::find($instId)
                : (!empty($v['institution']) ? Institution::where('name', 'like', '%' . $v['institution'] . '%')->first() : null);

            $upd = ['full_name' => $v['name']];
            if (!empty($v['specialization_title'])) $upd['specialization_title'] = trim($v['specialization_title']);
            if (array_key_exists('birth_place', $v) && \App\Support\SchemaColumnCache::has('doctors', 'birth_place')) {
                $upd['birth_place'] = !empty($v['birth_place']) ? trim((string) $v['birth_place']) : null;
            }
            if (array_key_exists('birth_date', $v) && \App\Support\SchemaColumnCache::has('doctors', 'birth_date')) {
                $upd['birth_date'] = !empty($v['birth_date']) ? Carbon::parse($v['birth_date'])->toDateString() : null;
            }
            if (array_key_exists('address', $v) && \App\Support\SchemaColumnCache::has('doctors', 'address')) {
                $upd['address'] = !empty($v['address']) ? trim((string) $v['address']) : null;
            }
            if (!empty($v['npa_pogi'])) $upd['npa_pogi'] = trim($v['npa_pogi']);
            if (!empty($v['str_number'])) $upd['str_number'] = trim($v['str_number']);
            if (array_key_exists('sip_number', $v)) $upd['sip_number'] = !empty($v['sip_number']) ? trim($v['sip_number']) : null;
            if (!empty($v['sip_expiry_date'])) $upd['sip_expiry_date'] = Carbon::parse($v['sip_expiry_date'])->toDateString();
            if (array_key_exists('email', $v)) $upd['email'] = !empty($v['email']) ? strtolower(trim($v['email'])) : null;
            if (!empty($v['phone'])) {
                $ph = trim($v['phone']);
                if (str_starts_with($ph, '0')) {
                    $ph = '+62' . substr($ph, 1);
                } elseif (!str_starts_with($ph, '+')) {
                    $ph = '+62' . $ph;
                }
                $upd['whatsapp_number'] = $ph;
            }
            if (array_key_exists('plataran_sehat_username', $v)) {
                $upd['plataran_sehat_username'] = !empty($v['plataran_sehat_username']) ? trim($v['plataran_sehat_username']) : null;
            }
            if (array_key_exists('plataran_sehat_password', $v) && trim((string) ($v['plataran_sehat_password'] ?? '')) !== '') {
                $upd['plataran_sehat_pass_encrypted'] = trim((string) $v['plataran_sehat_password']);
            }

            if (!empty($v['status'])) {
                $st = strtoupper(trim($v['status']));
                if (in_array($st, ['COMPLETE', 'INCOMPLETE', 'PENDING_REVIEW'], true)) {
                    $upd['status'] = $st;
                }
            }

            if (\App\Support\SchemaColumnCache::has('doctors', 'is_active')) {
                if (array_key_exists('is_active', $v)) {
                    $upd['is_active'] = (bool) $v['is_active'];
                } elseif (!empty($v['status'])) {
                    $st = strtoupper(trim($v['status']));
                    if (in_array($st, ['ACTIVE', 'AKTIF'], true)) {
                        $upd['is_active'] = true;
                    } elseif (in_array($st, ['INACTIVE', 'NON-ACTIVE', 'NONAKTIF'], true)) {
                        $upd['is_active'] = false;
                    }
                }
            }
            if (\App\Support\SchemaColumnCache::has('doctors', 'regulation_tier_code') && !empty($v['regulation_tier_code'])) {
                $upd['regulation_tier_code'] = strtoupper(trim((string) $v['regulation_tier_code']));
            }

            $hasPicKey = array_key_exists('assigned_pic_id', $v) || array_key_exists('assigned_to', $v);
            if ($hasPicKey) {
                $rawPicId = !empty($v['assigned_pic_id']) ? trim((string) $v['assigned_pic_id']) : null;
                $rawPicName = !empty($v['assigned_to']) ? trim((string) $v['assigned_to']) : null;
                $picUser = null;

                if (!empty($rawPicId) && Str::isUuid($rawPicId)) {
                    $picUser = User::find($rawPicId);
                }

                if (!$picUser && (!empty($rawPicName) || !empty($rawPicId))) {
                    $searchName = !empty($rawPicName) ? $rawPicName : $rawPicId;
                    $cleanPic = trim(str_ireplace(['(Admin POGI)', 'Admin POGI'], '', (string) $searchName));
                    if (!empty($cleanPic)) {
                        $picUser = User::where('full_name', 'like', '%' . $cleanPic . '%')
                            ->orWhere('email', 'like', '%' . $cleanPic . '%')
                            ->first();
                    }
                }

                $upd['assigned_pic_id'] = $picUser?->id;
            }

            if ($prov) $upd['province_id'] = $prov->id;
            if ($branch) $upd['branch_id'] = $branch->id;
            if ($inst) $upd['primary_institution_id'] = $inst->id;
            if (!empty($v['nik']) && !str_contains($v['nik'], 'x') && !str_starts_with($v['nik'], 'GCM1:')) {
                $upd['nik_encrypted'] = NikCipher::encrypt($v['nik']);
                $upd['nik_hash'] = NikCipher::hash($v['nik']);
            }
            $upd['dashboard_updated_at'] = now();

            $docRecord = Str::isUuid($id) ? Doctor::find($id) : null;
            if ($docRecord) {
                $docRecord->update($upd);
                if (!empty($upd['branch_id']) && !empty($docRecord->user_id)) {
                    User::where('id', $docRecord->user_id)->update(['branch_id' => $upd['branch_id']]);
                }
            } elseif (Str::isUuid($id)) {
                $plainUpdate = $upd;
                if (array_key_exists('plataran_sehat_pass_encrypted', $plainUpdate) && !empty($plainUpdate['plataran_sehat_pass_encrypted'])) {
                    $plainUpdate['plataran_sehat_pass_encrypted'] = \Illuminate\Support\Facades\Crypt::encryptString((string) $plainUpdate['plataran_sehat_pass_encrypted']);
                }
                Doctor::where('id', $id)->update($plainUpdate);
            }

            $cleanDate = function($val) {
                if (!$val) return null;
                return str_ireplace(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'], ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], (string) $val);
            };

            if (!empty($v['period_start']) || !empty($v['period_end'])) {
                $pUpd = [];
                if (!empty($v['period_start'])) {
                    try { $pUpd['start_date'] = Carbon::parse($cleanDate($v['period_start']))->toDateString(); } catch (\Throwable $e) {}
                }
                if (!empty($v['period_end'])) {
                    try { $pUpd['end_date'] = Carbon::parse($cleanDate($v['period_end']))->toDateString(); } catch (\Throwable $e) {}
                }
                if (!empty($pUpd) && Str::isUuid($id)) {
                    DoctorSkpPeriod::where('doctor_id', $id)->where('is_active', true)->update($pUpd);
                }
            }
            $label = $v['name'];
        } elseif ($type === 'institution') {
            $prov = Province::where('id', $v['province'])->orWhere('name', 'like', '%' . $v['province'] . '%')->first();
            $rawSt = !empty($v['status']) ? strtoupper(trim($v['status'])) : null;
            $isActive = array_key_exists('is_active', $v)
                ? (bool) $v['is_active']
                : ($rawSt !== null ? ($rawSt === 'ACTIVE' || $rawSt === 'AKTIF') : true);
            $upd = [
                'name' => $v['name'],
                'code' => !empty($v['code']) ? trim($v['code']) : null,
                'institution_type' => !empty($v['institution_type']) ? $v['institution_type'] : 'RS Jejaring',
                'hospital_class' => !empty($v['hospital_class']) ? $v['hospital_class'] : null,
                'city' => !empty($v['city']) ? trim($v['city']) : null,
                'address' => !empty($v['address']) ? $v['address'] : '',
            ];
            if (\App\Support\SchemaColumnCache::has('institutions', 'is_active')) {
                $upd['is_active'] = $isActive;
            }
            if (\App\Support\SchemaColumnCache::has('institutions', 'status')) {
                $upd['status'] = $isActive ? 'ACTIVE' : 'INACTIVE';
            }
            if ($prov) {
                $upd['province_id'] = $prov->id;
                if (\App\Support\SchemaColumnCache::has('institutions', 'branch_id')) {
                    $upd['branch_id'] = !empty($v['branch_id'])
                        ? $v['branch_id']
                        : PogiBranch::where('province_id', $prov->id)->value('id');
                }
            } elseif (!empty($v['branch_id']) && \App\Support\SchemaColumnCache::has('institutions', 'branch_id')) {
                $upd['branch_id'] = $v['branch_id'];
            }
            Institution::where('id', $id)->update($upd);
            $label = $v['name'];
        } elseif ($type === 'branch') {
            $branch = PogiBranch::findOrFail($id);
            $branchCode = strtoupper(trim((string) $v['branch_code']));
            if (PogiBranch::where('branch_code', $branchCode)->where('id', '!=', $id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'branch_code' => ['Kode cabang sudah digunakan oleh cabang POGI lain.'],
                ]);
            }

            $provQuery = Province::query();
            if (!empty($v['province_id'])) {
                $provQuery->where('id', $v['province_id']);
            } elseif (!empty($v['province'])) {
                $provQuery->where('id', $v['province'])->orWhere('name', 'like', '%' . $v['province'] . '%');
            }
            $provinceRow = $provQuery->first();

            $upd = [
                'branch_code' => $branchCode,
                'branch_name' => trim((string) $v['branch_name']),
                'secretariat_address' => !empty($v['secretariat_address']) ? trim((string) $v['secretariat_address']) : null,
                'contact_email' => !empty($v['contact_email']) ? trim((string) $v['contact_email']) : null,
                'contact_phone' => !empty($v['contact_phone']) ? trim((string) $v['contact_phone']) : null,
            ];
            if ($provinceRow) {
                $upd['province_id'] = $provinceRow->id;
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'chair_name')) {
                $upd['chair_name'] = !empty($v['chair_name']) ? trim((string) $v['chair_name']) : null;
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'chair_title')) {
                $upd['chair_title'] = !empty($v['chair_title']) ? trim((string) $v['chair_title']) : null;
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'latitude')) {
                $upd['latitude'] = isset($v['latitude']) && $v['latitude'] !== '' ? (float) $v['latitude'] : null;
            }
            if (\App\Support\SchemaColumnCache::has('pogi_branches', 'longitude')) {
                $upd['longitude'] = isset($v['longitude']) && $v['longitude'] !== '' ? (float) $v['longitude'] : null;
            }

            $branch->update($upd);
            $label = $upd['branch_name'];
        } elseif ($type === 'event') {
            $domain = strtoupper((string) ($v['type'] ?? 'PEMBELAJARAN'));
            $catRow = !empty($v['category_id'])
                ? EventCategory::find($v['category_id'])
                : (!empty($v['category'])
                    ? EventCategory::where('name', 'like', '%' . $v['category'] . '%')->first()
                    : EventCategory::where('domain', $domain)->first());
            $upd = [
                'title' => $v['name'],
                'credit_value' => (float) $v['credits'],
                'organizer' => !empty($v['organizer']) ? trim($v['organizer']) : 'PP POGI',
                'kemenkes_accreditation_number' => !empty($v['kemenkes_accreditation_number']) ? trim($v['kemenkes_accreditation_number']) : null,
                'plataran_sehat_course_id' => !empty($v['plataran_sehat_course_id']) ? trim($v['plataran_sehat_course_id']) : null,
            ];
            if ($catRow) $upd['category_id'] = $catRow->id;
            if (!empty($v['date'])) {
                try { $upd['event_date'] = Carbon::parse($v['date'])->toDateString(); } catch (\Throwable $e) {}
            }
            if (\App\Support\SchemaColumnCache::has('skp_events', 'event_time') && array_key_exists('event_time', $v)) {
                $evTimeRaw = !empty($v['event_time']) ? trim((string) $v['event_time']) : null;
                $upd['event_time'] = $evTimeRaw ? (strlen($evTimeRaw) === 5 ? $evTimeRaw . ':00' : $evTimeRaw) : null;
            }
            if (\App\Support\SchemaColumnCache::has('skp_events', 'registration_start_date') && array_key_exists('registration_start_date', $v)) {
                $upd['registration_start_date'] = !empty($v['registration_start_date'])
                    ? Carbon::parse($v['registration_start_date'])->toDateString()
                    : null;
            }
            if (\App\Support\SchemaColumnCache::has('skp_events', 'registration_end_date') && array_key_exists('registration_end_date', $v)) {
                $upd['registration_end_date'] = !empty($v['registration_end_date'])
                    ? Carbon::parse($v['registration_end_date'])->toDateString()
                    : null;
            }
            if (\App\Support\SchemaColumnCache::has('skp_events', 'is_active')) {
                if (array_key_exists('is_active', $v) && $v['is_active'] !== null) {
                    $upd['is_active'] = (bool) $v['is_active'];
                } elseif (array_key_exists('status', $v) && $v['status'] !== null) {
                    $upd['is_active'] = !in_array(strtoupper(trim((string) $v['status'])), ['INACTIVE', 'DITUTUP', 'CLOSED', '0', 'FALSE'], true);
                }
            }
            SkpEvent::where('id', $id)->update($upd);
            $label = $v['name'];
        } elseif ($type === 'category') {
            $upd = [
                'name' => $v['name'],
                'domain' => strtoupper($v['type']),
                'description' => !empty($v['description']) ? trim($v['description']) : null,
            ];
            if (isset($v['default_credit_value']) && $v['default_credit_value'] !== '') {
                $upd['default_credit_value'] = (float) $v['default_credit_value'];
            }
            if (\App\Support\SchemaColumnCache::has('event_categories', 'is_active')) {
                if (array_key_exists('is_active', $v) && $v['is_active'] !== null) {
                    $upd['is_active'] = (bool) $v['is_active'];
                } elseif (array_key_exists('status', $v) && $v['status'] !== null) {
                    $upd['is_active'] = strtoupper(trim((string) $v['status'])) !== 'INACTIVE';
                }
            }
            EventCategory::where('id', $id)->update($upd);
            $label = $v['name'];
        } elseif ($type === 'user') {
            $dbRole = self::ROLE_ENUM_MAP[$v['role']] ?? strtoupper(str_replace(' ', '_', $v['role']));
            $accStatus = strtoupper($v['account_status']);
            $upd = [
                'full_name' => $v['name'],
                'email' => strtolower(trim($v['email'])),
                'phone_number' => !empty($v['phone_number']) ? trim($v['phone_number']) : null,
                'role' => $dbRole,
                'branch_id' => !empty($v['branch_id']) ? $v['branch_id'] : null,
                'account_status' => $accStatus,
                'is_active' => $accStatus === 'ACTIVE',
            ];
            if (!empty($v['password'])) {
                $upd['password_hash'] = Hash::make($v['password']);
                $upd['remember_token'] = null;
                if (\App\Support\SchemaColumnCache::has('users', 'password_changed_at')) {
                    $upd['password_changed_at'] = now();
                }
            }
            if ($accStatus !== 'ACTIVE') {
                $upd['remember_token'] = null;
            }
            User::where('id', $id)->update($upd);
            $label = $v['name'];
        }

        $this->recordAudit($actorId, 'UPDATE_' . strtoupper($type), $type, $id, "Memperbarui master {$type}: {$label}");
    }

    public function deleteEntity(string $type, string $id, ?string $actorId): void
    {
        if (!Str::isUuid($id)) {
            return;
        }

        if ($type === 'doctor') {
            $doc = Doctor::find($id);
            if ($doc) {
                if (!empty($doc->user_id)) {
                    User::where('id', $doc->user_id)->update([
                        'is_active' => false,
                        'account_status' => 'INACTIVE',
                    ]);
                } elseif (!empty($doc->email)) {
                    User::whereIn('role', ['DOKTER', 'USER_DOKTER'])
                        ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $doc->email))])
                        ->update([
                            'is_active' => false,
                            'account_status' => 'INACTIVE',
                        ]);
                }
                $doc->delete();
            }
        } elseif ($type === 'institution') {
            Doctor::where('primary_institution_id', $id)->update(['primary_institution_id' => null]);
            Institution::where('id', $id)->delete();
        } elseif ($type === 'branch') {
            $hasDocs = Doctor::where('branch_id', $id)->whereNull('deleted_at')->exists();
            $hasUsers = User::where('branch_id', $id)->whereNull('deleted_at')->exists();
            $hasInsts = \App\Support\SchemaColumnCache::has('institutions', 'branch_id')
                ? Institution::where('branch_id', $id)->exists()
                : false;
            if ($hasDocs || $hasUsers || $hasInsts) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'branch' => ['Cabang tidak dapat dihapus karena masih memiliki dokter, pengurus, atau fasilitas kesehatan terkait.'],
                ]);
            }
            PogiBranch::where('id', $id)->delete();
        } elseif ($type === 'event') {
            DB::table('skp_entries')->where('event_id', $id)->update(['event_id' => null]);
            SkpEvent::where('id', $id)->delete();
        } elseif ($type === 'category') {
            SkpEvent::where('category_id', $id)->update(['category_id' => null]);
            DB::table('skp_entries')->where('category_id', $id)->update(['category_id' => null]);
            EventCategory::where('id', $id)->delete();
        } elseif ($type === 'user') {
            Doctor::where('assigned_pic_id', $id)->update(['assigned_pic_id' => null]);
            User::where('id', $id)->update([
                'is_active' => false,
                'account_status' => 'INACTIVE',
            ]);
            User::where('id', $id)->delete();
        }

        $this->recordAudit($actorId, 'DELETE_' . strtoupper($type), $type, $id, "Menghapus master {$type} ID: {$id}");
    }

    private function recordAudit(?string $actorId, string $action, string $entityName, string $entityId, string $message): void
    {
        AuditLog::create([
            'id' => (string) Str::uuid(),
            'user_id' => $actorId,
            'action' => $action,
            'entity_name' => $entityName,
            'entity_id' => $entityId,
            'new_values' => json_encode(['message' => $message]),
        ]);
    }
}
