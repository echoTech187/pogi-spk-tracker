<?php

namespace App\Http\Controllers;

use App\Application\Services\RbacService;
use App\Domain\Rbac\RbacCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RbacController extends Controller
{
    public function __construct(
        private readonly RbacService $rbacService
    ) {}

    public function index(Request $request): View
    {
        $matrixData = $this->rbacService->getMatrix();

        // Hitung jumlah user per role agar terlihat dampak setiap perubahan hak akses
        $rawCounts = DB::table('users')
            ->whereNull('deleted_at')
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->get();

        $userCounts = [];
        foreach ($rawCounts as $row) {
            $norm = $this->rbacService->normalizeRoleCode($row->role);
            $userCounts[$norm] = ($userCounts[$norm] ?? 0) + (int) $row->total;
        }

        return view('rbac', [
            'rbacRoles' => $matrixData['roles'],
            'rbacPermissions' => $matrixData['permissions'],
            'rbacMatrix' => $matrixData['matrix'],
            'userCounts' => $userCounts,
            'permissionTypes' => [
                RbacCatalog::TYPE_MENU => 'Menu Sidebar',
                RbacCatalog::TYPE_PAGE => 'Akses Halaman',
                RbacCatalog::TYPE_BUTTON => 'Tombol & Aksi UI',
                RbacCatalog::TYPE_FEATURE => 'Fitur & API',
                RbacCatalog::TYPE_CUSTOM_UI => 'Aturan UI Kustom',
            ],
        ]);
    }

    public function saveMatrix(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'changes' => ['required', 'array', 'min:1'],
        ]);

        try {
            $res = $this->rbacService->updateMatrix($validated['changes'], Auth::id(), $request);

            return response()->json([
                'success' => true,
                'message' => "Berhasil menyimpan {$res['updated_count']} perubahan hak akses RBAC.",
                'updated_count' => $res['updated_count'],
                'data' => $res['matrix'],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('RBAC saveMatrix failed: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan perubahan matriks RBAC. Silakan coba lagi.',
            ], 500);
        }
    }

    public function applyPreset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role_code' => ['required', 'string', 'max:64'],
            'preset' => ['required', 'string', 'in:VIEW_ONLY,OPERATIONAL,FULL_NON_RBAC,COPY_FROM,RESET_DEFAULT'],
            'source_role' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $matrix = $this->rbacService->applyRolePreset(
                $validated['role_code'],
                $validated['preset'],
                $validated['source_role'] ?? null,
                Auth::id(),
                $request
            );

            return response()->json([
                'success' => true,
                'message' => 'Preset hak akses peran berhasil diterapkan.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:50'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'in:purple,indigo,emerald,sky,teal,amber,rose,slate'],
            'scope_type' => ['nullable', 'string', 'in:NATIONAL,BRANCH,PIC,SELF'],
            'copy_from_role' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $matrix = $this->rbacService->createRole($validated, Auth::id(), $request);
            return response()->json([
                'success' => true,
                'message' => 'Peran kustom berhasil ditambahkan.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateRole(Request $request, string $code): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'in:purple,indigo,emerald,sky,teal,amber,rose,slate'],
            'scope_type' => ['nullable', 'string', 'in:NATIONAL,BRANCH,PIC,SELF'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $matrix = $this->rbacService->updateRole($code, $validated, Auth::id(), $request);
            return response()->json([
                'success' => true,
                'message' => 'Detail peran berhasil diperbarui.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('RBAC updateRole error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui peran.'], 422);
        }
    }

    public function destroyRole(Request $request, string $code): JsonResponse
    {
        try {
            $matrix = $this->rbacService->deleteRole($code, Auth::id(), $request);
            return response()->json([
                'success' => true,
                'message' => 'Peran kustom berhasil dihapus.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storePermission(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'min:3', 'max:110'],
            'module' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'string', 'in:MENU,PAGE,BUTTON,FEATURE,CUSTOM_UI'],
            'label' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'ui_selectors' => ['nullable'],
            'route_pattern' => ['nullable', 'string', 'max:160'],
            'initial_roles' => ['nullable', 'array'],
        ]);

        try {
            $matrix = $this->rbacService->createPermission($validated, Auth::id(), $request);
            return response()->json([
                'success' => true,
                'message' => 'Aturan UI / hak akses kustom berhasil dibuat.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updatePermission(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'module' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'string', 'in:MENU,PAGE,BUTTON,FEATURE,CUSTOM_UI'],
            'label' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'ui_selectors' => ['nullable'],
            'route_pattern' => ['nullable', 'string', 'max:160'],
        ]);

        try {
            $matrix = $this->rbacService->updatePermission($id, $validated, Auth::id(), $request);
            return response()->json([
                'success' => true,
                'message' => 'Aturan hak akses berhasil diperbarui.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('RBAC updatePermission error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui izin akses.'], 422);
        }
    }

    public function destroyPermission(Request $request, string $id): JsonResponse
    {
        try {
            $matrix = $this->rbacService->deletePermission($id, Auth::id(), $request);
            return response()->json([
                'success' => true,
                'message' => 'Aturan hak akses kustom berhasil dihapus.',
                'data' => $matrix,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function resetDefaults(Request $request): JsonResponse
    {
        $matrix = $this->rbacService->resetToDefaults(Auth::id(), $request);
        return response()->json([
            'success' => true,
            'message' => 'Seluruh Matriks RBAC sistem berhasil dikembalikan ke pengaturan standar resmi.',
            'data' => $matrix,
        ]);
    }
}
