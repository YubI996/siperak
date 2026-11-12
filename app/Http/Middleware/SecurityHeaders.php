<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;

/**
 * Header keamanan untuk semua respons: HSTS, CSP, Referrer-Policy, dan kawan-kawan.
 *
 * Daftar host CSP diambil dari CDN yang benar-benar dipakai view (unpkg, jsdelivr,
 * datatables, jquery, highcharts, Google Fonts/Bunny Fonts, reCAPTCHA, tile peta).
 * Bila menambah library dari CDN baru, tambahkan host-nya di sini. Untuk menguji
 * perubahan tanpa memblokir apa pun, set CSP_REPORT_ONLY=true di .env.
 *
 * 'unsafe-inline' masih diperlukan karena banyak view memakai <script>/<style>
 * inline dan atribut onclick; 'unsafe-eval' diperlukan oleh Alpine.js (halaman auth).
 */
class SecurityHeaders
{
    private const SCRIPT_HOSTS = [
        'https://unpkg.com',
        'https://cdn.jsdelivr.net',
        'https://cdn.datatables.net',
        'https://code.jquery.com',
        'https://ajax.googleapis.com',
        'https://code.highcharts.com',
        'https://www.google.com',       // reCAPTCHA
        'https://www.gstatic.com',      // reCAPTCHA
    ];

    private const STYLE_HOSTS = [
        'https://unpkg.com',
        'https://cdn.jsdelivr.net',
        'https://cdn.datatables.net',
        'https://code.highcharts.com',
        'https://fonts.googleapis.com',
        'https://fonts.bunny.net',
    ];

    private const FONT_HOSTS = [
        'https://fonts.gstatic.com',
        'https://fonts.bunny.net',
        'https://cdn.jsdelivr.net',
        'https://unpkg.com',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Kamera dipakai pemindai QR, lokasi dipakai peta.
        $headers->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=(), payment=(), usb=()');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $cspHeader = config('app.csp_report_only')
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        if (! $headers->has('Content-Security-Policy') && ! $headers->has('Content-Security-Policy-Report-Only')) {
            $headers->set($cspHeader, $this->csp($request));
        }

        return $response;
    }

    private function csp(Request $request): string
    {
        $dev = $this->viteDevOrigins();

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => array_merge(["'self'", "'unsafe-inline'", "'unsafe-eval'"], self::SCRIPT_HOSTS, $dev),
            'style-src' => array_merge(["'self'", "'unsafe-inline'"], self::STYLE_HOSTS, $dev),
            'font-src' => array_merge(["'self'", 'data:'], self::FONT_HOSTS),
            // Tile peta (OSM, Mapbox, ArcGIS) dan ikon Leaflet datang dari banyak subdomain.
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'connect-src' => array_merge(["'self'", 'https://api.mapbox.com'], $dev),
            'frame-src' => ["'self'", 'https://www.google.com'],
            'worker-src' => ["'self'", 'blob:'],
            'media-src' => ["'self'", 'blob:'],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
        ];

        $policy = [];
        foreach ($directives as $name => $sources) {
            $policy[] = $name.' '.implode(' ', array_unique($sources));
        }

        if ($request->isSecure()) {
            $policy[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $policy);
    }

    /**
     * Origin Vite dev server (`npm run dev`), hanya bila file public/hot ada.
     */
    private function viteDevOrigins(): array
    {
        $vite = app(Vite::class);

        if (! $vite->isRunningHot()) {
            return [];
        }

        $url = trim(file_get_contents($vite->hotFile()));
        $parts = parse_url($url);

        if (! isset($parts['host'])) {
            return [];
        }

        $hostPort = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return [$url, 'ws://'.$hostPort, 'wss://'.$hostPort];
    }
}
