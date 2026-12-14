<?php

namespace App\Application\Services;

use App\Domain\Entities\SystemRole;
use App\Domain\Rbac\RbacCatalog;
use App\Models\RbacPermission;
use App\Models\RbacRole;
use App\Models\RbacRolePermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RbacService
{
    public const CACHE_KEY = 'rbac.matrix.v1';

    /** @var array|null Request-scoped memoized matrix */
    private ?array $memoizedMatrix = null;

    /** @var bool Prevent repeated bootstrap attempts within same request */
    private bool $bootstrappedInRequest = false;

    public function normalizeRoleCode(?string $role): string
    {
        $clean = strtoupper(trim((string) $role));
        $clean = str_replace([' ', '-', '/'], '_', $clean);

        return match ($clean) {
            'SUPER_ADMIN' => 'SUPER_ADMIN',
            'ADMIN_PUSAT' => 'ADMIN_PUSAT',
            'ADMIN_POGI', 'VERIFIKATOR', 'ADMIN_OPERASIONAL' => 'ADMIN_POGI',
            'ADMIN_CABANG' => 'ADMIN_CABANG',
            'DOKTER', 'USER_DOKTER', 'USER' => 'DOKTER',
            default => $clean !== '' ? $clean : 'GUEST',
        };
    }

    public function resolveUserRoleCode(?User $user): string
    {
        if (!$user) {
            return 'GUEST';
        }
        $raw = $user->role instanceof SystemRole ? $user->role->value : (string) ($user->role ?? '');
        return $this->normalizeRoleCode($raw);
    }

    public function clearCache(): void
    {
        $this->memoizedMatrix = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // non-fatal
        }
    }

    /**
     * Sinkronisasi katalog peran & izin default secara idempoten ke DB.
     * Menambahkan item katalog baru tanpa menimpa perubahan yang sudah dilakukan Admin.
     */
    private function catalogSignature(): string
    {
        $roleCodes = array_column(RbacCatalog::defaultRoles(), 'code');
        $permKeys = array_column(RbacCatalog::defaultPermissions(), 'key');
        return md5(implode('|', $roleCodes) . '::' . implode('|', $permKeys));
    }

    public function ensureBootstrapped(): bool
    {
        if ($this->bootstrappedInRequest) {
            return true;
        }

        $catalogSig = $this->catalogSignature();
        try {
            if (Cache::get('pogi_rbac_bootstrapped_v1') === $catalogSig) {
                $this->bootstrappedInRequest = true;
                return true;
            }
        } catch (\Throwable $e) {
            // ignore cache error
        }

        $now = now();
        $defaultRoles = RbacCatalog::defaultRoles();
        $defaultPermissions = RbacCatalog::defaultPermissions();

        try {
            $existingRoles = DB::table('rbac_roles')->pluck('code')->all();
            $existingPermMap = DB::table('rbac_permissions')->pluck('id', 'key')->all();
        } catch (\Throwable $e) {
            try {
                if (!Schema::hasTable('rbac_roles')) {
                    Schema::create('rbac_roles', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->uuid('id')->primary();
                        $table->string('code', 64)->unique();
                        $table->string('name', 120);
                        $table->text('description')->nullable();
                        $table->string('color', 32)->default('teal');
                        $table->string('scope_type', 16)->default('NATIONAL');
                        $table->boolean('is_system')->default(true);
                        $table->boolean('is_locked_full')->default(false);
                        $table->boolean('is_active')->default(true);
                        $table->integer('sort_order')->default(0);
                        $table->timestamps();
                    });
                }

                if (!Schema::hasTable('rbac_permissions')) {
                    Schema::create('rbac_permissions', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->uuid('id')->primary();
                        $table->string('key', 120)->unique();
                        $table->string('module', 80)->index();
                        $table->string('type', 32)->default('BUTTON')->index();
                        $table->string('label', 160);
                        $table->text('description')->nullable();
                        $table->json('ui_selectors')->nullable();
                        $table->string('route_pattern', 160)->nullable();
                        $table->boolean('is_system')->default(true);
                        $table->integer('sort_order')->default(0);
                        $table->timestamps();
                    });
                }

                if (!Schema::hasTable('rbac_role_permissions')) {
                    Schema::create('rbac_role_permissions', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->uuid('id')->primary();
                        $table->string('role_code', 64)->index();
                        $table->uuid('permission_id');
                        $table->boolean('allowed')->default(false);
                        $table->string('updated_by', 64)->nullable();
                        $table->timestamps();

                        $table->unique(['role_code', 'permission_id'], 'rbac_role_perm_unique');
                        $table->foreign('permission_id')
                            ->references('id')
                            ->on('rbac_permissions')
                            ->onDelete('cascade');
                    });
                }

                $existingRoles = DB::table('rbac_roles')->pluck('code')->all();
                $existingPermMap = DB::table('rbac_permissions')->pluck('id', 'key')->all();
            } catch (\Throwable $inner) {
                return false;
            }
        }
        $missingRoles = array_filter($defaultRoles, fn($r) => !in_array($r['code'], $existingRoles, true));
        $hasScopeColumn = Schema::hasColumn('rbac_roles', 'scope_type');

        foreach ($missingRoles as $r) {
            $roleRow = [
                'id' => (string) Str::uuid(),
                'code' => $r['code'],
                'name' => $r['name'],
                'description' => $r['description'],
                'color' => $r['color'],
                'is_system' => $r['is_system'],
                'is_locked_full' => $r['is_locked_full'],
                'is_active' => $r['is_active'],
                'sort_order' => $r['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasScopeColumn) {
                $roleRow['scope_type'] = $r['scope_type'] ?? 'NATIONAL';
            }
            DB::table('rbac_roles')->insertOrIgnore($roleRow);
        }

        $roleRecords = DB::table('rbac_roles')->select('code', 'is_locked_full')->get();
        $allRoleCodes = $roleRecords->pluck('code')->all();
        $roleLockedMap = $roleRecords->pluck('is_locked_full', 'code')->all();

        $insertedNewPermission = false;

        $newPermRows = [];
        $newPivotRows = [];
        foreach ($defaultPermissions as $p) {
            $key = $p['key'];
            if (!isset($existingPermMap[$key])) {
                $permId = (string) Str::uuid();
                $newPermRows[] = [
                    'id' => $permId,
                    'key' => $key,
                    'module' => $p['module'],
                    'type' => $p['type'],
                    'label' => $p['label'],
                    'description' => $p['description'],
                    'ui_selectors' => json_encode($p['ui_selectors'] ?? []),
                    'route_pattern' => $p['route_pattern'] ?? null,
                    'is_system' => true,
                    'sort_order' => $p['sort_order'] ?? 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $existingPermMap[$key] = $permId;
                $insertedNewPermission = true;

                foreach ($allRoleCodes as $roleCode) {
                    $isLockedFull = (bool) ($roleLockedMap[$roleCode] ?? false);
                    $allowed = $isLockedFull || in_array($roleCode, $p['default_roles'] ?? [], true);
                    $newPivotRows[] = [
                        'id' => (string) Str::uuid(),
                        'role_code' => $roleCode,
                        'permission_id' => $permId,
                        'allowed' => $allowed ? 1 : 0,
                        'updated_by' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }
        if (!empty($newPermRows)) {
            foreach (array_chunk($newPermRows, 100) as $chunk) {
                DB::table('rbac_permissions')->insertOrIgnore($chunk);
            }
        }
        if (!empty($newPivotRows)) {
            foreach (array_chunk($newPivotRows, 250) as $chunk) {
                DB::table('rbac_role_permissions')->insertOrIgnore($chunk);
            }
        }

        // Also ensure any missing role added just now gets rows for existing permissions
        if (!empty($missingRoles)) {
            $allPerms = DB::table('rbac_permissions')->get();
            $defaultRoleMapByKey = [];
            foreach ($defaultPermissions as $dp) {
                $defaultRoleMapByKey[$dp['key']] = $dp['default_roles'] ?? [];
            }

            $existingPairs = DB::table('rbac_role_permissions')
                ->select('role_code', 'permission_id')
                ->get()
                ->mapWithKeys(fn($row) => ["{$row->role_code}::{$row->permission_id}" => true])
                ->all();

            $rows = [];
            foreach ($missingRoles as $mr) {
                $rc = $mr['code'];
                $isLockedFull = (bool) ($mr['is_locked_full'] ?? false);
                foreach ($allPerms as $perm) {
                    if (isset($existingPairs["{$rc}::{$perm->id}"])) {
                        continue;
                    }
                    $allowed = $isLockedFull || in_array($rc, $defaultRoleMapByKey[$perm->key] ?? [], true);
                    $rows[] = [
                        'id' => (string) Str::uuid(),
                        'role_code' => $rc,
                        'permission_id' => $perm->id,
                        'allowed' => $allowed ? 1 : 0,
                        'updated_by' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if (!empty($rows)) {
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table('rbac_role_permissions')->insertOrIgnore($chunk);
                }
            }
        }

        if ($insertedNewPermission || !empty($missingRoles)) {
            try {
                Cache::forget(self::CACHE_KEY);
            } catch (\Throwable $e) {
                // non-fatal
            }
        }

        $this->bootstrappedInRequest = true;
        try {
            Cache::put('pogi_rbac_bootstrapped_v1', $catalogSig, 3600);
        } catch (\Throwable $e) {
            // non-fatal
        }
        return true;
    }

    /**
     * Ambil keseluruhan matriks RBAC (roles, permissions, dan matrix[roleCode][permKey] => bool).
     */
    public function getMatrix(): array
    {
        if ($this->memoizedMatrix !== null) {
            return $this->memoizedMatrix;
        }

        $expectedCount = count(RbacCatalog::defaultPermissions());

        try {
            $data = Cache::remember(self::CACHE_KEY, 300, function () use ($expectedCount) {
                $loaded = $this->loadMatrixFromDb();
                if (empty($loaded['roles']) || count($loaded['permissions']) < $expectedCount) {
                    if ($this->ensureBootstrapped()) {
                        $loaded = $this->loadMatrixFromDb();
                    }
                }
                return $loaded;
            });

            if (!empty($data['roles']) && count($data['permissions'] ?? []) >= $expectedCount) {
                $this->memoizedMatrix = $data;
                return $data;
            }

            // Cache lama terdeteksi (mis. izin baru ditambahkan ke RbacCatalog setelah deploy)
            Cache::forget(self::CACHE_KEY);
            Cache::forget('pogi_rbac_bootstrapped_v1');
            $this->bootstrappedInRequest = false;
        } catch (\Throwable $e) {
            // Fall through to bootstrap & fallback below
        }

        $hasDb = $this->ensureBootstrapped();
        if (!$hasDb) {
            $this->memoizedMatrix = $this->buildFallbackMatrix();
            return $this->memoizedMatrix;
        }

        try {
            $data = Cache::remember(self::CACHE_KEY, 300, fn () => $this->loadMatrixFromDb());
            $this->memoizedMatrix = $data;
            return $data;
        } catch (\Throwable $e) {
            $this->memoizedMatrix = $this->buildFallbackMatrix();
            return $this->memoizedMatrix;
        }
    }

    private function loadMatrixFromDb(): array
    {
        $roles = DB::table('rbac_roles')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn($r) => [
                'id' => $r->id,
                'code' => $r->code,
                'name' => $r->name,
                'description' => $r->description,
                'color' => $r->color ?: 'teal',
                'scope_type' => strtoupper((string) ($r->scope_type ?? 'NATIONAL')) ?: 'NATIONAL',
                'is_system' => (bool) $r->is_system,
                'is_locked_full' => (bool) $r->is_locked_full,
                'is_active' => (bool) $r->is_active,
                'sort_order' => (int) $r->sort_order,
            ])
            ->values()
            ->all();

        $permissions = DB::table('rbac_permissions')
            ->orderBy('sort_order')
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->map(function ($p) {
                $selectors = json_decode($p->ui_selectors ?? '[]', true);
                return [
                    'id' => $p->id,
                    'key' => $p->key,
                    'module' => $p->module,
                    'type' => $p->type,
                    'label' => $p->label,
                    'description' => $p->description,
                    'ui_selectors' => is_array($selectors) ? $selectors : [],
                    'route_pattern' => $p->route_pattern,
                    'is_system' => (bool) $p->is_system,
                    'sort_order' => (int) $p->sort_order,
                ];
            })
            ->values()
            ->all();

        $permIdToKey = [];
        foreach ($permissions as $p) {
            $permIdToKey[$p['id']] = $p['key'];
        }

        $matrix = [];
        $lockedRoleCodes = [];
        foreach ($roles as $r) {
            $rc = $r['code'];
            $matrix[$rc] = [];
            $lockedFull = (bool) $r['is_locked_full'];
            $lockedRoleCodes[$rc] = $lockedFull;
            foreach ($permissions as $p) {
                $matrix[$rc][$p['key']] = $lockedFull;
            }
        }

        $pivots = DB::table('rbac_role_permissions')->get(['role_code', 'permission_id', 'allowed']);
        foreach ($pivots as $pv) {
            $key = $permIdToKey[$pv->permission_id] ?? null;
            if ($key && isset($matrix[$pv->role_code])) {
                $matrix[$pv->role_code][$key] = !empty($lockedRoleCodes[$pv->role_code])
                    ? true
                    : (bool) $pv->allowed;
            }
        }

        return [
            'roles' => $roles,
            'permissions' => $permissions,
            'matrix' => $matrix,
        ];
    }

    private function buildFallbackMatrix(): array
    {
        $roles = RbacCatalog::defaultRoles();
        $permissions = array_map(function ($p) {
            $p['id'] = $p['key'];
            $p['is_system'] = true;
            return $p;
        }, RbacCatalog::defaultPermissions());

        $matrix = [];
        foreach ($roles as $r) {
            $rc = $r['code'];
            $matrix[$rc] = [];
            foreach ($permissions as $p) {
                $matrix[$rc][$p['key']] = $r['is_locked_full'] || in_array($rc, $p['default_roles'] ?? [], true);
            }
        }

        return [
            'roles' => $roles,
            'permissions' => $permissions,
            'matrix' => $matrix,
        ];
    }

    /**
     * Periksa apakah user memiliki minimal satu izin (mendukung sintaks OR: 'a|b' atau array ['a', 'b']).
     */
    public function can(?User $user, string|array $permissions): bool
    {
        if (!$user) {
            return false;
        }

        $roleCode = $this->resolveUserRoleCode($user);
        if ($roleCode === 'SUPER_ADMIN') {
            return true;
        }

        $data = $this->getMatrix();
        $roleInfo = collect($data['roles'])->firstWhere('code', $roleCode);
        if ($roleInfo && !empty($roleInfo['is_locked_full'])) {
            return true;
        }

        if ($roleInfo && empty($roleInfo['is_active'])) {
            return false;
        }

        $rolePerms = $data['matrix'][$roleCode] ?? [];
        $candidates = is_array($permissions)
            ? $permissions
            : preg_split('/[|,]/', (string) $permissions, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($candidates as $permKey) {
            $k = trim($permKey);
            if ($k !== '' && !empty($rolePerms[$k])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kembalikan peta izin { key => bool } untuk user tertentu.
     */
    public function getPermissionsForUser(?User $user): array
    {
        $data = $this->getMatrix();
        $roleCode = $this->resolveUserRoleCode($user);
        $roleInfo = collect($data['roles'])->firstWhere('code', $roleCode);
        $isLockedFull = $roleCode === 'SUPER_ADMIN' || !empty($roleInfo['is_locked_full']);
        $isActive = $roleInfo ? !empty($roleInfo['is_active']) : true;

        $out = [];
        $rolePerms = $data['matrix'][$roleCode] ?? [];
        foreach ($data['permissions'] as $p) {
            $key = $p['key'];
            if (!$user || !$isActive) {
                $out[$key] = false;
            } elseif ($isLockedFull) {
                $out[$key] = true;
            } else {
                $out[$key] = !empty($rolePerms[$key]);
            }
        }

        return $out;
    }

    /**
     * Aturan UI untuk di-inject ke window.AUTH_RBAC_RULES agar JS menyembunyikan/menampilkan elemen & selector kustom.
     */
    public function getUiRulesForUser(?User $user): array
    {
        $data = $this->getMatrix();
        $perms = $this->getPermissionsForUser($user);
        $rules = [];

        foreach ($data['permissions'] as $p) {
            $key = $p['key'];
            $rules[$key] = [
                'allowed' => (bool) ($perms[$key] ?? false),
                'type' => $p['type'],
                'selectors' => $p['ui_selectors'] ?? [],
            ];
        }

        return $rules;
    }

    /**
     * Kembalikan metadata peran saat ini untuk frontend shell.
     */
    public function getRoleMetaForUser(?User $user): array
    {
        $roleCode = $this->resolveUserRoleCode($user);
        $data = $this->getMatrix();
        $roleInfo = collect($data['roles'])->firstWhere('code', $roleCode);

        return [
            'code' => $roleCode,
            'name' => $roleInfo['name'] ?? $roleCode,
            'color' => $roleInfo['color'] ?? 'teal',
            'scope_type' => strtoupper((string) ($roleInfo['scope_type'] ?? ($roleCode === 'ADMIN_CABANG' ? 'BRANCH' : ($roleCode === 'ADMIN_POGI' ? 'PIC' : ($roleCode === 'DOKTER' ? 'SELF' : 'NATIONAL'))))),
            'is_locked_full' => (bool) ($roleInfo['is_locked_full'] ?? ($roleCode === 'SUPER_ADMIN')),
        ];
    }

    /**
     * Simpan perubahan batch matriks permission [role_code => [perm_key => bool]].
     */
    public function updateMatrix(array $changes, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();

        $rolesByCode = RbacRole::all()->keyBy('code');
        $permsByKey = RbacPermission::all()->keyBy('key');
        $now = now();
        $upsertRows = [];

        foreach ($changes as $roleCode => $permMap) {
            $normRole = $this->normalizeRoleCode($roleCode);
            $role = $rolesByCode->get($normRole);
            if (!$role || $role->is_locked_full) {
                continue; // Locked full-access role cannot be restricted
            }
            if (!is_array($permMap)) {
                continue;
            }

            foreach ($permMap as $permKey => $allowed) {
                $perm = $permsByKey->get(trim((string) $permKey));
                if (!$perm) {
                    continue;
                }

                $upsertRows[] = [
                    'id' => (string) Str::uuid(),
                    'role_code' => $normRole,
                    'permission_id' => $perm->id,
                    'allowed' => filter_var($allowed, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $updatedCount = count($upsertRows);
        if ($updatedCount > 0) {
            DB::table('rbac_role_permissions')->upsert(
                $upsertRows,
                ['role_code', 'permission_id'],
                ['allowed', 'updated_by', 'updated_at']
            );
        }

        $this->clearCache();
        $this->recordAudit($actorId, 'UPDATE_RBAC_MATRIX', 'rbac_role_permissions', null, [
            'updated_rules' => $updatedCount,
            'roles_affected' => array_keys($changes),
            'message' => "Memperbarui {$updatedCount} aturan hak akses pada Matriks RBAC.",
        ], $request);

        return [
            'updated_count' => $updatedCount,
            'matrix' => $this->getMatrix(),
        ];
    }

    /**
     * Terapkan preset cepat (VIEW_ONLY, OPERATIONAL, COPY_FROM, RESET_ROLE) ke satu peran.
     */
    public function applyRolePreset(string $roleCode, string $preset, ?string $sourceRole = null, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();

        $normRole = $this->normalizeRoleCode($roleCode);
        $role = RbacRole::where('code', $normRole)->firstOrFail();
        if ($role->is_locked_full) {
            throw new \InvalidArgumentException('Peran terkunci penuh (Super Admin) tidak dapat diubah.');
        }

        $perms = RbacPermission::all();
        $presetUpper = strtoupper(trim($preset));

        $sourceMap = [];
        if ($presetUpper === 'COPY_FROM' && $sourceRole) {
            $normSource = $this->normalizeRoleCode($sourceRole);
            $sourceRoleObj = RbacRole::where('code', $normSource)->first();
            $sourcePivots = RbacRolePermission::where('role_code', $normSource)->pluck('allowed', 'permission_id')->all();
            foreach ($perms as $p) {
                $sourceMap[$p->id] = ($sourceRoleObj && $sourceRoleObj->is_locked_full)
                    ? true
                    : (bool) ($sourcePivots[$p->id] ?? false);
            }
        }

        $existingPivots = $presetUpper === 'VIEW_ONLY'
            ? RbacRolePermission::where('role_code', $normRole)->pluck('allowed', 'permission_id')->all()
            : [];

        $defaultLookup = [];
        if ($presetUpper === 'RESET_DEFAULT') {
            foreach (RbacCatalog::defaultPermissions() as $dp) {
                $defaultLookup[$dp['key']] = $dp['default_roles'] ?? [];
            }
        }

        $now = now();
        $upsertRows = [];
        foreach ($perms as $p) {
            $allowed = match ($presetUpper) {
                'VIEW_ONLY' => in_array($p->type, [RbacCatalog::TYPE_MENU, RbacCatalog::TYPE_PAGE], true) && !in_array($p->key, ['menu.rbac'], true)
                    ? ($p->key === 'menu.manage' ? in_array($normRole, ['ADMIN_PUSAT'], true) : (bool) ($existingPivots[$p->id] ?? false))
                    : str_ends_with($p->key, '.export'),
                'OPERATIONAL' => $p->key !== 'menu.rbac' && !in_array($p->key, ['menu.manage', 'btn.manage.create', 'btn.manage.import', 'btn.manage.edit', 'btn.manage.delete', 'btn.manage.settings_save', 'btn.activity.cron_sim', 'btn.performance.rebalance', 'btn.doctors.pic_assign'], true),
                'FULL_NON_RBAC' => $p->key !== 'menu.rbac',
                'COPY_FROM' => (bool) ($sourceMap[$p->id] ?? false),
                'RESET_DEFAULT' => in_array($normRole, $defaultLookup[$p->key] ?? [], true),
                default => false,
            };

            $upsertRows[] = [
                'id' => (string) Str::uuid(),
                'role_code' => $normRole,
                'permission_id' => $p->id,
                'allowed' => $allowed ? 1 : 0,
                'updated_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($upsertRows)) {
            DB::transaction(function () use ($upsertRows) {
                foreach (array_chunk($upsertRows, 250) as $chunk) {
                    DB::table('rbac_role_permissions')->upsert(
                        $chunk,
                        ['role_code', 'permission_id'],
                        ['allowed', 'updated_by', 'updated_at']
                    );
                }
            });
        }

        $this->clearCache();
        $this->recordAudit($actorId, 'APPLY_RBAC_PRESET', 'rbac_roles', $role->id, [
            'role_code' => $normRole,
            'preset' => $presetUpper,
            'source_role' => $sourceRole,
            'message' => "Menerapkan preset {$presetUpper} untuk peran {$normRole}.",
        ], $request);

        return $this->getMatrix();
    }

    /**
     * Buat peran baru (Custom Role) dengan opsi salin wewenang awal dari peran lain.
     */
    public function createRole(array $data, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();

        $code = $this->normalizeRoleCode($data['code'] ?? '');
        if ($code === 'GUEST' || !preg_match('/^[A-Z0-9_]{3,50}$/', $code)) {
            throw new \InvalidArgumentException('Kode peran harus 3-50 karakter huruf kapital, angka, atau garis bawah.');
        }

        if (RbacRole::where('code', $code)->exists()) {
            throw new \InvalidArgumentException("Kode peran {$code} sudah terdaftar.");
        }

        $hasScopeColumn = Schema::hasColumn('rbac_roles', 'scope_type');
        $copyFrom = !empty($data['copy_from_role']) ? $this->normalizeRoleCode($data['copy_from_role']) : null;
        $requestedScope = !empty($data['scope_type']) ? strtoupper(trim((string) $data['scope_type'])) : null;
        if ($requestedScope !== null && !in_array($requestedScope, ['NATIONAL', 'BRANCH', 'PIC', 'SELF'], true)) {
            throw new \InvalidArgumentException('Cakupan data peran (scope_type) tidak valid.');
        }
        $inheritedScope = ($copyFrom && $hasScopeColumn)
            ? ((string) (RbacRole::where('code', $copyFrom)->value('scope_type') ?: 'SELF'))
            : 'SELF';
        $scopeType = $requestedScope ?: $inheritedScope;

        $maxOrder = (int) RbacRole::max('sort_order');
        $rolePayload = [
            'id' => (string) Str::uuid(),
            'code' => $code,
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?? 'teal',
            'is_system' => false,
            'is_locked_full' => false,
            'is_active' => true,
            'sort_order' => $maxOrder + 10,
        ];
        if ($hasScopeColumn) {
            $rolePayload['scope_type'] = $scopeType;
        }
        $role = DB::transaction(function () use ($rolePayload, $copyFrom, $code, $actorId) {
            $role = RbacRole::create($rolePayload);

            $perms = RbacPermission::all();
            $sourcePerms = $copyFrom
                ? RbacRolePermission::where('role_code', $copyFrom)->pluck('allowed', 'permission_id')->all()
                : [];
            $sourceLocked = $copyFrom ? (bool) RbacRole::where('code', $copyFrom)->value('is_locked_full') : false;

            $now = now();
            $rows = [];
            foreach ($perms as $p) {
                $allowed = $copyFrom
                    ? ($sourceLocked ? ($p->key !== 'menu.rbac') : (bool) ($sourcePerms[$p->id] ?? false))
                    : ($p->key === 'menu.dashboard');
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'role_code' => $code,
                    'permission_id' => $p->id,
                    'allowed' => $allowed ? 1 : 0,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (!empty($rows)) {
                DB::table('rbac_role_permissions')->insert($rows);
            }

            return $role;
        });

        $this->clearCache();
        $this->recordAudit($actorId, 'CREATE_RBAC_ROLE', 'rbac_roles', $role->id, [
            'role_code' => $code,
            'name' => $role->name,
            'copy_from' => $copyFrom,
            'message' => "Menambahkan peran kustom {$role->name} ({$code}).",
        ], $request);

        return $this->getMatrix();
    }

    public function updateRole(string $code, array $data, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();
        $normCode = $this->normalizeRoleCode($code);
        $role = RbacRole::where('code', $normCode)->firstOrFail();

        $role->name = trim((string) ($data['name'] ?? $role->name));
        $role->description = $data['description'] ?? $role->description;
        $role->color = $data['color'] ?? $role->color;
        if (!$role->is_locked_full && !empty($data['scope_type']) && Schema::hasColumn('rbac_roles', 'scope_type')) {
            $nextScope = strtoupper(trim((string) $data['scope_type']));
            if (!in_array($nextScope, ['NATIONAL', 'BRANCH', 'PIC', 'SELF'], true)) {
                throw new \InvalidArgumentException('Cakupan data peran (scope_type) tidak valid.');
            }
            $role->scope_type = $nextScope;
        }
        if (!$role->is_locked_full && array_key_exists('is_active', $data) && $data['is_active'] !== null) {
            $role->is_active = (bool) $data['is_active'];
        }
        $role->save();

        $this->clearCache();
        $this->recordAudit($actorId, 'UPDATE_RBAC_ROLE', 'rbac_roles', $role->id, [
            'role_code' => $normCode,
            'name' => $role->name,
            'message' => "Memperbarui informasi peran {$role->name} ({$normCode}).",
        ], $request);

        return $this->getMatrix();
    }

    public function deleteRole(string $code, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();
        $normCode = $this->normalizeRoleCode($code);
        $role = RbacRole::where('code', $normCode)->firstOrFail();

        if ($role->is_system) {
            throw new \InvalidArgumentException('Peran bawaan sistem tidak dapat dihapus.');
        }

        $assignedUsers = DB::table('users')->where('role', $normCode)->whereNull('deleted_at')->count();
        if ($assignedUsers > 0) {
            throw new \InvalidArgumentException("Peran {$normCode} masih digunakan oleh {$assignedUsers} pengguna aktif. Ubah peran pengguna terlebih dahulu.");
        }

        DB::transaction(function () use ($role, $normCode) {
            RbacRolePermission::where('role_code', $normCode)->delete();
            $role->delete();
        });

        $this->clearCache();
        $this->recordAudit($actorId, 'DELETE_RBAC_ROLE', 'rbac_roles', $role->id, [
            'role_code' => $normCode,
            'message' => "Menghapus peran kustom {$role->name} ({$normCode}).",
        ], $request);

        return $this->getMatrix();
    }

    /**
     * Buat aturan / izin UI kustom (flexible rule dengan CSS selector atau key custom).
     */
    public function createPermission(array $data, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();

        $key = strtolower(trim((string) ($data['key'] ?? '')));
        $key = preg_replace('/[^a-z0-9._-]/', '_', $key);
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,110}$/', $key)) {
            throw new \InvalidArgumentException('Key izin harus 3-110 karakter (huruf kecil, angka, titik, atau underscore).');
        }
        if (RbacPermission::where('key', $key)->exists()) {
            throw new \InvalidArgumentException("Key izin '{$key}' sudah terdaftar.");
        }

        $selectorsRaw = $data['ui_selectors'] ?? [];
        if (is_string($selectorsRaw)) {
            $selectorsRaw = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $selectorsRaw))));
        }

        $perm = DB::transaction(function () use ($key, $data, $selectorsRaw, $actorId) {
            $maxOrder = (int) RbacPermission::max('sort_order');
            $perm = RbacPermission::create([
                'id' => (string) Str::uuid(),
                'key' => $key,
                'module' => trim((string) ($data['module'] ?? 'Aturan UI Kustom')) ?: 'Aturan UI Kustom',
                'type' => strtoupper((string) ($data['type'] ?? RbacCatalog::TYPE_CUSTOM_UI)),
                'label' => trim((string) $data['label']),
                'description' => $data['description'] ?? null,
                'ui_selectors' => is_array($selectorsRaw) ? $selectorsRaw : [],
                'route_pattern' => $data['route_pattern'] ?? null,
                'is_system' => false,
                'sort_order' => $maxOrder + 10,
            ]);

            $initialRoles = array_map([$this, 'normalizeRoleCode'], (array) ($data['initial_roles'] ?? ['SUPER_ADMIN']));
            $allRoles = RbacRole::all();
            $now = now();
            $rows = [];
            foreach ($allRoles as $r) {
                $allowed = $r->is_locked_full || in_array($r->code, $initialRoles, true);
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'role_code' => $r->code,
                    'permission_id' => $perm->id,
                    'allowed' => $allowed ? 1 : 0,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (!empty($rows)) {
                DB::table('rbac_role_permissions')->insert($rows);
            }

            return $perm;
        });

        $this->clearCache();
        $this->recordAudit($actorId, 'CREATE_RBAC_PERMISSION', 'rbac_permissions', $perm->id, [
            'key' => $perm->key,
            'label' => $perm->label,
            'selectors' => $perm->ui_selectors,
            'message' => "Menambahkan aturan UI/akses kustom {$perm->label} ({$perm->key}).",
        ], $request);

        return $this->getMatrix();
    }

    public function updatePermission(string $id, array $data, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();
        $perm = RbacPermission::findOrFail($id);

        $selectorsRaw = $data['ui_selectors'] ?? $perm->ui_selectors;
        if (is_string($selectorsRaw)) {
            $selectorsRaw = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $selectorsRaw))));
        }

        $perm->label = trim((string) ($data['label'] ?? $perm->label));
        $perm->module = trim((string) ($data['module'] ?? $perm->module));
        $perm->description = $data['description'] ?? $perm->description;
        $perm->ui_selectors = is_array($selectorsRaw) ? $selectorsRaw : [];
        if (isset($data['type'])) {
            $perm->type = strtoupper((string) $data['type']);
        }
        if (array_key_exists('route_pattern', $data)) {
            $perm->route_pattern = $data['route_pattern'];
        }
        $perm->save();

        $this->clearCache();
        $this->recordAudit($actorId, 'UPDATE_RBAC_PERMISSION', 'rbac_permissions', $perm->id, [
            'key' => $perm->key,
            'selectors' => $perm->ui_selectors,
            'message' => "Memperbarui aturan akses {$perm->label} ({$perm->key}).",
        ], $request);

        return $this->getMatrix();
    }

    public function deletePermission(string $id, ?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();
        $perm = RbacPermission::findOrFail($id);
        if ($perm->is_system) {
            throw new \InvalidArgumentException('Aturan izin bawaan sistem tidak dapat dihapus.');
        }

        $key = $perm->key;
        $label = $perm->label;
        $perm->delete();

        $this->clearCache();
        $this->recordAudit($actorId, 'DELETE_RBAC_PERMISSION', 'rbac_permissions', $id, [
            'key' => $key,
            'message' => "Menghapus aturan akses kustom {$label} ({$key}).",
        ], $request);

        return $this->getMatrix();
    }

    /**
     * Kembalikan seluruh peran bawaan sistem ke konfigurasi standar resmi POGI.
     */
    public function resetToDefaults(?string $actorId = null, ?Request $request = null): array
    {
        $this->ensureBootstrapped();

        $defaultLookup = [];
        foreach (RbacCatalog::defaultPermissions() as $dp) {
            $defaultLookup[$dp['key']] = $dp['default_roles'] ?? [];
        }

        $roles = RbacRole::all();
        $perms = RbacPermission::all();
        $now = now();
        $upsertRows = [];

        foreach ($roles as $r) {
            if ($r->is_locked_full) {
                continue;
            }
            foreach ($perms as $p) {
                $allowed = in_array($r->code, $defaultLookup[$p->key] ?? [], true);
                $upsertRows[] = [
                    'id' => (string) Str::uuid(),
                    'role_code' => $r->code,
                    'permission_id' => $p->id,
                    'allowed' => $allowed ? 1 : 0,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($upsertRows)) {
            DB::transaction(function () use ($upsertRows) {
                foreach (array_chunk($upsertRows, 250) as $chunk) {
                    DB::table('rbac_role_permissions')->upsert(
                        $chunk,
                        ['role_code', 'permission_id'],
                        ['allowed', 'updated_by', 'updated_at']
                    );
                }
            });
        }

        $this->clearCache();
        $this->recordAudit($actorId, 'RESET_RBAC_DEFAULTS', 'rbac_role_permissions', null, [
            'message' => 'Mengembalikan seluruh Matriks RBAC peran sistem ke konfigurasi default resmi.',
        ], $request);

        return $this->getMatrix();
    }

    private function recordAudit(?string $actorId, string $action, string $entityName, ?string $entityId, array $newValues, ?Request $request = null): void
    {
        try {
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $actorId,
                'action' => $action,
                'entity_name' => $entityName,
                'entity_id' => $entityId ?: (string) Str::uuid(),
                'old_values' => null,
                'new_values' => json_encode($newValues),
                'ip_address' => $request?->ip() ?? '127.0.0.1',
                'user_agent' => $request?->userAgent() ?? 'RbacService',
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // non-fatal
        }
    }
}
