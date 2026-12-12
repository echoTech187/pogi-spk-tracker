<?php

namespace App\Http\Middleware;

use App\Application\Services\RbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function __construct(
        private readonly RbacService $rbacService
    ) {}

    /**
     * Memeriksa otorisasi berbasis key permission RBAC dinamis.
     * Mendukung beberapa alternatif izin (OR logic) lewat koma atau pipe.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
                ], 401);
            }
            return redirect()->guest(route('login'))->with('error', 'Silakan masuk terlebih dahulu untuk mengakses sistem.');
        }

        $accStatus = strtoupper((string) ($user->account_status ?? ($user->is_active ? 'ACTIVE' : 'INACTIVE')));
        if (!$user->is_active || $accStatus !== 'ACTIVE') {
            auth()->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $msg = 'Akun pengurus Anda berstatus non-aktif. Silakan hubungi Sekretariat PP POGI.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return redirect()->route('login')->with('error', $msg);
        }

        $flatPerms = [];
        foreach ($permissions as $group) {
            foreach (preg_split('/[|,]/', (string) $group, -1, PREG_SPLIT_NO_EMPTY) as $item) {
                $flatPerms[] = trim($item);
            }
        }

        if ($this->rbacService->can($user, $flatPerms)) {
            return $next($request);
        }

        $roleCode = $this->rbacService->resolveUserRoleCode($user);
        $requiredText = implode(', ', $flatPerms);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => "Akses ditolak: Peran Anda ({$roleCode}) tidak memiliki izin ({$requiredText}) pada Matriks RBAC.",
                'required_permissions' => $flatPerms,
                'user_role' => $roleCode,
            ], 403);
        }

        return response()->view('errors.403', [
            'userRole' => $roleCode,
            'requiredRoles' => $requiredText,
            'message' => 'Wewenang Akses Terbatas (403 Forbidden)',
            'detail' => "Fitur atau halaman ini memerlukan hak akses ({$requiredText}) pada pengaturan RBAC. Akun Anda terdaftar sebagai {$roleCode}.",
        ], 403);
    }
}
