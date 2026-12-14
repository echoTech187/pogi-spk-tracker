<?php

namespace App\Http\Controllers;

use App\Infrastructure\Persistence\Repositories\EloquentManageRepository;
use App\Infrastructure\Security\NikCipher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManageController extends Controller
{
    public function __construct(
        private readonly EloquentManageRepository $manageRepo
    ) {}

    /**
     * Tampilkan pengelolaan Master Data POGI secara live dari basis data MySQL.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $data = $this->manageRepo->getAllMasterData($user);
        $roleStr = $user?->role instanceof \App\Domain\Entities\SystemRole
            ? $user->role->value
            : strtoupper((string) ($user?->role ?? ''));
        $canViewLmsPassword = ($roleStr === 'SUPER_ADMIN');

        if (!$canViewLmsPassword && isset($data['doctors']) && is_iterable($data['doctors'])) {
            $data['doctors'] = collect($data['doctors'])->map(function ($doc) {
                if (is_object($doc)) {
                    $doc->has_plataran_sehat_password = !empty($doc->plataran_sehat_password);
                    $doc->plataran_sehat_password = '';
                } elseif (is_array($doc)) {
                    $doc['has_plataran_sehat_password'] = !empty($doc['plataran_sehat_password']);
                    $doc['plataran_sehat_password'] = '';
                }
                return $doc;
            })->all();
        }

        $data['canViewLmsPassword'] = $canViewLmsPassword;
        $data['canCreateMaster'] = \App\Support\Rbac::can('btn.manage.create', $user);
        $data['canImportMaster'] = \App\Support\Rbac::can('btn.manage.import', $user);
        $data['canEditMaster'] = \App\Support\Rbac::can('btn.manage.edit', $user);
        $data['canDeleteMaster'] = \App\Support\Rbac::can('btn.manage.delete', $user);
        $data['canExportMaster'] = \App\Support\Rbac::can('btn.manage.export', $user);
        $data['canSaveSettings'] = \App\Support\Rbac::can('btn.manage.settings_save', $user);

        $manageTabActions = [
            'doctor' => ['create', 'import', 'export', 'edit', 'delete'],
            'institution' => ['create', 'import', 'export', 'edit', 'delete'],
            'branch' => ['create', 'edit', 'delete'],
            'event' => ['create', 'import', 'export', 'edit', 'delete'],
            'category' => ['create', 'import', 'export', 'edit', 'delete'],
            'user' => ['create', 'edit', 'delete'],
        ];
        $canManageTabPerms = [];
        $anyTabMutate = false;
        foreach ($manageTabActions as $tabKey => $actions) {
            $canManageTabPerms[$tabKey] = [];
            foreach ($actions as $action) {
                $allowed = \App\Support\Rbac::can("btn.manage.{$tabKey}.{$action}", $user);
                $canManageTabPerms[$tabKey][$action] = $allowed;
                if ($allowed && in_array($action, ['create', 'import', 'edit', 'delete'], true)) {
                    $anyTabMutate = true;
                }
            }
        }
        $data['canManageTabPerms'] = $canManageTabPerms;
        $data['canMutateMasterData'] = $data['canCreateMaster'] || $data['canImportMaster'] || $data['canEditMaster'] || $data['canDeleteMaster'] || $anyTabMutate;
        $data['rbacRoles'] = app(\App\Application\Services\RbacService::class)->getMatrix()['roles'] ?? [];
        $data['filterBranches'] = DB::table('pogi_branches')->orderBy('branch_name')->get(['id', 'branch_name']);
        $counts = $data['masterCounts'] ?? [];
        $cap = (int) ($data['ssrCap'] ?? 500);
        $data['manageServerPagination'] = [
            'enabled' => (($counts['doctor'] ?? 0) > $cap)
                || (($counts['institution'] ?? 0) > $cap)
                || (($counts['event'] ?? 0) > $cap)
                || (($counts['user'] ?? 0) > $cap),
            'cap' => $cap,
            'totals' => $counts,
            'api_base' => url('/api/manage'),
        ];

        return view('manage', $data);
    }

    private function resolveActorRoleValue(): string
    {
        $user = Auth::user();
        if (!$user) {
            return '';
        }
        return $user->role instanceof \App\Domain\Entities\SystemRole
            ? $user->role->value
            : strtoupper((string) ($user->role ?? ''));
    }

    private function denyUnlessPermission(string|array $permissions): ?JsonResponse
    {
        $user = Auth::user();
        if (!$user || !\App\Support\Rbac::can($permissions, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Peran Anda tidak memiliki hak akses untuk tindakan ini pada Matriks RBAC.',
            ], 403);
        }

        return null;
    }

    /**
     * Simpan data master baru (Dokter, Institusi, Event, Kategori, atau User) melalui Model/Repository.
     */
    public function store(Request $request): JsonResponse
    {
        $entityType = (string) $request->input('entity_type');
        $allowedCreatePerms = ['btn.manage.create', 'btn.doctors.add'];
        if (in_array($entityType, ['doctor', 'institution', 'branch', 'event', 'category', 'user'], true)) {
            $allowedCreatePerms[] = "btn.manage.{$entityType}.create";
        }
        if ($denied = $this->denyUnlessPermission($allowedCreatePerms)) {
            return $denied;
        }
        try {
            $hasManageCreate = \App\Support\Rbac::can('btn.manage.create', Auth::user())
                || (in_array($entityType, ['doctor', 'institution', 'branch', 'event', 'category', 'user'], true)
                    && \App\Support\Rbac::can("btn.manage.{$entityType}.create", Auth::user()));
            if (!$hasManageCreate && $entityType !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Anda hanya memiliki izin menambahkan data dokter.',
                ], 403);
            }

            $v = $this->validateStore($request, $entityType);
            if ($v === null) {
                return response()->json(['success' => false, 'message' => 'Tipe entitas tidak valid.'], 422);
            }

            $actor = Auth::user();
            $scopeService = app(\App\Domain\Services\AccessScopeService::class);
            if ($entityType === 'user') {
                $guard = $scopeService->validateUserMutation(
                    $actor,
                    null,
                    (string) ($v['role'] ?? ''),
                    $v['branch_id'] ?? null,
                    $v['account_status'] ?? 'ACTIVE',
                    $request->exists('branch_id')
                );
                if (!$guard['allowed']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akses ditolak: ' . ($guard['message'] ?? 'Tidak berwenang membuat pengguna ini.'),
                    ], 403);
                }
                if ($scopeService->resolveScope($actor) === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                    $v['branch_id'] = $actor->branch_id;
                }
            } elseif ($entityType === 'doctor') {
                $this->ensureUniqueDoctorIdentifiers($v);
                if (!$scopeService->isNational($actor)) {
                    $actorScope = $scopeService->resolveScope($actor);
                    if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                        if (empty($actor?->branch_id)) {
                            return response()->json(['success' => false, 'message' => 'Akun cabang belum ditautkan ke cabang POGI.'], 403);
                        }
                        if (!empty($v['branch_id']) && (string) $v['branch_id'] !== (string) $actor->branch_id) {
                            return response()->json(['success' => false, 'message' => 'Anda hanya dapat menambahkan dokter pada cabang POGI Anda sendiri.'], 403);
                        }
                        $v['branch_id'] = $actor->branch_id;
                    } elseif ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC) {
                        $v['assigned_pic_id'] = $actor?->id;
                    } else {
                        return response()->json(['success' => false, 'message' => 'Peran Anda tidak berwenang menambahkan data dokter lain.'], 403);
                    }
                }
            } elseif ($entityType === 'institution' && !$scopeService->isNational($actor)) {
                $actorScope = $scopeService->resolveScope($actor);
                if ($actorScope !== \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                    return response()->json(['success' => false, 'message' => 'Hanya Super Admin atau Admin Cabang yang dapat menambahkan faskes.'], 403);
                }
                if (empty($actor?->branch_id)) {
                    return response()->json(['success' => false, 'message' => 'Akun cabang belum ditautkan ke cabang POGI.'], 403);
                }
                $v['branch_id'] = $actor->branch_id;
                $branchProv = DB::table('pogi_branches as b')
                    ->join('provinces as p', 'b.province_id', '=', 'p.id')
                    ->where('b.id', $actor->branch_id)
                    ->value('p.name');
                if (!empty($branchProv)) {
                    $v['province'] = $branchProv;
                }
            } elseif ($entityType === 'branch' && !$scopeService->isNational($actor)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Master Cabang POGI hanya dapat ditambahkan oleh Pengurus Pusat (Nasional).'], 403);
            }

            $item = $this->manageRepo->createEntity($entityType, $v, Auth::id());
            return response()->json(['success' => true, 'item' => $item]);
        } catch (ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => $ve->getMessage(),
                'errors' => $ve->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error("Failed to create master entity: " . $e->getMessage(), [
                'exception' => $e,
                'payload' => $request->except(['plataran_sehat_password', 'password', 'password_confirmation']),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data. Silakan periksa isian lalu coba lagi.',
            ], 500);
        }
    }

    /**
     * Import massal data master (doctor, institution, event, category) dari berkas Excel.
     */
    public function import(Request $request): JsonResponse
    {
        $entityTypeInput = (string) $request->input('entity_type');
        $allowedImportPerms = ['btn.manage.import'];
        if (in_array($entityTypeInput, ['doctor', 'institution', 'event', 'category'], true)) {
            $allowedImportPerms[] = "btn.manage.{$entityTypeInput}.import";
        }
        if ($denied = $this->denyUnlessPermission($allowedImportPerms)) {
            return $denied;
        }
        $validated = $request->validate([
            'entity_type' => ['required', 'string', 'in:doctor,institution,event,category'],
            'rows' => ['required', 'array', 'min:1', 'max:500'],
        ]);

        $entityType = $validated['entity_type'];
        $rows = $validated['rows'];
        $actor = Auth::user();
        $actorId = $actor?->id;
        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $actorScope = $scopeService->resolveScope($actor);

        if (!$scopeService->isNational($actor)) {
            if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_SELF) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Peran Anda tidak berwenang mengimpor data master.'], 403);
            }
            if (in_array($entityType, ['event', 'category'], true)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Impor Event dan Kategori SKP hanya tersedia untuk Pengurus Pusat (Nasional).'], 403);
            }
            if ($entityType === 'institution' && $actorScope !== \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Hanya Admin Pusat atau Admin Cabang yang dapat mengimpor faskes.'], 403);
            }
            if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && empty($actor?->branch_id)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Akun cabang belum ditautkan ke cabang POGI.'], 403);
            }
        }

        $branchProvName = null;
        if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH && !empty($actor?->branch_id)) {
            $branchRow = DB::table('pogi_branches as b')
                ->leftJoin('provinces as p', 'b.province_id', '=', 'p.id')
                ->where('b.id', $actor->branch_id)
                ->select('p.name as province_name')
                ->first();
            $branchProvName = $branchRow?->province_name;
        }

        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        $createdItems = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                if (!is_array($row)) continue;

                $cleanRow = $this->normalizeImportRow($entityType, $row);
                if (empty($cleanRow['name'])) {
                    $failedCount++;
                    $errors[] = "Baris " . ($index + 1) . ": Nama tidak boleh kosong.";
                    continue;
                }

                if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                    if ($entityType === 'doctor' || $entityType === 'institution') {
                        $cleanRow['branch_id'] = $actor->branch_id;
                        if (!empty($branchProvName)) {
                            $cleanRow['province'] = $branchProvName;
                        }
                    }
                } elseif ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_PIC && $entityType === 'doctor') {
                    $cleanRow['assigned_pic_id'] = $actorId;
                    unset($cleanRow['assigned_to']);
                }

                try {
                    $item = DB::transaction(fn () => $this->manageRepo->createEntity($entityType, $cleanRow, $actorId));
                    $createdItems[] = $item;
                    $successCount++;
                } catch (\Illuminate\Validation\ValidationException $e) {
                    $failedCount++;
                    $errors[] = "Baris " . ($index + 1) . " ({$cleanRow['name']}): data tidak valid.";
                } catch (\Throwable $e) {
                    Log::warning("Manage import row failure ({$entityType}): " . $e->getMessage());
                    $failedCount++;
                    $errors[] = "Baris " . ($index + 1) . " ({$cleanRow['name']}): gagal disimpan ke database (periksa duplikasi atau format data).";
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to import master rows: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat memproses impor data.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => "Berhasil mengimpor {$successCount} data " . ucfirst($entityType) . ($failedCount > 0 ? " ({$failedCount} data gagal diproses)." : "."),
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'errors' => $errors,
            'items' => $createdItems,
        ]);
    }

    private function normalizeImportRow(string $entityType, array $row): array
    {
        $find = function(array $aliases) use ($row) {
            foreach ($aliases as $alias) {
                foreach ($row as $k => $v) {
                    $cleanK = strtolower(trim(str_replace(['_', '-', '.', ' ', '/'], '', (string) $k)));
                    $cleanAlias = strtolower(trim(str_replace(['_', '-', '.', ' ', '/'], '', (string) $alias)));
                    if ($cleanK === $cleanAlias && $v !== null && $v !== '') {
                        return trim((string) $v);
                    }
                }
            }
            return null;
        };

        if ($entityType === 'doctor') {
            $name = $find(['name', 'nama', 'namalengkap', 'namadokter', 'fullname']);
            $prov = $find(['province', 'provinsi', 'wilayah', 'cabang']) ?? 'DKI Jakarta';
            $rawStatus = strtoupper((string) ($find(['status', 'statusdokter', 'statuskeanggotaan', 'statuskepatuhan']) ?? 'ACTIVE'));
            $isActive = !in_array($rawStatus, ['INACTIVE', 'NON-ACTIVE', 'NONAKTIF', '0', 'FALSE'], true);

            return [
                'name' => $name,
                'specialization_title' => $find(['specialization_title', 'gelar', 'gelarspesialis', 'spesialisasi', 'title']) ?? 'Sp.OG',
                'birth_place' => $find(['birth_place', 'tempatlahir', 'kotalahir']),
                'birth_date' => $find(['birth_date', 'tanggallahir', 'tgllahir']),
                'address' => $find(['address', 'alamat', 'alamatdomisili', 'alamatpraktik']),
                'npa_pogi' => $find(['npa_pogi', 'npa', 'noanggota', 'idpogi', 'pogiid']),
                'nik' => $find(['nik', 'noktp']),
                'str_number' => $find(['str_number', 'str', 'nostr', 'nomorstr']),
                'sip_number' => $find(['sip_number', 'sip', 'nosip', 'nomorsip']),
                'sip_expiry_date' => $find(['sip_expiry_date', 'masaberlakusip', 'sipexpiry']),
                'email' => $find(['email', 'alamatemail']),
                'phone' => $find(['phone', 'nohp', 'nowhatsapp', 'whatsapp', 'telepon']),
                'province' => $prov,
                'institution' => $find(['institution', 'rumahsakit', 'faskes', 'rs', 'hospital']),
                'is_active' => $isActive,
                'status' => $isActive ? 'ACTIVE' : 'INACTIVE',
                'plataran_sehat_username' => $find(['plataran_sehat_username', 'plataransehat', 'usernameplataran']),
            ];
        }

        if ($entityType === 'institution') {
            $name = $find(['name', 'nama', 'namars', 'namarumahsakit', 'namarumahsakitfaskes', 'namafaskes', 'faskes']);
            $prov = $find(['province', 'provinsi', 'wilayah']) ?? 'DKI Jakarta';
            $st = strtoupper((string) ($find(['status', 'statusfaskes']) ?? 'ACTIVE'));
            $isActive = !in_array($st, ['NONAKTIF', 'INACTIVE', '0', 'FALSE'], true);

            return [
                'name' => $name,
                'code' => $find(['code', 'koders', 'kode', 'kodefaskes']),
                'institution_type' => $find(['institution_type', 'type', 'tipe', 'tipefaskes', 'jenisfaskes']) ?? 'RS Jejaring',
                'hospital_class' => $find(['hospital_class', 'class', 'kelas', 'kelasrs']),
                'province' => $prov,
                'city' => $find(['city', 'kota', 'kabupaten', 'kotakabupaten']),
                'address' => $find(['address', 'alamat', 'alamatlengkap']),
                'is_active' => $isActive,
                'status' => $isActive ? 'ACTIVE' : 'INACTIVE',
            ];
        }

        if ($entityType === 'event') {
            $name = $find(['name', 'title', 'nama', 'judul', 'judulkegiatan', 'judulkegiatanilmiah', 'namaevent']);
            $credits = (float) ($find(['credits', 'credit_value', 'nilaikredit', 'nilaikreditskp', 'skp', 'nilaiskp']) ?? 2.0);
            if ($credits <= 0) $credits = 2.0;

            $domain = strtoupper((string) ($find(['type', 'domain', 'ranah', 'ranahskp', 'bidang']) ?? 'PEMBELAJARAN'));
            if (!in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN'], true)) {
                $domain = 'PEMBELAJARAN';
            }

            return [
                'name' => $name,
                'type' => $domain,
                'credits' => $credits,
                'category' => $find(['category', 'kategori', 'kategorikegiatan']),
                'date' => $find(['date', 'event_date', 'tanggal', 'jadwal', 'tanggalpelaksanaan']),
                'event_time' => $find(['event_time', 'jampelaksanaan', 'jam', 'waktu']),
                'registration_start_date' => $find(['registration_start_date', 'tanggalmulaipendaftaran', 'tanggalmulaidaftar', 'mulaidaftar', 'start_date']),
                'registration_end_date' => $find(['registration_end_date', 'tanggalberakhirpendaftaran', 'tanggalberakhirdaftar', 'tutupdaftar', 'end_date']),
                'organizer' => $find(['organizer', 'penyelenggara']) ?? 'PP POGI',
                'kemenkes_accreditation_number' => $find(['kemenkes_accreditation_number', 'noakreditasikemenkes', 'noakreditasi', 'akreditasi']),
                'plataran_sehat_course_id' => $find(['plataran_sehat_course_id', 'courseid', 'courseidplataransehat']),
            ];
        }

        if ($entityType === 'category') {
            $name = $find(['name', 'nama', 'namakategori', 'kategori']);
            $domain = strtoupper((string) ($find(['type', 'domain', 'ranah', 'ranahskp']) ?? 'PEMBELAJARAN'));
            if (!in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN'], true)) {
                $domain = 'PEMBELAJARAN';
            }
            $defCredits = (float) ($find(['default_credit_value', 'credits', 'nilaikredit', 'defaultnilaiskp', 'standarnilaiskp', 'nilaiskp']) ?? 2.0);

            return [
                'name' => $name,
                'type' => $domain,
                'default_credit_value' => $defCredits,
                'description' => $find(['description', 'deskripsi', 'keterangan']),
            ];
        }

        return $row;
    }

    /**
     * Perbarui data & status akun user (ACTIVE / INACTIVE / BLOCK).
     */
    public function updateUserStatus(Request $request, string $id): JsonResponse
    {
        if ($denied = $this->denyUnlessPermission(['btn.manage.user.edit', 'btn.manage.edit'])) {
            return $denied;
        }
        $v = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($id)],
            'role' => ['nullable', 'string', 'max:50'],
            'account_status' => ['required', 'in:ACTIVE,INACTIVE,BLOCK'],
        ]);

        $targetUser = \App\Models\User::find($id);
        if (!$targetUser) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $guard = app(\App\Domain\Services\AccessScopeService::class)->validateUserMutation(
            Auth::user(),
            $targetUser,
            $v['role'] ?? null,
            $targetUser->branch_id ?? null,
            $v['account_status'] ?? null
        );
        if (!$guard['allowed']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: ' . ($guard['message'] ?? 'Tidak berwenang mengubah akun pengguna ini.'),
            ], 403);
        }

        $accStatus = $this->manageRepo->updateUserStatus($id, $v, Auth::id());
        if ($accStatus === null) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'account_status' => $accStatus]);
    }

    /**
     * Perbarui entitas master (doctor, institution, event, category, user) melalui Model/Repository.
     */
    public function update(Request $request, string $type, string $id): JsonResponse
    {
        $allowedEditPerms = ['btn.manage.edit'];
        if (in_array($type, ['doctor', 'institution', 'branch', 'event', 'category', 'user'], true)) {
            $allowedEditPerms[] = "btn.manage.{$type}.edit";
        }
        if ($denied = $this->denyUnlessPermission($allowedEditPerms)) {
            return $denied;
        }
        try {
            $v = $this->validateUpdate($request, $type, $id);
            if ($v === null) {
                return response()->json(['success' => false, 'message' => 'Tipe entitas tidak valid.'], 422);
            }

            $actor = Auth::user();
            $scopeService = app(\App\Domain\Services\AccessScopeService::class);
            if ($type === 'user') {
                $targetUser = \App\Models\User::find($id);
                if (!$targetUser) {
                    return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
                }
                $guard = $scopeService->validateUserMutation(
                    $actor,
                    $targetUser,
                    $v['role'] ?? null,
                    $v['branch_id'] ?? null,
                    $v['account_status'] ?? null,
                    $request->exists('branch_id')
                );
                if (!$guard['allowed']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akses ditolak: ' . ($guard['message'] ?? 'Tidak berwenang mengubah akun ini.'),
                    ], 403);
                }
                if ($scopeService->resolveScope($actor) === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                    $v['branch_id'] = $actor->branch_id;
                }
            } elseif ($type === 'doctor') {
                $this->ensureUniqueDoctorIdentifiers($v, $id);
                if (!$scopeService->isNational($actor)) {
                    $targetDoc = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
                    if (!$targetDoc || !$scopeService->canAccessDoctor($actor, $targetDoc)) {
                        return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
                    }
                    $actorScope = $scopeService->resolveScope($actor);
                    if ($actorScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                        $v['branch_id'] = $actor->branch_id;
                        $branchProv = DB::table('pogi_branches as b')
                            ->join('provinces as p', 'b.province_id', '=', 'p.id')
                            ->where('b.id', $actor->branch_id)
                            ->value('p.name');
                        if (!empty($branchProv)) {
                            $v['province'] = $branchProv;
                        }
                    } else {
                        // Admin PIC tidak boleh memindahkan dokter ke cabang lain saat menyunting provinsi
                        $v['branch_id'] = $targetDoc->branch_id;
                        $v['_preserve_branch'] = true;
                        if (!empty($targetDoc->province_id)) {
                            $currentProvName = DB::table('provinces')->where('id', $targetDoc->province_id)->value('name');
                            if (!empty($currentProvName)) {
                                $v['province'] = $currentProvName;
                            }
                        }
                    }
                    unset($v['assigned_pic_id'], $v['assigned_to']);
                }
            } elseif ($type === 'institution' && !$scopeService->isNational($actor)) {
                $actorScope = $scopeService->resolveScope($actor);
                $targetInst = DB::table('institutions')->where('id', $id)->first();
                if ($actorScope !== \App\Domain\Services\AccessScopeService::SCOPE_BRANCH
                    || empty($actor?->branch_id)
                    || !$targetInst
                    || (string) ($targetInst->branch_id ?? '') !== (string) $actor->branch_id) {
                    return response()->json(['success' => false, 'message' => 'Akses ditolak: Faskes berada di luar cakupan peran Anda.'], 403);
                }
                $v['branch_id'] = $actor->branch_id;
                $branchProv = DB::table('pogi_branches as b')
                    ->join('provinces as p', 'b.province_id', '=', 'p.id')
                    ->where('b.id', $actor->branch_id)
                    ->value('p.name');
                if (!empty($branchProv)) {
                    $v['province'] = $branchProv;
                }
            } elseif (in_array($type, ['event', 'category', 'branch'], true) && !$scopeService->isNational($actor)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Master Cabang, Event, dan Kategori SKP hanya dapat diubah oleh Pengurus Pusat (Nasional).'], 403);
            }

            $this->manageRepo->updateEntity($type, $id, $v, Auth::id());
            return response()->json(['success' => true]);
        } catch (ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => $ve->getMessage(),
                'errors' => $ve->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error("Failed to update entity {$type} {$id}: " . $e->getMessage(), [
                'exception' => $e,
                'payload' => $request->except(['plataran_sehat_password', 'password']),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui data. Silakan periksa isian lalu coba lagi.',
            ], 500);
        }
    }

    /**
     * Hapus entitas master dari basis data melalui Model/Repository.
     */
    public function destroy(Request $request, string $type, string $id): JsonResponse
    {
        $allowedDeletePerms = ['btn.manage.delete'];
        if (in_array($type, ['doctor', 'institution', 'branch', 'event', 'category', 'user'], true)) {
            $allowedDeletePerms[] = "btn.manage.{$type}.delete";
        }
        if ($denied = $this->denyUnlessPermission($allowedDeletePerms)) {
            return $denied;
        }
        try {
            if (!in_array($type, ['doctor', 'institution', 'branch', 'event', 'category', 'user'], true)) {
                return response()->json(['success' => false, 'message' => 'Tipe entitas tidak valid.'], 422);
            }

            if ($type === 'user' && (string) Auth::id() === (string) $id) {
                return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus akun Anda sendiri yang sedang login.'], 422);
            }

            $actor = Auth::user();
            $scopeService = app(\App\Domain\Services\AccessScopeService::class);
            if ($type === 'user') {
                $targetUser = \App\Models\User::find($id);
                if ($targetUser) {
                    $guard = $scopeService->validateUserMutation($actor, $targetUser);
                    if (!$guard['allowed']) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Akses ditolak: ' . ($guard['message'] ?? 'Tidak berwenang menghapus akun ini.'),
                        ], 403);
                    }
                }
            } elseif ($type === 'doctor' && !$scopeService->isNational($actor)) {
                $targetDoc = DB::table('doctors')->where('id', $id)->whereNull('deleted_at')->first();
                if (!$targetDoc || !$scopeService->canAccessDoctor($actor, $targetDoc)) {
                    return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan peran Anda.'], 403);
                }
            } elseif ($type === 'institution' && !$scopeService->isNational($actor)) {
                $actorScope = $scopeService->resolveScope($actor);
                $targetInst = DB::table('institutions')->where('id', $id)->first();
                if ($actorScope !== \App\Domain\Services\AccessScopeService::SCOPE_BRANCH
                    || empty($actor?->branch_id)
                    || !$targetInst
                    || (string) ($targetInst->branch_id ?? '') !== (string) $actor->branch_id) {
                    return response()->json(['success' => false, 'message' => 'Akses ditolak: Faskes berada di luar cakupan peran Anda.'], 403);
                }
                $v['branch_id'] = $actor->branch_id;
                $branchProv = DB::table('pogi_branches as b')
                    ->join('provinces as p', 'b.province_id', '=', 'p.id')
                    ->where('b.id', $actor->branch_id)
                    ->value('p.name');
                if (!empty($branchProv)) {
                    $v['province'] = $branchProv;
                }
            } elseif (in_array($type, ['event', 'category', 'branch'], true) && !$scopeService->isNational($actor)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Master Cabang, Event, dan Kategori SKP hanya dapat dihapus oleh Pengurus Pusat (Nasional).'], 403);
            }

            $this->manageRepo->deleteEntity($type, $id, Auth::id());
            return response()->json(['success' => true]);
        } catch (ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => $ve->getMessage(),
                'errors' => $ve->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error("Failed to delete entity {$type} {$id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data. Silakan coba lagi.',
            ], 500);
        }
    }

    private function validateStore(Request $request, string $entityType): ?array
    {
        return match ($entityType) {
            'doctor' => $request->validate([
                'name' => ['required', 'string', 'max:200'],
                'specialization_title' => ['nullable', 'string', 'max:100'],
                'birth_place' => ['nullable', 'string', 'max:120'],
                'birth_date' => ['nullable', 'date'],
                'address' => ['nullable', 'string', 'max:500'],
                'npa_pogi' => ['nullable', 'string', 'max:50'],
                'nik' => ['nullable', 'string', 'max:64'],
                'str_number' => ['nullable', 'string', 'max:50'],
                'sip_number' => ['nullable', 'string', 'max:50'],
                'sip_expiry_date' => ['nullable', 'date'],
                'email' => ['nullable', 'email', 'max:150'],
                'province' => ['required', 'string', 'max:120'],
                'branch_id' => ['nullable', 'string', 'max:36'],
                'institution_id' => ['nullable', 'string', 'max:36'],
                'institution' => ['nullable', 'string', 'max:255'],
                'assigned_to' => ['nullable', 'string', 'max:150'],
                'assigned_pic_id' => ['nullable', 'string', 'max:36'],
                'phone' => ['nullable', 'string', 'max:30'],
                'status' => ['nullable', 'in:ACTIVE,INACTIVE,COMPLETE,INCOMPLETE,PENDING_REVIEW'],
                'is_active' => ['nullable', 'boolean'],
                'regulation_tier_code' => ['nullable', 'string', 'max:50'],
                'period_start' => ['nullable', 'string', 'max:50'],
                'period_end' => ['nullable', 'string', 'max:50'],
                'plataran_sehat_username' => ['nullable', 'string', 'max:150'],
                'plataran_sehat_password' => ['nullable', 'string', 'max:255'],
            ]),
            'institution' => $request->validate([
                'name' => ['required', 'string', 'max:200'],
                'code' => ['nullable', 'string', 'max:50'],
                'institution_type' => ['nullable', 'string', 'max:50'],
                'hospital_class' => ['nullable', 'string', 'max:10'],
                'province' => ['required', 'string', 'max:120'],
                'branch_id' => ['nullable', 'string', 'max:36'],
                'city' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:500'],
                'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,Aktif,Nonaktif,active,inactive'],
                'is_active' => ['nullable'],
            ]),
            'branch' => $request->validate([
                'branch_code' => ['required', 'string', 'max:30'],
                'branch_name' => ['required', 'string', 'max:150'],
                'province_id' => ['nullable', 'string', 'max:10'],
                'province' => ['nullable', 'string', 'max:120'],
                'chair_name' => ['nullable', 'string', 'max:200'],
                'chair_title' => ['nullable', 'string', 'max:200'],
                'contact_email' => ['nullable', 'email', 'max:150'],
                'contact_phone' => ['nullable', 'string', 'max:30'],
                'secretariat_address' => ['nullable', 'string', 'max:500'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            ]),
            'event' => $request->validate([
                'name' => ['required', 'string', 'max:250'],
                'category_id' => ['nullable', 'string', 'max:36'],
                'type' => ['nullable', 'string', 'max:50'],
                'credits' => ['required', 'numeric', 'min:0.5'],
                'organizer' => ['nullable', 'string', 'max:150'],
                'category' => ['nullable', 'string', 'max:120'],
                'date' => ['nullable', 'date'],
                'event_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                'registration_start_date' => array_values(array_filter([
                    'nullable',
                    'date',
                    $request->filled('date') ? 'before_or_equal:date' : null,
                ])),
                'registration_end_date' => array_values(array_filter([
                    'nullable',
                    'date',
                    $request->filled('registration_start_date') ? 'after_or_equal:registration_start_date' : null,
                    $request->filled('date') ? 'before_or_equal:date' : null,
                ])),
                'kemenkes_accreditation_number' => ['nullable', 'string', 'max:100'],
                'plataran_sehat_course_id' => ['nullable', 'string', 'max:100'],
                'is_active' => ['nullable', 'boolean'],
                'status' => ['nullable', 'string', 'max:30'],
            ], [
                'registration_start_date.before_or_equal' => 'Tanggal mulai pendaftaran tidak boleh melewati tanggal pelaksanaan.',
                'registration_end_date.after_or_equal' => 'Tanggal berakhir pendaftaran tidak boleh sebelum tanggal mulai pendaftaran.',
                'registration_end_date.before_or_equal' => 'Tanggal pelaksanaan harus sama dengan atau setelah tanggal berakhir pendaftaran.',
                'event_time.regex' => 'Format jam pelaksanaan tidak valid (gunakan HH:MM).',
            ]),
            'category' => $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'type' => ['required', 'string', 'max:50'],
                'default_credit_value' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string', 'max:500'],
                'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,active,inactive'],
                'is_active' => ['nullable', 'boolean'],
            ]),
            'user' => $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'phone_number' => ['nullable', 'string', 'max:30'],
                'role' => ['required', 'string', 'max:50'],
                'branch_id' => ['nullable', 'string', 'max:36'],
                'account_status' => ['nullable', 'in:ACTIVE,INACTIVE,BLOCK'],
                'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/'],
            ], [
                'email.unique' => 'Email sudah terdaftar pada sistem.',
                'password.required' => 'Password wajib diisi untuk pengguna baru.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'password.regex' => 'Password harus mengandung huruf besar, huruf kecil, dan angka.',
            ]),
            default => null,
        };
    }

    private function validateUpdate(Request $request, string $type, string $id): ?array
    {
        return match ($type) {
            'doctor' => $request->validate([
                'name' => ['required', 'string', 'max:200'],
                'specialization_title' => ['nullable', 'string', 'max:100'],
                'birth_place' => ['nullable', 'string', 'max:120'],
                'birth_date' => ['nullable', 'date'],
                'address' => ['nullable', 'string', 'max:500'],
                'npa_pogi' => ['nullable', 'string', 'max:50'],
                'nik' => ['nullable', 'string', 'max:64'],
                'str_number' => ['nullable', 'string', 'max:50'],
                'sip_number' => ['nullable', 'string', 'max:50'],
                'sip_expiry_date' => ['nullable', 'date'],
                'email' => ['nullable', 'email', 'max:150'],
                'province' => ['required', 'string', 'max:120'],
                'branch_id' => ['nullable', 'string', 'max:36'],
                'institution_id' => ['nullable', 'string', 'max:36'],
                'institution' => ['nullable', 'string', 'max:255'],
                'assigned_to' => ['nullable', 'string', 'max:150'],
                'assigned_pic_id' => ['nullable', 'string', 'max:36'],
                'phone' => ['nullable', 'string', 'max:30'],
                'status' => ['nullable', 'in:ACTIVE,INACTIVE,COMPLETE,INCOMPLETE,PENDING_REVIEW'],
                'is_active' => ['nullable', 'boolean'],
                'regulation_tier_code' => ['nullable', 'string', 'max:50'],
                'period_start' => ['nullable', 'string', 'max:50'],
                'period_end' => ['nullable', 'string', 'max:50'],
                'plataran_sehat_username' => ['nullable', 'string', 'max:150'],
                'plataran_sehat_password' => ['nullable', 'string', 'max:255'],
            ]),
            'institution' => $request->validate([
                'name' => ['required', 'string', 'max:200'],
                'code' => ['nullable', 'string', 'max:50'],
                'institution_type' => ['nullable', 'string', 'max:50'],
                'hospital_class' => ['nullable', 'string', 'max:10'],
                'province' => ['required', 'string', 'max:120'],
                'branch_id' => ['nullable', 'string', 'max:36'],
                'city' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:500'],
                'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,Aktif,Nonaktif,active,inactive'],
                'is_active' => ['nullable'],
            ]),
            'branch' => $request->validate([
                'branch_code' => ['required', 'string', 'max:30'],
                'branch_name' => ['required', 'string', 'max:150'],
                'province_id' => ['nullable', 'string', 'max:10'],
                'province' => ['nullable', 'string', 'max:120'],
                'chair_name' => ['nullable', 'string', 'max:200'],
                'chair_title' => ['nullable', 'string', 'max:200'],
                'contact_email' => ['nullable', 'email', 'max:150'],
                'contact_phone' => ['nullable', 'string', 'max:30'],
                'secretariat_address' => ['nullable', 'string', 'max:500'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            ]),
            'event' => $request->validate([
                'name' => ['required', 'string', 'max:250'],
                'category_id' => ['nullable', 'string', 'max:36'],
                'type' => ['nullable', 'string', 'max:50'],
                'credits' => ['required', 'numeric', 'min:0.5'],
                'organizer' => ['nullable', 'string', 'max:150'],
                'category' => ['nullable', 'string', 'max:120'],
                'date' => ['nullable', 'date'],
                'event_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                'registration_start_date' => array_values(array_filter([
                    'nullable',
                    'date',
                    $request->filled('date') ? 'before_or_equal:date' : null,
                ])),
                'registration_end_date' => array_values(array_filter([
                    'nullable',
                    'date',
                    $request->filled('registration_start_date') ? 'after_or_equal:registration_start_date' : null,
                    $request->filled('date') ? 'before_or_equal:date' : null,
                ])),
                'kemenkes_accreditation_number' => ['nullable', 'string', 'max:100'],
                'plataran_sehat_course_id' => ['nullable', 'string', 'max:100'],
                'is_active' => ['nullable', 'boolean'],
                'status' => ['nullable', 'string', 'max:30'],
            ], [
                'registration_start_date.before_or_equal' => 'Tanggal mulai pendaftaran tidak boleh melewati tanggal pelaksanaan.',
                'registration_end_date.after_or_equal' => 'Tanggal berakhir pendaftaran tidak boleh sebelum tanggal mulai pendaftaran.',
                'registration_end_date.before_or_equal' => 'Tanggal pelaksanaan harus sama dengan atau setelah tanggal berakhir pendaftaran.',
                'event_time.regex' => 'Format jam pelaksanaan tidak valid (gunakan HH:MM).',
            ]),
            'category' => $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'type' => ['required', 'string', 'max:50'],
                'default_credit_value' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string', 'max:500'],
                'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,active,inactive'],
                'is_active' => ['nullable', 'boolean'],
            ]),
            'user' => $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
                'phone_number' => ['nullable', 'string', 'max:30'],
                'role' => ['required', 'string', 'max:50'],
                'branch_id' => ['nullable', 'string', 'max:36'],
                'account_status' => ['required', 'in:ACTIVE,INACTIVE,BLOCK'],
                'password' => ['nullable', 'string', 'min:8', 'max:100', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/'],
            ], [
                'email.unique' => 'Email sudah terdaftar pada pengguna lain.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'password.regex' => 'Password harus mengandung huruf besar, huruf kecil, dan angka.',
            ]),
            default => null,
        };
    }

    /**
     * Dapatkan konfigurasi regulasi & komposisi SKP Dokter dan Dokter Spesialis (KMK 1111/2026).
     */
    public function getSettings(): JsonResponse
    {
        $settings = \App\Models\SkpRegulationSetting::getActiveSettings();
        return response()->json([
            'success' => true,
            'settings' => $settings,
        ]);
    }

    /**
     * Perbarui konfigurasi regulasi & komposisi SKP Dokter dan Dokter Spesialis (KMK 1111/2026).
     */
    public function updateSettings(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnlessPermission('btn.manage.settings_save')) {
            return $denied;
        }
        $validated = $request->validate([
            'regulation_name' => 'required|string|max:150',
            'target_total_credits' => 'required|numeric|min:1',
            'cycle_years' => 'nullable|integer|min:1|max:10',
            'pct_pelayanan' => 'required|numeric|min:0|max:100',
            'target_pelayanan_credits' => 'required|numeric|min:0',
            'max_pct_pelayanan' => 'nullable|numeric|min:0|max:100',
            'pct_pembelajaran' => 'required|numeric|min:0|max:100',
            'target_pembelajaran_credits' => 'required|numeric|min:0',
            'max_pct_pembelajaran' => 'nullable|numeric|min:0|max:100',
            'pct_pengabdian' => 'required|numeric|min:0|max:100',
            'target_pengabdian_credits' => 'required|numeric|min:0',
            'max_pct_pengabdian' => 'nullable|numeric|min:0|max:100',
            'max_pct_flexibility' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string',
        ]);

        $pctPel = (float) $validated['pct_pelayanan'];
        $pctPemb = (float) $validated['pct_pembelajaran'];
        $pctPeng = (float) $validated['pct_pengabdian'];
        if (($pctPel + $pctPemb + $pctPeng) > 100.01) {
            return response()->json([
                'success' => false,
                'message' => 'Total persentase minimum tiga ranah (Pelayanan + Pembelajaran + Pengabdian) tidak boleh melebihi 100%.',
            ], 422);
        }

        $tgtTotal = (float) $validated['target_total_credits'];
        $tgtPel = (float) $validated['target_pelayanan_credits'];
        $tgtPemb = (float) $validated['target_pembelajaran_credits'];
        $tgtPeng = (float) $validated['target_pengabdian_credits'];
        if (($tgtPel + $tgtPemb + $tgtPeng) > ($tgtTotal + 0.01)) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah minimum kredit SKP ketiga ranah tidak boleh melebihi Total Target SKP.',
            ], 422);
        }

        $settings = \App\Models\SkpRegulationSetting::getActiveSettings();
        $oldValues = $settings->toArray();

        $settings->regulation_name = $validated['regulation_name'];
        $settings->target_total_credits = (float) $validated['target_total_credits'];
        if (array_key_exists('cycle_years', $validated) && $validated['cycle_years'] !== null) {
            $settings->cycle_years = (int) $validated['cycle_years'];
        }
        $settings->pct_pelayanan = (float) $validated['pct_pelayanan'];
        $settings->target_pelayanan_credits = (float) $validated['target_pelayanan_credits'];
        if (array_key_exists('max_pct_pelayanan', $validated) && $validated['max_pct_pelayanan'] !== null) {
            $settings->max_pct_pelayanan = max((float) $validated['pct_pelayanan'], (float) $validated['max_pct_pelayanan']);
        }
        $settings->pct_pembelajaran = (float) $validated['pct_pembelajaran'];
        $settings->target_pembelajaran_credits = (float) $validated['target_pembelajaran_credits'];
        if (array_key_exists('max_pct_pembelajaran', $validated) && $validated['max_pct_pembelajaran'] !== null) {
            $settings->max_pct_pembelajaran = max((float) $validated['pct_pembelajaran'], (float) $validated['max_pct_pembelajaran']);
        }
        $settings->pct_pengabdian = (float) $validated['pct_pengabdian'];
        $settings->target_pengabdian_credits = (float) $validated['target_pengabdian_credits'];
        if (array_key_exists('max_pct_pengabdian', $validated) && $validated['max_pct_pengabdian'] !== null) {
            $settings->max_pct_pengabdian = max((float) $validated['pct_pengabdian'], (float) $validated['max_pct_pengabdian']);
        }
        if (array_key_exists('max_pct_flexibility', $validated) && $validated['max_pct_flexibility'] !== null) {
            $settings->max_pct_flexibility = (float) $validated['max_pct_flexibility'];
        }
        if ($request->has('description')) {
            $descVal = $validated['description'] !== null ? trim((string) $validated['description']) : null;
            $settings->description = $descVal === '' ? null : $descVal;
        }
        $settings->updated_by = Auth::user()?->full_name ?? Auth::user()?->name ?? 'SUPER_ADMIN';
        $settings->save();

        // Audit log
        try {
            DB::table('audit_logs')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'user_id' => Auth::id(),
                'action' => 'UPDATE_SKP_REGULATION_SETTINGS',
                'entity_name' => 'skp_regulation_settings',
                'entity_id' => (string) $settings->id,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode($settings->toArray()),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // non-fatal
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan komposisi SKP Dokter & Dokter Spesialis (KMK No. HK.01.07/MENKES/1111/2026) berhasil diperbarui.',
            'settings' => $settings,
        ]);
    }

    /**
     * Endpoint API fleksibel untuk integrasi front-end.
     */
    public function handleRegulationSettingsApi(Request $request): JsonResponse
    {
        if ($request->isMethod('post')) {
            return $this->updateSettings($request);
        }
        return $this->getSettings();
    }

    /**
     * Server-side paginated endpoint Master Data (doctor, institution, event, category, user) untuk skalabilitas.
     */
    public function paginatedMaster(Request $request, string $entity): JsonResponse
    {
        $entity = strtolower(trim($entity));
        $user = Auth::user();
        $roleStr = $this->resolveActorRoleValue();

        $permMap = [
            'doctor' => ['menu.manage.doctor', 'menu.manage'],
            'institution' => ['menu.manage.institution', 'menu.manage'],
            'branch' => ['menu.manage.branch', 'menu.manage'],
            'event' => ['menu.manage.event', 'menu.manage'],
            'category' => ['menu.manage.category', 'menu.manage'],
            'user' => ['menu.manage.user'],
        ];

        if (!isset($permMap[$entity])) {
            return response()->json(['success' => false, 'message' => 'Entitas master tidak dikenali.'], 404);
        }

        if (!\App\Support\Rbac::can($permMap[$entity], $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak untuk entitas ini.'], 403);
        }

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);

        if ($entity === 'user' && $userScope !== \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL) {
            return response()->json(['success' => false, 'message' => 'Hanya peran Nasional yang dapat mengakses daftar pengguna.'], 403);
        }

        $perPage = min(100, max(5, (int) $request->query('per_page', 25)));
        $q = trim((string) $request->query('q', ''));
        $escapedQ = addcslashes($q, '\\%_');
        $status = strtoupper(trim((string) $request->query('status', 'ALL')));
        $provinceFilter = trim((string) $request->query('province', 'ALL'));
        $typeFilter = trim((string) $request->query('type', 'ALL'));
        $roleFilter = trim((string) $request->query('role', 'ALL'));

        if ($entity === 'doctor') {
            $hasDoctorIsActiveCol = \Illuminate\Support\Facades\Schema::hasColumn('doctors', 'is_active');
            $docIsActiveExpr = $hasDoctorIsActiveCol
                ? 'COALESCE(doctors.is_active, doc_user.is_active, 1)'
                : 'COALESCE(doc_user.is_active, 1)';
            $query = DB::table('doctors')
                ->leftJoin('pogi_branches', 'doctors.branch_id', '=', 'pogi_branches.id')
                ->leftJoin('provinces', 'doctors.province_id', '=', 'provinces.id')
                ->leftJoin('institutions', 'doctors.primary_institution_id', '=', 'institutions.id')
                ->leftJoin('users as pic', 'doctors.assigned_pic_id', '=', 'pic.id')
                ->leftJoin('users as doc_user', 'doctors.user_id', '=', 'doc_user.id')
                ->leftJoin('doctor_skp_periods as period', function ($join) {
                    $join->on('doctors.id', '=', 'period.doctor_id')->where('period.is_active', true);
                })
                ->whereNull('doctors.deleted_at')
                ->select(
                    'doctors.id',
                    'doctors.full_name as name',
                    'doctors.specialization_title',
                    'doctors.npa_pogi',
                    'doctors.npa_pogi as pogiId',
                    'doctors.str_number',
                    'doctors.str_number as strNumber',
                    'doctors.sip_number',
                    'doctors.sip_expiry_date',
                    'doctors.email',
                    'doctors.whatsapp_number as phone',
                    'doctors.plataran_sehat_username',
                    'doctors.birth_place',
                    'doctors.birth_date',
                    'doctors.address',
                    'period.achieved_pelayanan_credits as pelAchieved',
                    'period.achieved_pengabdian_credits as pengAchieved',
                    'period.achieved_pembelajaran_credits as pembAchieved',
                    DB::raw($docIsActiveExpr . ' as doc_is_active'),
                    'doctors.status as compliance_status',
                    'doctors.branch_id',
                    'doctors.province_id',
                    'doctors.primary_institution_id',
                    'doctors.assigned_pic_id',
                    'pogi_branches.branch_name as branch',
                    'provinces.name as province',
                    'institutions.name as hospital',
                    'institutions.name as institution',
                    'pic.full_name as assigned_to',
                    'pic.full_name as assigned_pic_name',
                    'period.start_date as period_start',
                    'period.end_date as period_end',
                    'period.achieved_total_credits as total_skp',
                    'doctors.updated_at'
                );

            $scopeService->applyDoctorQueryScope($query, $user, 'doctors');

            if ($q !== '') {
                $query->where(function ($sub) use ($escapedQ) {
                    $sub->where('doctors.full_name', 'like', "%{$escapedQ}%")
                        ->orWhere('doctors.npa_pogi', 'like', "%{$escapedQ}%")
                        ->orWhere('doctors.str_number', 'like', "%{$escapedQ}%")
                        ->orWhere('doctors.email', 'like', "%{$escapedQ}%");
                });
            }
            if ($provinceFilter !== '' && strtoupper($provinceFilter) !== 'ALL') {
                $query->where(function ($sub) use ($provinceFilter) {
                    $sub->where('pogi_branches.branch_name', $provinceFilter)
                        ->orWhere('provinces.name', $provinceFilter);
                });
            }
            if ($status === 'ACTIVE') {
                $query->whereRaw($docIsActiveExpr . ' = 1');
            } elseif ($status === 'INACTIVE') {
                $query->whereRaw($docIsActiveExpr . ' = 0');
            } elseif (in_array($status, ['COMPLETE', 'INCOMPLETE'], true)) {
                $query->where('doctors.status', $status);
            }
            $paginator = $query->orderBy('doctors.full_name')->paginate($perPage);
            $items = collect($paginator->items())->map(function ($row) {
                $isActive = (bool) ($row->doc_is_active ?? true);
                $row->is_active = $isActive;
                $row->status = $isActive ? 'Active' : 'Non-Active';
                $row->raw_status = $isActive ? 'ACTIVE' : 'INACTIVE';
                return $row;
            })->all();
        } elseif ($entity === 'institution') {
            $query = DB::table('institutions')
                ->leftJoin('provinces', 'institutions.province_id', '=', 'provinces.id')
                ->leftJoin('pogi_branches', 'institutions.branch_id', '=', 'pogi_branches.id')
                ->select(
                    'institutions.*',
                    'institutions.institution_type as type',
                    'provinces.name as province_name',
                    'provinces.name as province',
                    'pogi_branches.branch_name'
                );
            if ($userScope === \App\Domain\Services\AccessScopeService::SCOPE_BRANCH) {
                if (empty($user?->branch_id)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('institutions.branch_id', $user->branch_id);
                }
            } elseif ($userScope !== \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL) {
                $scopeService->applyBranchColumnScope($query, $user, 'institutions.branch_id');
            }
            if ($q !== '') {
                $query->where(fn ($sub) => $sub->where('institutions.name', 'like', "%{$escapedQ}%")->orWhere('institutions.city', 'like', "%{$escapedQ}%")->orWhere('institutions.code', 'like', "%{$escapedQ}%"));
            }
            if ($provinceFilter !== '' && strtoupper($provinceFilter) !== 'ALL') {
                $query->where(function ($sub) use ($provinceFilter) {
                    $sub->where('pogi_branches.branch_name', $provinceFilter)
                        ->orWhere('provinces.name', $provinceFilter);
                });
            }
            if ($typeFilter !== '' && strtoupper($typeFilter) !== 'ALL') {
                $query->where('institutions.institution_type', $typeFilter);
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('institutions', 'is_active')) {
                if ($status === 'ACTIVE') {
                    $query->where('institutions.is_active', true);
                } elseif ($status === 'INACTIVE') {
                    $query->where('institutions.is_active', false);
                }
            }
            $paginator = $query->orderBy('institutions.name')->paginate($perPage);
            $instItems = collect($paginator->items());
            $instIds = $instItems->pluck('id')->all();
            $instDocCounts = !empty($instIds)
                ? DB::table('doctors')
                    ->select('primary_institution_id', DB::raw('COUNT(*) as cnt'))
                    ->whereNull('deleted_at')
                    ->whereIn('primary_institution_id', $instIds)
                    ->groupBy('primary_institution_id')
                    ->pluck('cnt', 'primary_institution_id')
                : collect();
            $items = $instItems->map(function ($row) use ($instDocCounts) {
                $row->doctorsCount = (int) ($instDocCounts[$row->id] ?? 0);
                $row->lastActivity = $row->updated_at
                    ? \Carbon\Carbon::parse($row->updated_at)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
                    : '-';
                return $row;
            })->all();
        } elseif ($entity === 'branch') {
            $query = DB::table('pogi_branches as b')
                ->leftJoin('provinces as prov', 'b.province_id', '=', 'prov.id')
                ->select('b.*', 'prov.name as province_name');
            if (!$scopeService->isNational($user)) {
                $scopeService->applyBranchColumnScope($query, $user, 'b.id');
            }
            if ($q !== '') {
                $query->where(fn ($sub) => $sub->where('b.branch_name', 'like', "%{$escapedQ}%")
                    ->orWhere('b.branch_code', 'like', "%{$escapedQ}%")
                    ->orWhere('b.chair_name', 'like', "%{$escapedQ}%")
                    ->orWhere('b.contact_email', 'like', "%{$escapedQ}%"));
            }
            $paginator = $query->orderBy('b.branch_name')->paginate($perPage);
            $branchItems = collect($paginator->items());
            $branchIds = $branchItems->pluck('id')->all();
            $branchDocCounts = !empty($branchIds)
                ? DB::table('doctors')
                    ->select('branch_id', DB::raw('COUNT(*) as cnt'))
                    ->whereNull('deleted_at')
                    ->whereIn('branch_id', $branchIds)
                    ->groupBy('branch_id')
                    ->pluck('cnt', 'branch_id')
                : collect();
            $branchInstCounts = !empty($branchIds)
                ? DB::table('institutions')
                    ->select('branch_id', DB::raw('COUNT(*) as cnt'))
                    ->whereIn('branch_id', $branchIds)
                    ->groupBy('branch_id')
                    ->pluck('cnt', 'branch_id')
                : collect();
            $items = $branchItems->map(function ($row) use ($branchDocCounts, $branchInstCounts) {
                $row->doctor_count = (int) ($branchDocCounts[$row->id] ?? 0);
                $row->institutions_count = (int) ($branchInstCounts[$row->id] ?? 0);
                return $row;
            })->all();
        } elseif ($entity === 'event') {
            $query = DB::table('skp_events')
                ->leftJoin('event_categories', 'skp_events.category_id', '=', 'event_categories.id')
                ->select(
                    'skp_events.id',
                    'skp_events.category_id',
                    'skp_events.title as name',
                    'skp_events.title',
                    'skp_events.event_date as date',
                    'skp_events.event_time',
                    'skp_events.registration_start_date',
                    'skp_events.registration_end_date',
                    'skp_events.is_active',
                    'skp_events.credit_value as credits',
                    'skp_events.credit_value as creditsDisplay',
                    'skp_events.organizer',
                    'skp_events.kemenkes_accreditation_number',
                    'skp_events.plataran_sehat_course_id',
                    'event_categories.name as category',
                    'event_categories.domain as type'
                );
            if ($q !== '') {
                $query->where(fn ($sub) => $sub->where('skp_events.title', 'like', "%{$escapedQ}%")->orWhere('event_categories.name', 'like', "%{$escapedQ}%"));
            }
            if ($typeFilter !== '' && strtoupper($typeFilter) !== 'ALL') {
                $query->where('event_categories.domain', strtoupper($typeFilter));
            }
            if ($status === 'DIBUKA') {
                $query->where('skp_events.is_active', true);
            } elseif (in_array($status, ['SELESAI', 'BERAKHIR', 'DITUTUP', 'NONAKTIF'], true)) {
                $todayDate = now()->toDateString();
                $query->where(function ($sub) use ($todayDate) {
                    $sub->where('skp_events.is_active', false)
                        ->orWhereDate('skp_events.event_date', '<', $todayDate);
                });
            }
            $paginator = $query->orderByDesc('skp_events.event_date')->paginate($perPage);
            $eventItems = collect($paginator->items());
            $eventIds = $eventItems->pluck('id')->all();
            $eventDoneCounts = !empty($eventIds)
                ? DB::table('skp_entries')
                    ->select('event_id', DB::raw('COUNT(DISTINCT doctor_id) as done_count'))
                    ->whereIn('event_id', $eventIds)
                    ->groupBy('event_id')
                    ->pluck('done_count', 'event_id')
                : collect();
            $items = $eventItems->map(function ($row) use ($eventDoneCounts) {
                $done = (int) ($eventDoneCounts[$row->id] ?? 0);
                $row->doctorsCompleted = $done;
                $row->doctors = $done . ' selesai';
                $row->status = ($row->is_active ?? true) ? 'Dibuka' : 'Ditutup';
                return $row;
            })->all();
        } elseif ($entity === 'category') {
            $query = DB::table('event_categories')
                ->select('event_categories.*', 'event_categories.domain as type');
            if ($q !== '') {
                $query->where('name', 'like', "%{$escapedQ}%");
            }
            if ($typeFilter !== '' && strtoupper($typeFilter) !== 'ALL') {
                $query->where('domain', strtoupper($typeFilter));
            }
            $paginator = $query->orderBy('name')->paginate($perPage);
            $items = collect($paginator->items())->map(function ($row) {
                $isActive = (bool) ($row->is_active ?? true);
                $row->status = $isActive ? 'ACTIVE' : 'INACTIVE';
                $row->standardSkp = ($row->default_credit_value ?? 2) . ' SKP';
                return $row;
            })->all();
        } else {
            $query = DB::table('users')
                ->leftJoin('pogi_branches', 'users.branch_id', '=', 'pogi_branches.id')
                ->whereNull('users.deleted_at')
                ->select(
                    'users.id',
                    'users.full_name as name',
                    'users.email',
                    'users.phone_number',
                    'users.role as raw_role',
                    'users.role',
                    'users.branch_id',
                    'users.is_active',
                    'users.account_status',
                    'users.created_at',
                    'users.last_login_at',
                    'users.email_verified_at',
                    'pogi_branches.branch_name'
                );
            if ($q !== '') {
                $query->where(fn ($sub) => $sub->where('users.full_name', 'like', "%{$escapedQ}%")->orWhere('users.email', 'like', "%{$escapedQ}%"));
            }
            if ($roleFilter !== '' && strtoupper($roleFilter) !== 'ALL') {
                $enumMapped = \App\Infrastructure\Persistence\Repositories\EloquentManageRepository::ROLE_ENUM_MAP[$roleFilter] ?? strtoupper($roleFilter);
                $query->where('users.role', $enumMapped);
            }
            if (in_array($status, ['ACTIVE', 'INACTIVE', 'BLOCK'], true)) {
                $query->where('users.account_status', $status);
            }
            $paginator = $query->orderBy('users.full_name')->paginate($perPage);
            $userItems = collect($paginator->items());
            $userIds = $userItems->pluck('id')->all();
            $assignedDocCounts = !empty($userIds)
                ? DB::table('doctors')->select('assigned_pic_id', DB::raw('COUNT(*) as cnt'))->whereNull('deleted_at')->whereIn('assigned_pic_id', $userIds)->groupBy('assigned_pic_id')->pluck('cnt', 'assigned_pic_id')
                : collect();
            $auditActionCounts = !empty($userIds)
                ? DB::table('audit_logs')->select('user_id', DB::raw('COUNT(*) as cnt'))->whereIn('user_id', $userIds)->groupBy('user_id')->pluck('cnt', 'user_id')
                : collect();
            $items = $userItems->map(function ($u) use ($assignedDocCounts, $auditActionCounts) {
                $u->role = \App\Infrastructure\Persistence\Repositories\EloquentManageRepository::ROLE_DISPLAY_MAP[$u->raw_role] ?? $u->raw_role;
                $u->created = $u->created_at ? \Carbon\Carbon::parse($u->created_at)->format('d M Y') : '-';
                $u->last_login = $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->format('d M Y, H:i') . ' WIB' : 'Belum Pernah';
                $u->email_verified = !empty($u->email_verified_at);
                $u->assigned_doctors_count = (int) ($assignedDocCounts[$u->id] ?? 0);
                $u->audit_actions_count = (int) ($auditActionCounts[$u->id] ?? 0);
                return $u;
            })->all();
        }

        return response()->json([
            'success' => true,
            'entity' => $entity,
            'data' => $items,
            'meta' => [
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Cegah error HTTP 500 dari constraint UNIQUE dengan memvalidasi duplikat sebelum insert/update dokter.
     */
    private function ensureUniqueDoctorIdentifiers(array $v, ?string $ignoreDoctorId = null): void
    {
        $errors = [];

        $strNumber = trim((string) ($v['str_number'] ?? ''));
        if ($strNumber !== '') {
            $exists = DB::table('doctors')
                ->whereNull('deleted_at')
                ->where('str_number', $strNumber)
                ->when($ignoreDoctorId, fn ($q) => $q->where('id', '!=', $ignoreDoctorId))
                ->exists();
            if ($exists) {
                $errors['str_number'] = ['Nomor STR sudah terdaftar pada dokter lain.'];
            }
        }

        $npa = trim((string) ($v['npa_pogi'] ?? ''));
        if ($npa !== '' && $npa !== '-') {
            $exists = DB::table('doctors')
                ->whereNull('deleted_at')
                ->where('npa_pogi', $npa)
                ->when($ignoreDoctorId, fn ($q) => $q->where('id', '!=', $ignoreDoctorId))
                ->exists();
            if ($exists) {
                $errors['npa_pogi'] = ['NPA POGI sudah terdaftar pada dokter lain.'];
            }
        }

        $rawNik = trim((string) ($v['nik'] ?? ''));
        if ($rawNik !== '' && !str_contains($rawNik, 'x') && !str_starts_with($rawNik, 'GCM1:')) {
            $nikHash = NikCipher::hash($rawNik);
            if ($nikHash !== '') {
                $exists = DB::table('doctors')
                    ->whereNull('deleted_at')
                    ->where('nik_hash', $nikHash)
                    ->when($ignoreDoctorId, fn ($q) => $q->where('id', '!=', $ignoreDoctorId))
                    ->exists();
                if ($exists) {
                    $errors['nik'] = ['NIK sudah terdaftar pada dokter lain.'];
                }
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }
}
