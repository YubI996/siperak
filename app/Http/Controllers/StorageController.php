<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan berkas di storage/app/public lewat Laravel, bukan langsung oleh web server.
 *
 * public/.htaccess mengarahkan semua permintaan /storage/* ke sini, sehingga
 * foto KTP/KK, foto rumah, dokumen, dan kartu QR hanya bisa dibuka oleh
 * pengguna yang login atau pemegang signed URL yang masih berlaku
 * (lihat helper berkas_url() di app/Helpers.php).
 */
class StorageController extends Controller
{
    /**
     * Folder yang boleh dibuka tanpa login (aset tampilan, bukan data pribadi).
     */
    private const PUBLIC_DIRS = ['logo'];

    public function show(Request $request, string $path)
    {
        $path = str_replace('\\', '/', rawurldecode($path));

        if ($path === '' || str_contains($path, "\0") || in_array('..', explode('/', $path), true)) {
            abort(404);
        }

        $isPublic = in_array(explode('/', $path)[0], self::PUBLIC_DIRS, true);

        if (! $isPublic && ! $request->user() && ! $request->hasValidSignature()) {
            if ($request->expectsJson()) {
                abort(401);
            }

            return redirect()->guest(route('login'));
        }

        $disk = Storage::disk('public');
        $root = realpath($disk->path(''));
        $full = realpath($disk->path($path));

        // Tolak symlink/jalur yang keluar dari storage/app/public.
        if ($full === false || $root === false || ! is_file($full)
            || ! str_starts_with($full, $root.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $response = $request->boolean('download')
            ? response()->download($full, basename($full))
            : response()->file($full);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // BinaryFileResponse menandai dirinya "public" secara default; berkas pribadi
        // tidak boleh disimpan di cache bersama (proxy) maupun di browser.
        if ($isPublic) {
            $response->setPublic()->setMaxAge(86400);
        } else {
            $response->setPrivate();
            $response->headers->addCacheControlDirective('no-store');
        }

        return $response;
    }
}
