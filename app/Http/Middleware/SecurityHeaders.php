<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $isLocal = app()->environment('local');

        $nonce = base64_encode(random_bytes(16));

        $request->attributes->set('csp_nonce', $nonce);

        view()->share('cspNonce', $nonce);

        /** @var Response $response */
        $response = $next($request);

        // General security headers
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        $response->headers->set(
<<<<<<< Updated upstream
            'Content-Security-Policy',
            "base-uri 'self'; object-src 'none'; frame-ancestors 'self'",
            false
        );
        $response->headers->set(
            'Content-Security-Policy-Report-Only',
            "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com https://kit.fontawesome.com https://code.jquery.com; connect-src 'self' wss://ws-ap1.pusher.com; object-src 'none'; base-uri 'self'; frame-ancestors 'self'",
            false
=======
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
>>>>>>> Stashed changes
        );

        $response->headers->set(
            'Permissions-Policy',
            'camera=(self), microphone=(), geolocation=(self)'
        );

        $response->headers->set(
            'X-Permitted-Cross-Domain-Policies',
            'none'
        );

        $scriptSources = [
            "'self'",
            "'nonce-{$nonce}'",
            "'unsafe-eval'",
            'https://cdn.jsdelivr.net',
            'https://cdnjs.cloudflare.com',
            'https://unpkg.com',
            'https://kit.fontawesome.com',
            'https://code.jquery.com',
        ];

        $styleSources = [
            "'self'",
            "'unsafe-inline'",
            'https://cdn.jsdelivr.net',
            'https://cdnjs.cloudflare.com',
            'https://unpkg.com',
            'https://fonts.googleapis.com',
        ];

        $fontSources = [
            "'self'",
            'data:',
            'https://fonts.gstatic.com',
            'https://ka-f.fontawesome.com',
        ];

        // Image sources
        $imageSources = [
            "'self'",
            'data:',
            'blob:',
            'https:',
        ];

        // Connection sources
        $connectSources = [
            "'self'",
            'https://ka-f.fontawesome.com',
            'https://*.pusher.com',
            'wss://*.pusher.com',
        ];

        // Vite development server
        if ($isLocal) {
            $scriptSources[] = 'http://localhost:5173';
            $scriptSources[] = 'http://127.0.0.1:5173';

            $styleSources[] = 'http://localhost:5173';
            $styleSources[] = 'http://127.0.0.1:5173';

            $connectSources[] = 'http://localhost:5173';
            $connectSources[] = 'http://127.0.0.1:5173';
            $connectSources[] = 'ws://localhost:5173';
            $connectSources[] = 'ws://127.0.0.1:5173';
        }

        // CSP directives
        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",

            'script-src ' . implode(' ', $scriptSources),

            // External CSS + inline CSS
            'style-src ' . implode(' ', $styleSources),

            // Allow inline style attributes
            "style-src-attr 'unsafe-inline'",

            // Allow inline style elements, including dynamically injected styles
            'style-src-elem ' . implode(' ', $styleSources),

            'font-src ' . implode(' ', $fontSources),

            'img-src ' . implode(' ', $imageSources),

            'connect-src ' . implode(' ', $connectSources),

            "frame-src 'self'",
        ];


        $cspPolicy = implode('; ', $directives);

        // CSP Enforcement
        // Existing compatibility baseline
        $response->headers->set(
            'Content-Security-Policy',
            implode('; ', [
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'self'",
            ])
        );

        // CSP Report-Only
        // Full policy monitoring
        $response->headers->set(
            'Content-Security-Policy-Report-Only',
            $cspPolicy
        );

        // HSTS
        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        // Remove server information
        $response->headers->remove('X-Powered-By');

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        return $response;
    }
}
