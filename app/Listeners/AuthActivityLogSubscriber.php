<?php

namespace App\Listeners;

use App\Services\ActivityLogRecorder;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;

class AuthActivityLogSubscriber
{
    public function __construct(private readonly ActivityLogRecorder $recorder)
    {
    }

    public function handleLogin(Login $event): void
    {
        if ($this->shouldSkip($event->guard) || !$event->user) {
            return;
        }

        $request = request();
        $userId = $event->user->getAuthIdentifier();

        if ($request instanceof Request) {
            $request->attributes->set('_activity_logged_auth', true);

            if ($request->hasSession()) {
                $request->session()->put('last_user_id', $userId);
            }
        }

        $this->recorder->record(
            $request instanceof Request ? $request : null,
            $userId,
            'login'
        );
    }

    public function handleLogout(Logout $event): void
    {
        if ($this->shouldSkip($event->guard) || !$event->user) {
            return;
        }

        $request = request();

        if ($request instanceof Request) {
            if ($request->attributes->get('_activity_logged_logout') === true) {
                return;
            }

            $request->attributes->set('_activity_logged_logout', true);

            if ($request->hasSession()) {
                $request->session()->forget('last_user_id');
            }
        }

        $this->recorder->record(
            $request instanceof Request ? $request : null,
            $event->user->getAuthIdentifier(),
            'logout'
        );
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'handleLogin']);
        $events->listen(Logout::class, [self::class, 'handleLogout']);
    }

    private function shouldSkip(?string $guard): bool
    {
        if ($guard !== null && $guard !== 'web') {
            return true;
        }

        if (app()->runningInConsole()) {
            return !app()->runningUnitTests() && !defined('PHPUNIT_COMPOSER_INSTALL');
        }

        return false;
    }
}
