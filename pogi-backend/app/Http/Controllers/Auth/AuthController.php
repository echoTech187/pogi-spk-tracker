<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private function safeTooManyAttempts(string $key, int $maxAttempts): bool
    {
        try {
            return RateLimiter::tooManyAttempts($key, $maxAttempts);
        } catch (\Throwable) {
            return false;
        }
    }

    private function safeAvailableIn(string $key): int
    {
        try {
            return RateLimiter::availableIn($key);
        } catch (\Throwable) {
            return 60;
        }
    }

    private function safeRateHit(string $key, int $decaySeconds = 60): void
    {
        try {
            RateLimiter::hit($key, $decaySeconds);
        } catch (\Throwable) {
            // Abaikan jika backend cache belum tersedia (mis. lingkungan stateless sebelum migrasi cache)
        }
    }

    private function safeRateClear(string $key): void
    {
        try {
            RateLimiter::clear($key);
        } catch (\Throwable) {
            // Abaikan jika backend cache tidak tersedia
        }
    }

    /**
     * Resolve ID portofolio dokter dari tabel doctors untuk user berperan dokter.
     */
    private function resolveDoctorPortfolioId(User $user): ?string
    {
        $doc = DB::table('doctors')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhere(function ($sub) use ($user) {
                        $sub->whereNull('user_id')
                            ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))]);
                    });
                }
            })
            ->first(['id']);

        return $doc?->id ? (string) $doc->id : null;
    }

    /**
     * Tampilkan halaman login resmi B2B (Pengurus Pusat / Cabang / Admin POGI)
     */
    public function showLoginForm()
    {
        try {
            if (Auth::check()) {
                $user = Auth::user();
                if ($user && $user->isDoctor()) {
                    $docId = $this->resolveDoctorPortfolioId($user) ?? 'doc-001';
                    return redirect()->route('doctors.show', ['id' => $docId]);
                }
                return redirect()->route('dashboard');
            }
        } catch (\Throwable $e) {
            session()->flush();
        }

        return view('login');
    }

    /**
     * Tampilkan halaman login khusus Portal Mandiri Dokter Sp.OG (B2C via Akun LMS Plataran Sehat)
     */
    public function showDoctorLoginForm()
    {
        try {
            if (Auth::check()) {
                $user = Auth::user();
                if ($user && $user->isDoctor()) {
                    return redirect()->route('doctor.portal.overview');
                }
                return redirect()->route('dashboard');
            }
        } catch (\Throwable $e) {
            session()->flush();
        }

        return view('doctor-login');
    }

    /**
     * Proses autentikasi login pengguna B2B
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $password = $credentials['password'];

        // Proteksi Brute-force (Rate Limiting: Maks 5 percobaan per menit)
        $throttleKey = Str::transliterate($email . '|' . $request->ip());
        if ($this->safeTooManyAttempts($throttleKey, 5)) {
            $seconds = $this->safeAvailableIn($throttleKey);
            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan masuk yang gagal. Silakan coba kembali dalam ' . $seconds . ' detik.',
            ])->withInput($request->only('email'));
        }

        // 1. Cari user di basis data resmi POGI
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->safeRateHit($throttleKey, 60);
            return back()->withErrors([
                'email' => 'ID Pengurus / Email tidak terdaftar dalam basis data resmi POGI.',
            ])->withInput($request->only('email'));
        }

        // 2. Verifikasi status keaktifan akun (ACTIVE / INACTIVE / BLOCK)
        $accStatus = strtoupper((string) ($user->account_status ?? ($user->is_active ? 'ACTIVE' : 'INACTIVE')));
        if ($accStatus === 'BLOCK') {
            return back()->withErrors([
                'email' => 'Akun pengurus ini telah diblokir (BLOCK). Silakan hubungi Super Admin PP POGI.',
            ])->withInput($request->only('email'));
        }
        if ($accStatus !== 'ACTIVE' || !$user->is_active) {
            return back()->withErrors([
                'email' => 'Akun pengurus ini berstatus non-aktif (INACTIVE). Silakan hubungi Sekretariat PP POGI.',
            ])->withInput($request->only('email'));
        }

        // 3. Verifikasi Password menggunakan Bcrypt standar Laravel
        if (!Hash::check($password, $user->getAuthPassword())) {
            $this->safeRateHit($throttleKey, 60);
            return back()->withErrors([
                'password' => 'Kata sandi yang Anda masukkan salah.',
            ])->withInput($request->only('email'));
        }

        // Login berhasil, bersihkan riwayat percobaan gagal
        $this->safeRateClear($throttleKey);

        // 4. Lakukan Login Session secara aman
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_password_version', (int) ($user->password_changed_at?->timestamp ?? 0));

        // 5. Catat waktu aktivitas login terakhir
        try {
            $user->update(['last_login_at' => now()]);
        } catch (\Throwable $e) {}

        // 6. Arahkan pengguna berdasarkan peran resmi (Role-based redirection)
        if ($user->isDoctor()) {
            $docId = $this->resolveDoctorPortfolioId($user) ?? 'doc-001';
            return redirect()->route('doctors.show', ['id' => $docId])
                ->with('success', 'Selamat datang di Portal Mandiri Dokter Sp.OG: ' . $user->name);
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Berhasil masuk ke Konsol Nasional sebagai ' . ($user->role ?? 'Pengurus'));
    }

    /**
     * Proses autentikasi khusus Dokter Sp.OG (B2C SSO dengan Kredensial LMS Plataran Sehat).
     * Mendukung pencarian via No. HP/WhatsApp, Nomor STR, Email, atau Username LMS.
     */
    public function doctorLogin(Request $request)
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:150'],
            'password'   => ['required', 'string', 'max:255'],
        ], [
            'identifier.required' => 'Masukkan No. HP, Nomor STR, Email, atau Username LMS Anda.',
            'password.required'   => 'Masukkan Kata Sandi LMS Plataran Sehat Anda.',
        ]);

        $rawIdentifier = trim($credentials['identifier']);
        $password = $credentials['password'];
        $lowerIdentifier = strtolower($rawIdentifier);

        // Proteksi Brute-force (Rate Limiting: Maks 5 percobaan per menit)
        $throttleKey = Str::transliterate('doctor_login|' . $lowerIdentifier . '|' . $request->ip());
        if ($this->safeTooManyAttempts($throttleKey, 5)) {
            $seconds = $this->safeAvailableIn($throttleKey);
            return back()->withErrors([
                'identifier' => 'Terlalu banyak percobaan masuk yang gagal. Silakan coba kembali dalam ' . $seconds . ' detik.',
            ])->withInput($request->only('identifier'));
        }

        // Normalisasi nomor HP / WhatsApp dan Nomor STR agar fleksibel saat diketik dokter
        $digitsOnly = preg_replace('/\D+/', '', $rawIdentifier) ?? '';
        $phoneCandidates = [];
        if (strlen($digitsOnly) >= 7) {
            if (str_starts_with($digitsOnly, '0')) {
                $intl = '62' . substr($digitsOnly, 1);
                $local = $digitsOnly;
            } elseif (str_starts_with($digitsOnly, '62')) {
                $intl = $digitsOnly;
                $local = '0' . substr($digitsOnly, 2);
            } else {
                $intl = '62' . $digitsOnly;
                $local = '0' . $digitsOnly;
            }
            $phoneCandidates = array_values(array_unique([
                '+' . $intl,
                $intl,
                $local,
                $digitsOnly,
            ]));
        }

        $strStripped = preg_replace('/[^a-zA-Z0-9]/', '', $rawIdentifier) ?? '';

        $doctor = Doctor::whereNull('deleted_at')
            ->where(function ($q) use ($rawIdentifier, $lowerIdentifier, $phoneCandidates, $strStripped) {
                $q->whereRaw('LOWER(email) = ?', [$lowerIdentifier])
                  ->orWhereRaw('LOWER(plataran_sehat_username) = ?', [$lowerIdentifier])
                  ->orWhere('str_number', $rawIdentifier);

                if (strlen($strStripped) >= 6) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(str_number, ''), '.', ''), '-', ''), ' ', '') = ?", [$strStripped]);
                }

                if (!empty($phoneCandidates)) {
                    $q->orWhereIn('whatsapp_number', $phoneCandidates);
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(whatsapp_number, ''), '+', ''), '-', ''), ' ', '') IN (" . implode(',', array_fill(0, count($phoneCandidates), '?')) . ')', array_map(
                        fn($p) => ltrim($p, '+'),
                        $phoneCandidates
                    ));
                }
            })
            ->orderBy('created_at')
            ->first();

        if (!$doctor) {
            $this->safeRateHit($throttleKey, 60);
            return back()->withErrors([
                'identifier' => 'Data Dokter tidak ditemukan. Pastikan No. HP, Nomor STR, Email, atau Username LMS Anda terdaftar di POGI.',
            ])->withInput($request->only('identifier'));
        }

        // Resolve akun User (DOKTER) yang sudah terhubung jika tersedia (sertakan soft-deleted agar penghapusan akun tidak bisa di-bypass)
        $portalUser = null;
        if (!empty($doctor->user_id)) {
            $candidate = User::withTrashed()->find($doctor->user_id);
            if ($candidate && $candidate->isDoctor()) {
                $portalUser = $candidate;
            }
        }

        if (!$portalUser && !empty($doctor->email)) {
            $candidate = User::withTrashed()->where('email', strtolower(trim((string) $doctor->email)))->first();
            if ($candidate && $candidate->isDoctor()) {
                $portalUser = $candidate;
            }
        }

        if ($portalUser && $portalUser->trashed()) {
            return back()->withErrors([
                'identifier' => 'Akun Portal Dokter Anda telah dihapus atau dinonaktifkan. Silakan hubungi Pengurus Pusat/Cabang POGI.',
            ])->withInput($request->only('identifier'));
        }

        // Autentikasi Portal terpisah dari pencabutan Consent Kemenkes:
        // 1) Utamakan users.password_hash jika akun portal aktif sudah ada,
        // 2) Fallback ke plataran_sehat_pass_encrypted (dekripsi aman + kompatibilitas legacy plaintext).
        $rawEncryptedLmsPass = trim((string) ($doctor->plataran_sehat_pass_encrypted ?? ''));
        $storedLmsPass = '';
        if ($rawEncryptedLmsPass !== '') {
            try {
                $storedLmsPass = trim((string) Crypt::decryptString($rawEncryptedLmsPass));
            } catch (\Throwable) {
                $storedLmsPass = $rawEncryptedLmsPass;
            }
        }
        $hasCustomPortalPassword = $portalUser && !empty($portalUser->password_changed_at);
        $hasPortalHash = $portalUser && !empty($portalUser->password_hash);
        $matchedByPortalHash = $hasPortalHash && Hash::check($password, (string) $portalUser->password_hash);
        // Jika dokter sudah mengubah password Portal melalui /profile, jangan izinkan fallback LMS lama menimpanya
        $matchedByLmsPass = !$hasCustomPortalPassword && $storedLmsPass !== '' && hash_equals($storedLmsPass, $password);

        if (!$hasPortalHash && $storedLmsPass === '') {
            return back()->withErrors([
                'password' => 'Akun Portal Dokter / LMS Plataran Sehat untuk dokter ini belum diatur oleh Admin POGI. Silakan hubungi Pengurus Cabang/Admin PIC Anda.',
            ])->withInput($request->only('identifier'));
        }

        if (!$matchedByPortalHash && !$matchedByLmsPass) {
            $this->safeRateHit($throttleKey, 60);
            return back()->withErrors([
                'password' => 'Kata sandi yang Anda masukkan tidak sesuai dengan akun Portal / LMS Plataran Sehat Anda.',
            ])->withInput($request->only('identifier'));
        }

        if ($portalUser && $matchedByLmsPass && !$matchedByPortalHash && !$hasCustomPortalPassword) {
            $portalUser->password_hash = Hash::make($storedLmsPass);
            $portalUser->save();
        }

        if (!$portalUser) {
            $rawEmail = strtolower(trim((string) ($doctor->email ?? '')));
            $emailTakenByAdmin = $rawEmail === '' || User::withTrashed()->where('email', $rawEmail)->exists();
            $cleanDocUuid = str_replace('-', '', (string) $doctor->id);
            $portalEmail = $emailTakenByAdmin
                ? ('dokter.' . $cleanDocUuid . '@portal.pogi.or.id')
                : $rawEmail;

            $portalUser = User::create([
                'id'             => (string) Str::uuid(),
                'role'           => 'DOKTER',
                'full_name'      => $doctor->full_name,
                'email'          => $portalEmail,
                'phone_number'   => $doctor->whatsapp_number,
                'password_hash'  => Hash::make($storedLmsPass),
                'branch_id'      => $doctor->branch_id,
                'is_active'      => true,
                'account_status' => 'ACTIVE',
            ]);
        }

        // Pastikan profil doctors terikat ke user_id & cek status keaktifan
        if ($doctor->user_id !== $portalUser->id) {
            $doctor->user_id = $portalUser->id;
            $doctor->save();
        }

        $accStatus = strtoupper((string) ($portalUser->account_status ?? ($portalUser->is_active ? 'ACTIVE' : 'INACTIVE')));
        if ($accStatus === 'BLOCK' || $accStatus !== 'ACTIVE' || !$portalUser->is_active) {
            return back()->withErrors([
                'identifier' => 'Akun Portal Dokter Anda sedang dinonaktifkan. Silakan hubungi Pengurus Pusat/Cabang POGI.',
            ])->withInput($request->only('identifier'));
        }

        $this->safeRateClear($throttleKey);

        Auth::login($portalUser, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_password_version', (int) ($portalUser->password_changed_at?->timestamp ?? 0));

        try {
            $portalUser->update(['last_login_at' => now()]);
        } catch (\Throwable $e) {}

        return redirect()->route('doctor.portal.overview')
            ->with('success', 'Selamat datang di Portal Mandiri Dokter Sp.OG: ' . $doctor->full_name);
    }

    /**
     * Logout dari sistem
     */
    public function logout(Request $request)
    {
        $wasDoctor = Auth::user()?->isDoctor() ?? false;

        Auth::logout();
        $request->session()->forget(['mock_user_role', 'mock_user_name', 'mock_user_email', 'mock_user_branch_id']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($wasDoctor ? 'doctor.login' : 'login')
            ->with('info', 'Anda telah berhasil keluar dari sistem POGI SKP Tracker.');
    }

    /**
     * Endpoint legacy switch-role dinonaktifkan demi kepatuhan isolasi RBAC.
     */
    public function switchRole(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Pengalihan peran dinonaktifkan. Gunakan konsol RBAC atau akun peran resmi.',
            ], 403);
        }

        return redirect()->route('dashboard')->with('info', 'Pengalihan peran dinonaktifkan demi keamanan RBAC.');
    }
}
