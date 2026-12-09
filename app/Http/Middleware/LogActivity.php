<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogRecorder;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogActivity
{
    /**
     * Route names excluded from request-level activity logging to prevent noise
     * or duplicate entries (auth events are recorded by AuthActivityLogSubscriber).
     */
    private const IGNORED_ROUTE_NAMES = [
        'login',
        'logout',
        'register',
        'password.*',
        'user.dropdown',
        'change.user',
        'notifications.fetch',
        'notifications.unread-count',
        'notifications.modal-content',
        'session.keep-alive',
        'csrf-token.refresh',
        'activity.log.chart',
        'cekip',
        'shift.pending',
    ];

    /**
     * URL path patterns excluded from request-level activity logging.
     */
    private const IGNORED_PATHS = [
        'login',
        'logout',
        'user-dropdown',
        'notifications/fetch',
        'notifications/unread-count',
        'notifications/modal-content',
        'session/keep-alive',
        'csrf-token',
        'activity-log/data',
        'cekip',
        'pusher/auth',
        'webpush/status',
        'webpush/vapid-key',
        'audit/status',
        'audit/data',
        'partials/*',
        'livewire/*',
        '_debugbar/*',
        'ignition/*',
        'sanctum/*',
    ];

    public function __construct(private readonly ActivityLogRecorder $recorder)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!$this->shouldLog($request)) {
            return $response;
        }

        $status = $this->resolveStatus($request, $response);
        if ($status === null) {
            return $response;
        }

        $detail = $this->recorder->buildRequestDetail($request);

        $this->recorder->record($request, Auth::id(), $status, $detail);

        return $response;
    }

    private function shouldLog(Request $request): bool
    {
        if (!Auth::check()) {
            return false;
        }

        if ($request->attributes->get('_activity_logged_logout') === true) {
            return false;
        }

        if ($request->attributes->get('_activity_logged_auth') === true && !$request->isMethod('GET')) {
            return false;
        }

        $method = strtoupper($request->method());
        if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
            return false;
        }

        foreach (self::IGNORED_ROUTE_NAMES as $pattern) {
            if ($request->routeIs($pattern)) {
                return false;
            }
        }

        if ($request->is(self::IGNORED_PATHS)) {
            return false;
        }

        if ($method === 'GET' && ($request->ajax() || $request->expectsJson())) {
            return false;
        }

        return true;
    }

    private function resolveStatus(Request $request, mixed $response): ?string
    {
        $isSuccessful = !is_object($response)
            || !method_exists($response, 'getStatusCode')
            || $response->getStatusCode() < 400;

        if ($request->routeIs('absensi.masuk')) {
            return $isSuccessful ? 'Absen Masuk' : null;
        }

        if ($request->routeIs('absensi.keluar')) {
            return $isSuccessful ? 'Absen Keluar' : null;
        }

        return match (strtoupper($request->method())) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            'GET' => 'visit',
            default => null,
        };
    }
}
