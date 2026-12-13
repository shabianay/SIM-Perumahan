<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $response->headers->set('Content-Security-Policy', $this->policy($request));
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    /**
     * Skrip hanya dari server sendiri: skrip sisipan & atribut onclick ditolak browser.
     * 'unsafe-eval' dibutuhkan Alpine.js (ekspresi x-data); gaya inline dipakai Leaflet & bar progres.
     */
    private function policy(Request $request): string
    {
        $dev = $this->viteDevServer();
        $realtime = $this->reverbOrigin($request);

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'unsafe-eval'", ...$dev],
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net', ...$dev],
            'font-src' => ["'self'", 'data:', 'https://fonts.bunny.net'],
            'img-src' => ["'self'", 'data:', 'blob:', 'https://*.tile.openstreetmap.org', ...$dev],
            'connect-src' => ["'self'", ...$realtime, ...$dev, ...array_map(fn ($o) => preg_replace('/^http/', 'ws', $o), $dev)],
            'worker-src' => ["'self'"],
            'manifest-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            // formulir peminat bisa diteruskan ke WhatsApp pemasaran
            'form-action' => ["'self'", 'https://wa.me', 'https://api.whatsapp.com'],
        ];

        return collect($directives)->map(fn ($v, $k) => $k.' '.implode(' ', array_unique($v)))->implode('; ');
    }

    /** @return list<string> asal server WebSocket Reverb (port berbeda dari situs) */
    private function reverbOrigin(Request $request): array
    {
        $options = config('broadcasting.connections.reverb.options', []);
        if (! config('broadcasting.connections.reverb.key')) {
            return [];
        }
        $host = $options['host'] ?: $request->getHost();
        $scheme = ($options['scheme'] ?? 'https') === 'https' ? 'wss' : 'ws';
        $host = str_contains($host, ':') && ! str_starts_with($host, '[') ? "[{$host}]" : $host;

        return ["{$scheme}://{$host}:".($options['port'] ?? 443)];
    }

    /** @return list<string> server Vite saat `npm run dev` (berkas public/hot) */
    private function viteDevServer(): array
    {
        $hot = public_path('hot');
        if (! app()->environment('local') || ! File::exists($hot)) {
            return [];
        }

        return [rtrim(trim(File::get($hot)), '/')];
    }
}
