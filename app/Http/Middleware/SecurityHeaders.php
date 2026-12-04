<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Saat `npm run dev` (file public/hot ada) izinkan server Vite lokal; produksi tetap 'self' saja.
        $vite = (app()->environment('local') && file_exists(public_path('hot'))) ? ' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173' : '';
        $ws = $vite ? ' ws://localhost:5173 ws://127.0.0.1:5173 ws://[::1]:5173' : '';

        $csp = "default-src 'self'; script-src 'self'$vite; style-src 'self' 'unsafe-inline'$vite; img-src 'self' data:; "
             ."font-src 'self'$vite; connect-src 'self'$vite$ws; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
        return $response;
    }
}
