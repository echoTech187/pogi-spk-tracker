<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveUserOnly
{
    /**
     * Memastikan hanya user berstatus aktif yang dapat berinteraksi dengan sistem
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $accStatus = strtoupper((string) ($user->account_status ?? ($user->is_active ? 'ACTIVE' : 'INACTIVE')));
        if ($accStatus !== 'ACTIVE' || !$user->is_active) {
            auth()->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $msg = $accStatus === 'BLOCK'
                ? 'Akun Anda telah diblokir (BLOCK) oleh Super Admin. Silakan hubungi Sekretariat PP POGI.'
                : 'Akun pengurus Anda berstatus non-aktif (INACTIVE). Silakan hubungi administrator.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return redirect()->route('login')->with('error', $msg);
        }

        if ($request->hasSession()) {
            $currentPwVer = (int) ($user->password_changed_at?->timestamp ?? 0);
            $hasPwVer = $request->session()->has('auth_password_version');
            $sessionPwVer = (int) $request->session()->get('auth_password_version', 0);
            $viaRememberMismatch = auth()->viaRemember() && $currentPwVer > 0 && (!$hasPwVer || $sessionPwVer !== $currentPwVer);
            if (($hasPwVer && $sessionPwVer !== $currentPwVer) || $viaRememberMismatch) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $msg = 'Sesi Anda telah berakhir karena perubahan kata sandi. Silakan login kembali.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 401);
                }

                return redirect()->route('login')->with('error', $msg);
            }
        }

        return $next($request);
    }
}
