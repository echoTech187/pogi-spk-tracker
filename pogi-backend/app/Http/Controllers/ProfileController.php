<?php

namespace App\Http\Controllers;

use App\Domain\Entities\SystemRole;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman Profil Saya & Ubah Password untuk pengguna yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $branchName = 'Nasional (Semua Cabang)';
        if ($user && !empty($user->branch_id)) {
            $branchName = DB::table('pogi_branches')
                ->where('id', $user->branch_id)
                ->value('branch_name') ?? 'Cabang POGI';
        }

        $rawRole = strtoupper((string) ($user?->role ?? ''));
        $roleLabel = match ($rawRole) {
            'SUPER_ADMIN'  => SystemRole::SUPER_ADMIN->label(),
            'ADMIN_PUSAT'  => SystemRole::ADMIN_PUSAT->label(),
            'ADMIN_POGI'   => SystemRole::ADMIN_POGI->label(),
            'ADMIN_CABANG' => SystemRole::ADMIN_CABANG->label(),
            'DOKTER', 'USER_DOKTER' => SystemRole::DOKTER->label(),
            default => $rawRole ?: 'Pengurus',
        };

        $activeTab = $request->query('tab') === 'password' ? 'password' : 'profile';

        return view('profile', [
            'user' => $user,
            'branchName' => $branchName,
            'roleLabel' => $roleLabel,
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * Perbarui informasi profil pengguna yang sedang login.
     */
    public function updateProfile(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:30'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
        ]);

        $newEmail = strtolower(trim($validated['email']));
        $currentEmail = strtolower(trim((string) ($user->email ?? '')));
        $userRole = $user->role instanceof \BackedEnum ? strtoupper((string) $user->role->value) : strtoupper((string) ($user->role ?? ''));
        $conflictDoctor = false;
        if ($newEmail !== $currentEmail || $userRole !== 'DOKTER') {
            $conflictDoctor = DB::table('doctors')
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(email) = ?', [$newEmail])
                ->where(function ($q) use ($user) {
                    $q->whereNull('user_id')
                        ->orWhere('user_id', '!=', $user->id);
                })
                ->exists();
        }

        if ($conflictDoctor) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alamat email tersebut sudah terdaftar pada profil dokter lain.',
                    'errors' => ['email' => ['Alamat email tersebut sudah terdaftar pada profil dokter lain.']],
                ], 422);
            }

            return back()
                ->withErrors(['email' => 'Alamat email tersebut sudah terdaftar pada profil dokter lain.'])
                ->withInput();
        }

        $oldValues = [
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
        ];

        $user->full_name = trim($validated['full_name']);
        $user->email = $newEmail;
        $user->phone_number = isset($validated['phone_number']) && trim($validated['phone_number']) !== ''
            ? trim($validated['phone_number'])
            : null;
        $user->save();

        try {
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'UPDATE_OWN_PROFILE',
                'entity_name' => 'users',
                'entity_id' => (string) $user->id,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode([
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'phone_number' => $user->phone_number,
                    'message' => "{$user->full_name} memperbarui profil akun pribadi.",
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profil akun Anda berhasil diperbarui.',
                'user' => [
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'phone_number' => $user->phone_number,
                ],
            ]);
        }

        return redirect()->route('profile')->with('success', 'Profil akun Anda berhasil diperbarui.');
    }

    /**
     * Ubah password pengguna yang sedang login.
     */
    public function updatePassword(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => [
                'required',
                'string',
                'min:8',
                'max:100',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.regex' => 'Password baru harus mengandung huruf besar, huruf kecil, dan angka.',
        ]);

        if (!Hash::check($validated['current_password'], $user->getAuthPassword())) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password saat ini tidak sesuai.',
                    'errors' => ['current_password' => ['Password saat ini tidak sesuai.']],
                ], 422);
            }

            return redirect()
                ->route('profile', ['tab' => 'password'])
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $changedAt = now();
        $user->password_hash = Hash::make($validated['new_password']);
        $user->remember_token = null;
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'password_changed_at')) {
            $user->password_changed_at = $changedAt;
        }
        $user->save();
        if ($request->hasSession()) {
            $request->session()->put('auth_password_version', (int) $changedAt->timestamp);
        }

        try {
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'CHANGE_OWN_PASSWORD',
                'entity_name' => 'users',
                'entity_id' => (string) $user->id,
                'old_values' => null,
                'new_values' => json_encode([
                    'message' => "{$user->full_name} memperbarui kata sandi akun secara mandiri.",
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Password akun berhasil diperbarui.',
            ]);
        }

        return redirect()
            ->route('profile', ['tab' => 'password'])
            ->with('success', 'Password akun Anda berhasil diperbarui.');
    }
}
