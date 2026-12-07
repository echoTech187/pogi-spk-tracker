<?php

namespace App\Http\Controllers;

use App\Infrastructure\Persistence\Repositories\EloquentManageRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
        $data = $this->manageRepo->getAllMasterData();
        $user = Auth::user();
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
        $data['canMutateMasterData'] = $data['canCreateMaster'] || $data['canImportMaster'] || $data['canEditMaster'] || $data['canDeleteMaster'];
        $data['rbacRoles'] = app(\App\Application\Services\RbacService::class)->getMatrix()['roles'] ?? [];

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
        if ($denied = $this->denyUnlessPermission(['btn.manage.create', 'btn.doctors.add'])) {
            return $denied;
        }
        try {
            $entityType = (string) $request->input('entity_type');
            $hasManageCreate = \App\Support\Rbac::can('btn.manage.create', Auth::user());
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

            if ($entityType === 'user') {
                $targetRole = strtoupper((string) ($v['role'] ?? ''));
                if ($targetRole === 'SUPER_ADMIN' && $this->resolveActorRoleValue() !== 'SUPER_ADMIN') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akses ditolak: Hanya Super Admin yang dapat membuat akun Super Admin.',
                    ], 403);
                }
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
        if ($denied = $this->denyUnlessPermission('btn.manage.import')) {
            return $denied;
        }
        $validated = $request->validate([
            'entity_type' => ['required', 'string', 'in:doctor,institution,event,category'],
            'rows' => ['required', 'array', 'min:1'],
        ]);

        $entityType = $validated['entity_type'];
        $rows = $validated['rows'];
        $actorId = Auth::id();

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

                try {
                    $item = $this->manageRepo->createEntity($entityType, $cleanRow, $actorId);
                    $createdItems[] = $item;
                    $successCount++;
                } catch (\Throwable $e) {
                    $failedCount++;
                    $errors[] = "Baris " . ($index + 1) . " ({$cleanRow['name']}): " . $e->getMessage();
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
                    $cleanK = strtolower(trim(str_replace(['_', '-', '.', ' '], '', (string) $k)));
                    $cleanAlias = strtolower(trim(str_replace(['_', '-', '.', ' '], '', (string) $alias)));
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
            $name = $find(['name', 'nama', 'namars', 'namarumahsakit', 'namafaskes', 'faskes']);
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
            $name = $find(['name', 'title', 'nama', 'judul', 'judulkegiatan', 'namaevent']);
            $credits = (float) ($find(['credits', 'credit_value', 'nilaikredit', 'skp', 'nilaiskp']) ?? 2.0);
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
                'registration_start_date' => $find(['registration_start_date', 'tanggalmulaipendaftaran', 'mulaidaftar', 'start_date']),
                'registration_end_date' => $find(['registration_end_date', 'tanggalberakhirpendaftaran', 'tutupdaftar', 'end_date']),
                'organizer' => $find(['organizer', 'penyelenggara']) ?? 'PP POGI',
                'kemenkes_accreditation_number' => $find(['kemenkes_accreditation_number', 'noakreditasi', 'akreditasi']),
                'plataran_sehat_course_id' => $find(['plataran_sehat_course_id', 'courseid', 'courseidplataransehat']),
            ];
        }

        if ($entityType === 'category') {
            $name = $find(['name', 'nama', 'namakategori', 'kategori']);
            $domain = strtoupper((string) ($find(['type', 'domain', 'ranah', 'ranahskp']) ?? 'PEMBELAJARAN'));
            if (!in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN'], true)) {
                $domain = 'PEMBELAJARAN';
            }
            $defCredits = (float) ($find(['default_credit_value', 'credits', 'nilaikredit', 'standarnilaiskp', 'nilaiskp']) ?? 2.0);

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
        if ($denied = $this->denyUnlessPermission('btn.manage.edit')) {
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

        $actorRole = $this->resolveActorRoleValue();
        $targetCurrentRole = $targetUser->role instanceof \App\Domain\Entities\SystemRole
            ? $targetUser->role->value
            : strtoupper((string) ($targetUser->role ?? ''));
        $requestedRole = strtoupper((string) ($v['role'] ?? ''));
        if (($targetCurrentRole === 'SUPER_ADMIN' || $requestedRole === 'SUPER_ADMIN') && $actorRole !== 'SUPER_ADMIN') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Super Admin yang dapat mengelola akun atau peran Super Admin.',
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
        if ($denied = $this->denyUnlessPermission('btn.manage.edit')) {
            return $denied;
        }
        try {
            $v = $this->validateUpdate($request, $type, $id);
            if ($v === null) {
                return response()->json(['success' => false, 'message' => 'Tipe entitas tidak valid.'], 422);
            }

            if ($type === 'user') {
                $targetUser = \App\Models\User::find($id);
                $actorRole = $this->resolveActorRoleValue();
                $targetCurrentRole = $targetUser?->role instanceof \App\Domain\Entities\SystemRole
                    ? $targetUser->role->value
                    : strtoupper((string) ($targetUser?->role ?? ''));
                $requestedRole = strtoupper((string) ($v['role'] ?? ''));
                if (($targetCurrentRole === 'SUPER_ADMIN' || $requestedRole === 'SUPER_ADMIN') && $actorRole !== 'SUPER_ADMIN') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akses ditolak: Hanya Super Admin yang dapat mengubah akun atau peran Super Admin.',
                    ], 403);
                }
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
        if ($denied = $this->denyUnlessPermission('btn.manage.delete')) {
            return $denied;
        }
        try {
            if (!in_array($type, ['doctor', 'institution', 'event', 'category', 'user'], true)) {
                return response()->json(['success' => false, 'message' => 'Tipe entitas tidak valid.'], 422);
            }

            if ($type === 'user' && (string) Auth::id() === (string) $id) {
                return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus akun Anda sendiri yang sedang login.'], 422);
            }

            if ($type === 'user') {
                $targetUser = \App\Models\User::find($id);
                $targetCurrentRole = $targetUser?->role instanceof \App\Domain\Entities\SystemRole
                    ? $targetUser->role->value
                    : strtoupper((string) ($targetUser?->role ?? ''));
                if ($targetCurrentRole === 'SUPER_ADMIN' && $this->resolveActorRoleValue() !== 'SUPER_ADMIN') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akses ditolak: Hanya Super Admin yang dapat menghapus akun Super Admin.',
                    ], 403);
                }
            }

            $this->manageRepo->deleteEntity($type, $id, Auth::id());
            return response()->json(['success' => true]);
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
                'city' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:500'],
                'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,Aktif,Nonaktif,active,inactive'],
                'is_active' => ['nullable'],
            ]),
            'event' => $request->validate([
                'name' => ['required', 'string', 'max:250'],
                'category_id' => ['nullable', 'string', 'max:36'],
                'type' => ['nullable', 'string', 'max:50'],
                'credits' => ['required', 'numeric', 'min:0.5'],
                'organizer' => ['nullable', 'string', 'max:150'],
                'category' => ['nullable', 'string', 'max:120'],
                'date' => ['nullable', 'date'],
                'event_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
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
                'city' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:500'],
                'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE,Aktif,Nonaktif,active,inactive'],
                'is_active' => ['nullable'],
            ]),
            'event' => $request->validate([
                'name' => ['required', 'string', 'max:250'],
                'category_id' => ['nullable', 'string', 'max:36'],
                'type' => ['nullable', 'string', 'max:50'],
                'credits' => ['required', 'numeric', 'min:0.5'],
                'organizer' => ['nullable', 'string', 'max:150'],
                'category' => ['nullable', 'string', 'max:120'],
                'date' => ['nullable', 'date'],
                'event_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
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
            ]),
            'user' => $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $id],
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
            'pct_pelayanan' => 'required|numeric|min:0|max:100',
            'target_pelayanan_credits' => 'required|numeric|min:0',
            'pct_pembelajaran' => 'required|numeric|min:0|max:100',
            'target_pembelajaran_credits' => 'required|numeric|min:0',
            'pct_pengabdian' => 'required|numeric|min:0|max:100',
            'target_pengabdian_credits' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $settings = \App\Models\SkpRegulationSetting::getActiveSettings();
        $oldValues = $settings->toArray();

        $settings->regulation_name = $validated['regulation_name'];
        $settings->target_total_credits = (float) $validated['target_total_credits'];
        $settings->pct_pelayanan = (float) $validated['pct_pelayanan'];
        $settings->target_pelayanan_credits = (float) $validated['target_pelayanan_credits'];
        $settings->pct_pembelajaran = (float) $validated['pct_pembelajaran'];
        $settings->target_pembelajaran_credits = (float) $validated['target_pembelajaran_credits'];
        $settings->pct_pengabdian = (float) $validated['pct_pengabdian'];
        $settings->target_pengabdian_credits = (float) $validated['target_pengabdian_credits'];
        if ($request->filled('description')) {
            $settings->description = $validated['description'];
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
}
