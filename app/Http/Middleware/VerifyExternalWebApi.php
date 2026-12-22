<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyExternalWebApi
{
    /**
     * Memverifikasi autentikasi server-to-server dari WebsiteInix secara fail-closed.
     *
     * Mendukung:
     * - Authorization: Bearer <token> atau X-Webhook-Token: <token>
     * - Dual-token rotation (webhook_token + previous_webhook_token opsional)
     * - Mode signed (`api.website:signed`): verifikasi HMAC-SHA256 + timestamp anti-replay
     *   apabila services.external_web.hmac_secret dikonfigurasi.
     */
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $primaryToken = (string) config('services.external_web.webhook_token', '');
        $previousToken = (string) config('services.external_web.previous_webhook_token', '');

        if ($primaryToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'External Web API authentication belum dikonfigurasi pada server.',
            ], 500);
        }

        $providedToken = (string) ($request->bearerToken() ?: $request->header('X-Webhook-Token', ''));

        $tokenMatched = $providedToken !== '' && (
            hash_equals($primaryToken, $providedToken)
            || ($previousToken !== '' && hash_equals($previousToken, $providedToken))
        );

        if (!$tokenMatched) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Token API tidak valid atau tidak disertakan.',
            ], 401);
        }

        if ($mode === 'signed') {
            $hmacSecret = (string) config('services.external_web.hmac_secret', '');

            if ($hmacSecret !== '') {
                $timestampHeader = (string) $request->header('X-Timestamp', '');
                $signatureHeader = (string) $request->header('X-Signature', '');
                $windowSeconds = max(30, (int) config('services.external_web.hmac_window_seconds', 300));

                if ($timestampHeader === '' || !ctype_digit($timestampHeader) || $signatureHeader === '') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthorized. Signature atau timestamp request tidak lengkap.',
                    ], 401);
                }

                $timestamp = (int) $timestampHeader;
                if (abs(now()->timestamp - $timestamp) > $windowSeconds) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthorized. Timestamp request kedaluwarsa.',
                    ], 401);
                }

                $expectedSignature = hash_hmac('sha256', "{$timestamp}.{$request->getContent()}", $hmacSecret);
                if (!hash_equals($expectedSignature, $signatureHeader)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthorized. Signature payload tidak valid.',
                    ], 401);
                }
            }
        }

        return $next($request);
    }
}
