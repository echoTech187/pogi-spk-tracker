<?php

namespace App\Http\Controllers;

use App\Domain\Services\AccessScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DirectoryDetailController extends Controller
{
    public function showInstitution(Request $request, string $id): View
    {
        $user = Auth::user();
        $scopeService = app(AccessScopeService::class);
        $scope = $scopeService->resolveScope($user);

        if ($scope === AccessScopeService::SCOPE_SELF) {
            abort(403, 'Akses ditolak.');
        }

        $institution = DB::table('institutions as i')
            ->leftJoin('pogi_branches as b', 'i.branch_id', '=', 'b.id')
            ->leftJoin('provinces as pr', 'i.province_id', '=', 'pr.id')
            ->select(
                'i.id',
                'i.name',
                'i.code',
                'i.institution_type',
                'i.city',
                'i.address',
                'i.branch_id',
                'b.branch_name',
                'b.branch_code',
                'pr.name as province_name'
            )
            ->where('i.id', $id)
            ->first();

        if (!$institution) {
            abort(404, 'Rumah sakit / faskes tidak ditemukan.');
        }

        $branchId = $scope === AccessScopeService::SCOPE_BRANCH ? (string) ($user->branch_id ?? '') : null;
        $picId = $scope === AccessScopeService::SCOPE_PIC ? (string) ($user->id ?? '') : null;

        if ($scope === AccessScopeService::SCOPE_BRANCH && $branchId === '') {
            abort(403, 'Akses ditolak: akun cabang belum terhubung ke cabang.');
        }

        $doctorsQuery = DB::table('doctors as d')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('users as pic', 'd.assigned_pic_id', '=', 'pic.id')
            ->leftJoin('doctor_skp_periods as sp', function ($join) {
                $join->on('sp.doctor_id', '=', 'd.id')->where('sp.is_active', '=', true);
            })
            ->whereNull('d.deleted_at')
            ->where(function ($q) use ($id) {
                $q->where('d.primary_institution_id', $id);
                if (Schema::hasTable('doctor_additional_institutions')) {
                    $q->orWhereExists(function ($ex) use ($id) {
                        $ex->select(DB::raw(1))
                            ->from('doctor_additional_institutions as dai')
                            ->whereColumn('dai.doctor_id', 'd.id')
                            ->where('dai.institution_id', $id);
                    });
                }
            })
            ->when($branchId, fn ($q) => $q->where('d.branch_id', $branchId))
            ->when($picId, fn ($q) => $q->where('d.assigned_pic_id', $picId))
            ->select(
                'd.id',
                'd.full_name',
                'd.npa_pogi',
                'd.str_number',
                'd.sip_number',
                'd.status',
                'b.branch_name',
                'pic.full_name as pic_name',
                'sp.achieved_total_credits',
                'sp.target_total_credits'
            )
            ->orderBy('d.full_name')
            ->get();

        if ($scope === AccessScopeService::SCOPE_BRANCH && (string) ($institution->branch_id ?? '') !== $branchId && $doctorsQuery->isEmpty()) {
            abort(403, 'Akses ditolak: faskes berada di luar cakupan cabang Anda.');
        }
        if ($scope === AccessScopeService::SCOPE_PIC && $doctorsQuery->isEmpty()) {
            abort(403, 'Akses ditolak: tidak ada dokter binaan Anda di faskes ini.');
        }

        $total = $doctorsQuery->count();
        $complete = $doctorsQuery->filter(fn ($d) => strtoupper((string) ($d->status ?? '')) === 'COMPLETE')->count();
        $incomplete = max(0, $total - $complete);
        $completionRate = $total > 0 ? round(($complete / $total) * 100, 1) : 0.0;

        return view('institutions.show', [
            'institution' => $institution,
            'doctors' => $doctorsQuery,
            'metrics' => [
                'total' => $total,
                'complete' => $complete,
                'incomplete' => $incomplete,
                'completionRate' => $completionRate,
            ],
        ]);
    }

    public function showBranch(Request $request, string $id): View
    {
        $user = Auth::user();
        $scopeService = app(AccessScopeService::class);
        $scope = $scopeService->resolveScope($user);

        if ($scope === AccessScopeService::SCOPE_SELF) {
            abort(403, 'Akses ditolak.');
        }

        $branch = DB::table('pogi_branches as b')
            ->leftJoin('provinces as pr', 'b.province_id', '=', 'pr.id')
            ->select(
                'b.id',
                'b.branch_name',
                'b.branch_code',
                'b.chair_name',
                'b.chair_title',
                'b.contact_phone as phone',
                'b.contact_email as email',
                'b.secretariat_address as address',
                'pr.name as province_name'
            )
            ->where('b.id', $id)
            ->first();

        if (!$branch) {
            abort(404, 'Cabang POGI tidak ditemukan.');
        }

        $branchId = $scope === AccessScopeService::SCOPE_BRANCH ? (string) ($user->branch_id ?? '') : null;
        $picId = $scope === AccessScopeService::SCOPE_PIC ? (string) ($user->id ?? '') : null;

        if ($scope === AccessScopeService::SCOPE_BRANCH && ($branchId === '' || $branchId !== (string) $branch->id)) {
            abort(403, 'Akses ditolak: cabang berada di luar cakupan Anda.');
        }

        $doctorsQuery = DB::table('doctors as d')
            ->leftJoin('institutions as i', 'd.primary_institution_id', '=', 'i.id')
            ->leftJoin('users as pic', 'd.assigned_pic_id', '=', 'pic.id')
            ->leftJoin('doctor_skp_periods as sp', function ($join) {
                $join->on('sp.doctor_id', '=', 'd.id')->where('sp.is_active', '=', true);
            })
            ->whereNull('d.deleted_at')
            ->where('d.branch_id', $id)
            ->when($picId, fn ($q) => $q->where('d.assigned_pic_id', $picId))
            ->select(
                'd.id',
                'd.full_name',
                'd.npa_pogi',
                'd.str_number',
                'd.sip_number',
                'd.status',
                'i.id as institution_id',
                'i.name as institution_name',
                'pic.full_name as pic_name',
                'sp.achieved_total_credits',
                'sp.target_total_credits'
            )
            ->orderBy('d.full_name')
            ->get();

        if ($scope === AccessScopeService::SCOPE_PIC && $doctorsQuery->isEmpty()) {
            abort(403, 'Akses ditolak: tidak ada dokter binaan Anda di cabang ini.');
        }

        $institutions = DB::table('institutions')
            ->where('branch_id', $id)
            ->select('id', 'name', 'institution_type', 'city')
            ->orderBy('name')
            ->get();

        $total = $doctorsQuery->count();
        $complete = $doctorsQuery->filter(fn ($d) => strtoupper((string) ($d->status ?? '')) === 'COMPLETE')->count();
        $incomplete = max(0, $total - $complete);
        $completionRate = $total > 0 ? round(($complete / $total) * 100, 1) : 0.0;

        return view('branches.show', [
            'branch' => $branch,
            'doctors' => $doctorsQuery,
            'institutions' => $institutions,
            'metrics' => [
                'total' => $total,
                'complete' => $complete,
                'incomplete' => $incomplete,
                'completionRate' => $completionRate,
            ],
        ]);
    }

    public function showSkpEntry(Request $request, string $id): View
    {
        $user = Auth::user();
        $entry = DB::table('skp_entries as e')
            ->join('doctors as d', 'e.doctor_id', '=', 'd.id')
            ->leftJoin('pogi_branches as b', 'd.branch_id', '=', 'b.id')
            ->leftJoin('institutions as i', 'd.primary_institution_id', '=', 'i.id')
            ->leftJoin('event_categories as c', 'e.category_id', '=', 'c.id')
            ->whereNull('d.deleted_at')
            ->where('e.id', $id)
            ->select(
                'e.*',
                'd.full_name as doctor_name',
                'd.str_number',
                'd.branch_id as doc_branch_id',
                'd.assigned_pic_id as doc_pic_id',
                'b.branch_name',
                'i.name as institution_name',
                'c.name as category_name'
            )
            ->first();

        if (!$entry) {
            abort(404, 'Data bukti SKP tidak ditemukan.');
        }

        $doctorRef = (object) [
            'id' => $entry->doctor_id,
            'branch_id' => $entry->doc_branch_id,
            'assigned_pic_id' => $entry->doc_pic_id,
        ];
        if (!app(AccessScopeService::class)->canAccessDoctor($user, $doctorRef)) {
            abort(403, 'Akses ditolak: Berkas SKP berada di luar cakupan peran Anda.');
        }

        $documents = DB::table('doctor_documents')
            ->where('skp_entry_id', $id)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get();

        return view('skp-entries.show', [
            'entry' => $entry,
            'documents' => $documents,
        ]);
    }
}
