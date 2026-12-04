<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lapisan pertahanan XSS tambahan: buang tag HTML & null-byte dari semua input teks.
 * (Output tetap di-escape oleh Blade {{ }}; password tidak disentuh.)
 */
class SanitizeInput
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->merge($this->clean($request->input()));
        return $next($request);
    }

    private function clean(array $data, string $parent = ''): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->clean($value, (string) $key);
            } elseif (is_string($value) && ! str_contains(strtolower((string) $key.$parent), 'password')) {
                $data[$key] = trim(strip_tags(str_replace("\0", '', $value)));
            }
        }
        return $data;
    }
}
