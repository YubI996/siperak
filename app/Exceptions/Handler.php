<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use PDOException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Error basis data (SQL, nama tabel/kolom, host DB) tidak boleh tampil ke pengguna.
        // Detailnya tetap tercatat di storage/logs lewat report() bawaan.
        $this->renderable(function (QueryException $e, $request) {
            return $this->renderDatabaseError($request);
        });
        $this->renderable(function (PDOException $e, $request) {
            return $this->renderDatabaseError($request);
        });
    }

    /**
     * Pesan generik untuk error basis data. Detail lengkap hanya ditampilkan
     * bila APP_ENV=local dan APP_DEBUG=true (return null = pakai renderer bawaan).
     */
    protected function renderDatabaseError($request)
    {
        if (config('app.debug') && app()->environment('local')) {
            return null;
        }

        $message = 'Terjadi gangguan pada basis data. Silakan coba lagi beberapa saat lagi atau hubungi admin.';

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 500);
        }

        return response()->view('errors.database', ['message' => $message], 500);
    }
}
