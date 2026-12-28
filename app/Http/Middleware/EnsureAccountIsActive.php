<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Memastikan akun yang sedang login masih berstatus aktif (status_akun === '1').
     * Jika akun dinonaktifkan/resign saat sesi masih hidup, sesi segera dihentikan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ((string) ($user->status_akun ?? '') !== '1') {
                Auth::logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Akun Anda tidak aktif. Silakan hubungi HRD.',
                    ], 401);
                }

                return redirect('/login')->withErrors([
                    'username' => 'Akun Anda sudah tidak aktif. Silakan hubungi HRD.',
                ]);
            }

            if ($request->hasSession()) {
                $session = $request->session();
                $boundUserId = $session->get('password_hash_web_user_id');
                $boundHash = $session->get('password_hash_web');
                $currentHash = (string) $user->getAuthPassword();

                if (
                    $boundUserId !== null
                    && (int) $boundUserId === (int) $user->getAuthIdentifier()
                    && is_string($boundHash)
                    && $boundHash !== ''
                    && !hash_equals($boundHash, $currentHash)
                ) {
                    Auth::logout();
                    $session->invalidate();
                    $session->regenerateToken();

                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => 'Sesi Anda berakhir karena password telah diubah. Silakan login kembali.',
                        ], 401);
                    }

                    return redirect('/login')->withErrors([
                        'username' => 'Sesi Anda berakhir karena password telah diubah. Silakan login kembali.',
                    ]);
                }

                $session->put('password_hash_web_user_id', $user->getAuthIdentifier());
                $session->put('password_hash_web', $currentHash);
            }
        }

        return $next($request);
    }
}
