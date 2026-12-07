<?php

namespace App\Http\Middleware;

use App\Domain\Services\AccessScopeService;
use App\Infrastructure\Persistence\Eloquent\Doctor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAccess
{
    public function __construct(private readonly AccessScopeService $scopeService)
    {
    }

    /**
     * Membatasi pengguna sesuai scope peran (NATIONAL, BRANCH, PIC, SELF) dari RBAC.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->guest(route('login'));
        }

        $scope = $this->scopeService->resolveScope($user);
        $roleLabel = $user->role instanceof \App\Domain\Entities\SystemRole
            ? $user->role->value
            : (string) ($user->role ?? $scope);

        if ($scope === AccessScopeService::SCOPE_NATIONAL) {
            return $next($request);
        }

        $doctorId = $request->input('id') ?? $request->input('doctor_id') ?? $request->route('id');

        if ($scope === AccessScopeService::SCOPE_BRANCH) {
            $userBranchId = $user->branch_id;
            if (empty($userBranchId)) {
                return $this->forbiddenResponse($request, $roleLabel, 'Admin Cabang Terdaftar', 'Akun Anda belum ditautkan ke wilayah cabang daerah mana pun.');
            }

            $requestedBranchId = $request->input('branch_id') ?? $request->route('branch_id');
            if ($requestedBranchId && (string) $requestedBranchId !== (string) $userBranchId) {
                return $this->forbiddenResponse($request, $roleLabel, 'Pengurus Cabang Terkait', 'Anda hanya memiliki izin mengelola data di wilayah cabang Anda sendiri.');
            }

            if ($doctorId) {
                $doctor = Doctor::find($doctorId);
                if ($doctor && !$this->scopeService->canAccessDoctor($user, $doctor)) {
                    return $this->forbiddenResponse($request, $roleLabel, 'Pengurus Cabang Terkait', 'Dokter ini terdaftar pada cabang daerah lain di luar yurisdiksi kepengurusan Anda.');
                }
            }

            return $next($request);
        }

        if ($scope === AccessScopeService::SCOPE_PIC) {
            if ($doctorId) {
                $doctor = Doctor::find($doctorId);
                if ($doctor && !$this->scopeService->canAccessDoctor($user, $doctor)) {
                    return $this->forbiddenResponse($request, $roleLabel, 'PIC Binaan Terkait', 'Dokter ini bukan dokter binaan PIC Anda.');
                }
            }

            return $next($request);
        }

        // SELF (DOKTER or custom self-scoped role)
        if ($doctorId) {
            $doctor = Doctor::find($doctorId);
            if ($doctor && !$this->scopeService->canAccessDoctor($user, $doctor)) {
                return $this->forbiddenResponse($request, $roleLabel, 'Pemilik Portofolio', 'Sesuai regulasi privasi data STR/SIP, Anda hanya berhak mengakses portofolio pribadi.');
            }
        }

        return $next($request);
    }

    private function forbiddenResponse(Request $request, string $userRole, string $requiredRoles, string $detail): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: ' . $detail,
            ], 403);
        }

        return response()->view('errors.403', [
            'userRole'      => $userRole,
            'requiredRoles' => $requiredRoles,
            'message'       => 'Wewenang Akses Terbatas (403 Forbidden)',
            'detail'        => $detail,
        ], 403);
    }
}
