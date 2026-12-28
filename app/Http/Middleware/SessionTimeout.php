<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogRecorder;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionTimeout
{
    public function __construct(private readonly ActivityLogRecorder $recorder)
    {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next)
    {
        if ($request instanceof Request && ($request->is('logout') || $request->routeIs('logout'))) {
            return $next($request);
        }

        $timeout = 1800;
        $now = time();
        $lastActivity = session('last_activity');

        if ($lastActivity instanceof \Carbon\Carbon) {
            $inactiveSeconds = now()->diffInSeconds($lastActivity);
        } else {
            $inactiveSeconds = time() - (int) $lastActivity;
        }

        if (Auth::check() && $inactiveSeconds > $timeout) {
            $user = Auth::user();

            if ($request instanceof Request) {
                $request->attributes->set('_activity_logged_logout', true);

                if ($request->hasSession()) {
                    $request->session()->forget('last_user_id');
                }
            }

            $this->recorder->record(
                $request instanceof Request ? $request : null,
                $user->id,
                'logout',
                'Session timeout'
            );

            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();

            if ($request instanceof Request && $request->expectsJson()) {
                return response()->json([
                    'message' => 'Session habis karena tidak ada aktivitas',
                ], 401);
            }

            return redirect('/login')->withErrors(['Session habis karena tidak ada aktivitas']);
        }

        session(['last_activity' => $now]);

        return $next($request);
    }
}
