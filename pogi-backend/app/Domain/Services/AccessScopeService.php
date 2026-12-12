<?php

namespace App\Domain\Services;

use App\Application\Services\RbacService;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class AccessScopeService
{
    public const SCOPE_NATIONAL = 'NATIONAL';
    public const SCOPE_BRANCH = 'BRANCH';
    public const SCOPE_PIC = 'PIC';
    public const SCOPE_SELF = 'SELF';

    public const VALID_SCOPES = [
        self::SCOPE_NATIONAL,
        self::SCOPE_BRANCH,
        self::SCOPE_PIC,
        self::SCOPE_SELF,
    ];

    public function __construct(private readonly RbacService $rbacService)
    {
    }

    /**
     * Resolve row-level data scope ('NATIONAL', 'BRANCH', 'PIC', 'SELF') for a user.
     * Unknown or null actors fail closed to SELF.
     */
    public function resolveScope(?User $user): string
    {
        if (! $user) {
            return self::SCOPE_SELF;
        }

        $roleCode = $this->rbacService->resolveUserRoleCode($user);
        if ($roleCode === 'SUPER_ADMIN') {
            return self::SCOPE_NATIONAL;
        }

        $meta = $this->rbacService->getRoleMetaForUser($user);
        $scope = strtoupper((string) ($meta['scope_type'] ?? ''));

        if (in_array($scope, self::VALID_SCOPES, true)) {
            return $scope;
        }

        return match ($roleCode) {
            'SUPER_ADMIN', 'ADMIN_PUSAT' => self::SCOPE_NATIONAL,
            'ADMIN_CABANG' => self::SCOPE_BRANCH,
            'ADMIN_POGI' => self::SCOPE_PIC,
            default => self::SCOPE_SELF,
        };
    }

    public function isNational(?User $user): bool
    {
        return $this->resolveScope($user) === self::SCOPE_NATIONAL;
    }

    /**
     * Apply row-level doctor scoping to any query selecting from the `doctors` table.
     */
    public function applyDoctorQueryScope(QueryBuilder|EloquentBuilder $query, ?User $user, string $tableAlias = ''): QueryBuilder|EloquentBuilder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $prefix = $tableAlias !== '' ? rtrim($tableAlias, '.') . '.' : '';
        $scope = $this->resolveScope($user);

        if ($scope === self::SCOPE_NATIONAL) {
            return $query;
        }

        if ($scope === self::SCOPE_BRANCH) {
            if (empty($user->branch_id)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where($prefix . 'branch_id', $user->branch_id);
        }

        if ($scope === self::SCOPE_PIC) {
            if (empty($user->id)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where($prefix . 'assigned_pic_id', $user->id);
        }

        // SELF (DOKTER or self-scoped custom role)
        $emailLower = trim((string) ($user->email ?? '')) !== ''
            ? strtolower(trim((string) $user->email))
            : null;
        if (empty($user->id) && $emailLower === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($prefix, $user, $emailLower) {
            if (! empty($user->id)) {
                $q->where($prefix . 'user_id', $user->id);
            }
            if ($emailLower !== null && $emailLower !== '') {
                $applyUnclaimedEmail = function ($sub) use ($prefix, $emailLower) {
                    $sub->whereNull($prefix . 'user_id')
                        ->whereRaw("LOWER({$prefix}email) = ?", [$emailLower]);
                };
                if (! empty($user->id)) {
                    $q->orWhere($applyUnclaimedEmail);
                } else {
                    $q->where($applyUnclaimedEmail);
                }
            }
        });
    }

    /**
     * Apply row-level branch scoping to a query targeting `branches` or a `branch_id` column.
     */
    public function applyBranchColumnScope(QueryBuilder|EloquentBuilder $query, ?User $user, string $branchColumn = 'branch_id'): QueryBuilder|EloquentBuilder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $this->resolveScope($user);
        if ($scope === self::SCOPE_NATIONAL) {
            return $query;
        }

        if ($scope === self::SCOPE_BRANCH) {
            if (empty($user->branch_id)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where($branchColumn, $user->branch_id);
        }

        if ($scope === self::SCOPE_PIC) {
            return $query->whereIn($branchColumn, function ($sub) use ($user) {
                $sub->select('d_scope.branch_id')
                    ->from('doctors as d_scope')
                    ->whereNull('d_scope.deleted_at')
                    ->where('d_scope.assigned_pic_id', $user->id)
                    ->whereNotNull('d_scope.branch_id');
            });
        }

        // SELF
        return $query->whereIn($branchColumn, function ($sub) use ($user) {
            $sub->select('d_scope.branch_id')
                ->from('doctors as d_scope')
                ->whereNull('d_scope.deleted_at')
                ->whereNotNull('d_scope.branch_id');
            $this->applyDoctorQueryScope($sub, $user, 'd_scope');
        });
    }

    /**
     * Check whether an actor is allowed to view/act on a specific doctor row.
     */
    public function canAccessDoctor(?User $user, ?object $doctor): bool
    {
        if (! $user || ! $doctor) {
            return false;
        }

        $scope = $this->resolveScope($user);

        return match ($scope) {
            self::SCOPE_NATIONAL => true,
            self::SCOPE_BRANCH => ! empty($user->branch_id)
                && (string) ($doctor->branch_id ?? '') === (string) $user->branch_id,
            self::SCOPE_PIC => ! empty($user->id)
                && (string) ($doctor->assigned_pic_id ?? '') === (string) $user->id,
            default => (! empty($user->id) && (string) ($doctor->user_id ?? '') === (string) $user->id)
                || (empty($doctor->user_id)
                    && ! empty($user->email)
                    && ! empty($doctor->email)
                    && strcasecmp(trim((string) $user->email), trim((string) $doctor->email)) === 0),
        };
    }

    /**
     * Check whether a role code has NATIONAL scope (e.g. SUPER_ADMIN, ADMIN_PUSAT, custom NATIONAL roles).
     */
    public function getRoleScopeType(string $roleCode): string
    {
        $norm = $this->rbacService->normalizeRoleCode($roleCode);
        if ($norm === 'SUPER_ADMIN') {
            return self::SCOPE_NATIONAL;
        }

        $matrix = $this->rbacService->getMatrix();
        $roleInfo = collect($matrix['roles'] ?? [])->firstWhere('code', $norm);
        $scope = strtoupper((string) ($roleInfo['scope_type'] ?? ''));

        if (in_array($scope, self::VALID_SCOPES, true)) {
            return $scope;
        }

        return match ($norm) {
            'SUPER_ADMIN', 'ADMIN_PUSAT' => self::SCOPE_NATIONAL,
            'ADMIN_CABANG' => self::SCOPE_BRANCH,
            'ADMIN_POGI' => self::SCOPE_PIC,
            default => self::SCOPE_SELF,
        };
    }

    /**
     * Guard user creation/update/status/deletion against privilege escalation,
     * self-deactivation, and cross-branch mutations.
     *
     * @return array{allowed: bool, message: ?string}
     */
    public function validateUserMutation(
        ?User $actor,
        ?object $targetUser = null,
        ?string $requestedRole = null,
        ?string $requestedBranchId = null,
        ?string $requestedStatus = null,
        bool $branchProvided = false
    ): array {
        if (! $actor) {
            return ['allowed' => false, 'message' => 'Sesi pengguna tidak ditemukan.'];
        }

        $actorRole = $this->rbacService->resolveUserRoleCode($actor);
        $actorScope = $this->resolveScope($actor);

        if ($targetUser && (string) ($targetUser->id ?? '') === (string) $actor->id) {
            if ($requestedStatus !== null && strtoupper($requestedStatus) !== 'ACTIVE') {
                return ['allowed' => false, 'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'];
            }
            if ($requestedRole !== null && $this->rbacService->normalizeRoleCode($requestedRole) !== $actorRole) {
                return ['allowed' => false, 'message' => 'Anda tidak dapat mengubah peran akun Anda sendiri.'];
            }
        }

        $targetRoleNorm = $targetUser
            ? $this->rbacService->normalizeRoleCode((string) ($targetUser->role ?? ''))
            : null;
        $nextRoleNorm = $requestedRole !== null
            ? $this->rbacService->normalizeRoleCode($requestedRole)
            : $targetRoleNorm;

        if ($actorRole !== 'SUPER_ADMIN') {
            if ($targetRoleNorm && ($targetRoleNorm === 'SUPER_ADMIN' || $this->getRoleScopeType($targetRoleNorm) === self::SCOPE_NATIONAL)) {
                return ['allowed' => false, 'message' => 'Hanya Super Admin yang dapat mengelola akun bertingkat Nasional atau Super Admin.'];
            }
            if ($nextRoleNorm && ($nextRoleNorm === 'SUPER_ADMIN' || $this->getRoleScopeType($nextRoleNorm) === self::SCOPE_NATIONAL)) {
                return ['allowed' => false, 'message' => 'Hanya Super Admin yang dapat menetapkan peran Nasional atau Super Admin.'];
            }
        }

        if ($actorScope === self::SCOPE_BRANCH) {
            if (empty($actor->branch_id)) {
                return ['allowed' => false, 'message' => 'Akun Anda belum terikat pada cabang POGI.'];
            }
            if ($targetUser && (string) ($targetUser->branch_id ?? '') !== (string) $actor->branch_id) {
                return ['allowed' => false, 'message' => 'Anda hanya dapat mengelola akun pada cabang POGI Anda sendiri.'];
            }
            if ($branchProvided && empty($requestedBranchId)) {
                return ['allowed' => false, 'message' => 'Admin Cabang tidak boleh mengosongkan cabang POGI pengguna.'];
            }
            if ($requestedBranchId !== null && (string) $requestedBranchId !== (string) $actor->branch_id) {
                return ['allowed' => false, 'message' => 'Admin Cabang hanya dapat menugaskan pengguna ke cabangnya sendiri.'];
            }
        } elseif ($actorScope !== self::SCOPE_NATIONAL) {
            // PIC or SELF operators should not manage arbitrary user accounts
            if ($targetUser && (string) ($targetUser->id ?? '') !== (string) $actor->id) {
                return ['allowed' => false, 'message' => 'Peran Anda tidak berwenang mengelola akun pengguna lain.'];
            }
            if ($nextRoleNorm && $nextRoleNorm !== 'DOKTER') {
                return ['allowed' => false, 'message' => 'Peran Anda hanya berwenang mengelola akun portal dokter.'];
            }
        }

        return ['allowed' => true, 'message' => null];
    }
}
