<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

class VerifyCsrfWhenStateful
{
    public function __construct(
        private readonly VerifyCsrfToken $verifyCsrfToken
    ) {
    }

    /**
     * Terapkan verifikasi CSRF untuk request API yang terautentikasi via session cookie (stateful).
     * Request API stateless yang murni memakai Bearer Personal Access Token Sanctum dilewatkan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if ($bearer !== null && $bearer !== '' && !Auth::guard('web')->check()) {
            $tokenModel = Sanctum::$personalAccessTokenModel;
            if ($tokenModel::findToken($bearer) !== null) {
                return $next($request);
            }
        }

        return $this->verifyCsrfToken->handle($request, $next);
    }
}
