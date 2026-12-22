<?php

namespace App\Http\Middleware;

use App\Models\activityLog;
use App\Services\ActivityLogRecorder;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class DetectSessionExpired
{
    public function __construct(private readonly ActivityLogRecorder $recorder)
    {
    }

    public function handle($request, Closure $next)
    {
        if (Session::has('last_user_id') && !Auth::check()) {
            $userId = Session::get('last_user_id');

            $lastLog = activityLog::where('user_id', $userId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();
            if (!$lastLog || strtolower((string) $lastLog->status) !== 'logout') {
                $this->recorder->record(
                    $request instanceof Request ? $request : null,
                    $userId,
                    'logout',
                    'Session expired'
                );
            }

            Session::forget('last_user_id');
        }

        return $next($request);
    }
}
