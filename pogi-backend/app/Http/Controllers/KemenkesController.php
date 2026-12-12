<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KemenkesController extends Controller
{
    /**
     * Merekam aktivitas akses / login ke portal Kemenkes Plataran Sehat
     * secara otomatis ke verifier_performance_logs dan audit_logs.
     */
    public function trackAccess(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !\App\Support\Rbac::can('header.portal_kemenkes', $user)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda tidak memiliki izin akses tracker Kemenkes.'], 403);
        }

        $validated = $request->validate([
            'doctor_id' => 'nullable|uuid',
            'doctor_name' => 'nullable|string|max:200',
            'source' => 'nullable|string|max:120',
        ]);

        $now = Carbon::now();
        $portalUrl = config('services.kemenkes.portal_url', 'https://satusehat.kemkes.go.id/sdmk/login');

        $doctorId = $validated['doctor_id'] ?? null;
        $doctorName = $validated['doctor_name'] ?? null;

        $scopeService = app(\App\Domain\Services\AccessScopeService::class);
        $userScope = $scopeService->resolveScope($user);
        $roleStr = $user->role instanceof \App\Domain\Entities\SystemRole
            ? $user->role->value
            : strtoupper((string) ($user->role ?? ''));
        $isOperational = !$user->isDoctor()
            && !in_array($roleStr, ['ADMIN_PUSAT', 'ADMIN_CABANG', 'DOKTER'], true)
            && in_array($userScope, [
                \App\Domain\Services\AccessScopeService::SCOPE_NATIONAL,
                \App\Domain\Services\AccessScopeService::SCOPE_PIC,
            ], true)
            && \App\Support\Rbac::can('header.portal_kemenkes', $user);

        $doctor = null;
        if ($doctorId) {
            $doctor = DB::table('doctors')->where('id', $doctorId)->whereNull('deleted_at')->first();
            if (!$doctor) {
                return response()->json(['success' => false, 'message' => 'Data dokter tidak ditemukan.'], 404);
            }
            if (!app(\App\Domain\Services\AccessScopeService::class)->canAccessDoctor($user, $doctor)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Dokter berada di luar cakupan wilayah/binaan peran Anda.'], 403);
            }
        }

        $userId = $user->id;
        $userName = $user->full_name ?? 'Admin POGI';
        $userRole = $roleStr;

        // 1. Simpan ke verifier_performance_logs hanya untuk peran operasional (bukan view-only/dokter)
        if ($userId && $isOperational) {
            DB::table('verifier_performance_logs')->insert([
                'id' => (string) Str::uuid(),
                'verifier_user_id' => $userId,
                'doctor_id' => $doctor?->id,
                'skp_entry_id' => null,
                'document_id' => null,
                'action_type' => 'KEMENKES_SYNC_SESSION',
                'turnaround_time_seconds' => 0,
                'created_at' => $now,
            ]);
        }

        // 2. Simpan ke jejak audit permanen audit_logs
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'action' => 'KEMENKES_PORTAL_ACCESS',
            'entity_name' => 'kemenkes_portal',
            'entity_id' => $doctor?->id ?? $userId,
            'old_values' => null,
            'new_values' => json_encode([
                'event' => 'Akses Portal Kemenkes Plataran Sehat',
                'user_name' => $userName,
                'role' => $userRole,
                'doctor_context' => $doctor?->full_name ?? $doctorName ?? 'Monitoring Umum Dashboard',
                'source' => $request->input('source', 'dashboard_button'),
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => $now,
        ]);

        // 3. Perbarui kemenkes_updated_at hanya jika role operasional memicu konteks dokter spesifik
        if ($doctor && $isOperational) {
            DB::table('doctors')
                ->where('id', $doctor->id)
                ->update([
                    'kemenkes_updated_at' => $now,
                    'updated_at' => $now,
                ]);
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'portal_url' => $portalUrl,
            'message' => 'Sesi kerja Kemenkes tercatat otomatis ke jejak kinerja admin.',
            'timestamp' => $now->toDateTimeString(),
            'verifier' => $userName,
        ]);
    }

    /**
     * Redirect langsung ke portal Kemenkes setelah otomatis mencatat log.
     */
    public function launchAndTrack(Request $request): RedirectResponse
    {
        $response = $this->trackAccess($request);
        if ($response->getStatusCode() >= 400) {
            $decoded = json_decode((string) $response->getContent(), true);
            abort($response->getStatusCode(), $decoded['message'] ?? 'Akses tracker Kemenkes ditolak.');
        }

        $portalUrl = config('services.kemenkes.portal_url', 'https://satusehat.kemkes.go.id/sdmk/login');

        return redirect()->away($portalUrl);
    }
}
