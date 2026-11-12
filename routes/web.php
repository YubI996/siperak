<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RecipientController;
use App\Http\Controllers\PokmasController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\KecamatanController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PilihRTController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\AnggotaController;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('home2');
    // return redirect()->route('recipients.index');
    // return view('welcome');
});

require __DIR__.'/auth.php';




// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth'])->name('dashboard');

// ROUTES AT DEVELOPMENT
Route::get('/map', function () {
    return view('map');
})->name('map');

Route::get('/form', function () {
    return view('form');
})->name('form');

Route::get('/scan', function () {
    return view('scan');
})->name('scan');

Route::get('/home', function () {
    return view('aplikasi.dashboard2');
})->middleware(['auth'])->name('home2');


Route::get('table', function(){
    return view('table', [
        'users' => User::get(),
    ]);
})->name('datatable');
//ROUTES TEMPLATE
Route::get('/calendar', function () {
    return view('aplikasi.calendar');
})->name('calendar');

Route::get('/dash', function () {
    return view('aplikasi.dashboard2');
})->name('dash');

Route::get('/form2', function () {
    return view('aplikasi.create');
})->name('form2');

Route::get('api/pokmas', [PokmasController::class, 'fetchPokmas'])->name('api.pokmas');

// Berkas di storage/app/public (foto KTP/KK, dokumen, kartu QR). Diarahkan ke sini
// oleh public/.htaccess; controller mewajibkan login atau signed URL.
Route::get('storage/{path}', [StorageController::class, 'show'])->where('path', '.*')->name('storage.show');

Route::get('fetch-penerima', [RecipientController::class, 'get_penerima']);
Route::get('fetch-menu', [MenuController::class, 'get_menu']);
Route::post('api/fetch-kelurahan', [PilihRTController::class, 'fetchKel']);
Route::post('api/fetch-rt', [PilihRTController::class, 'fetchRt']);

Route::middleware(['auth'])->group(function () {
    Route::resource('recipients', RecipientController::class);
    Route::resource('pokmases', PokmasController::class)->middleware('role:1,3,4');
    Route::resource('users', UserController::class)->middleware('role:1,3,4');
    Route::resource('deliveries', DeliveryController::class);
    Route::resource('menus', MenuController::class);
    Route::resource('kecamatan', KecamatanController::class);
    Route::resource('histories', HistoryController::class);
    Route::get('api/documents', [DocumentController::class, 'fetchDocuments'])->name('api.documents');
    Route::get('documents/download/{nomor_tanggal}', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('documents/view/{nomor_tanggal}', [DocumentController::class, 'view'])->name('documents.view');
    Route::resource('documents', DocumentController::class);
    Route::resource('anggotas', AnggotaController::class);
    Route::get('penerima/{slug}', [DeliveryController::class, 'catat'])->name('recipients.scan')->middleware('qr');
    Route::get('/profil/qr/{slug}', [RecipientController::class, 'profil'])->name('recipients.profil');
    Route::get('recipients/qr/{slug}', [RecipientController::class, 'qr'])->name('recipients.qr');
    Route::post('update-status/', [RecipientController::class, 'upStat'])->name('recipients.upStat')->middleware('role:1,3,6');
    Route::post('verifikasi/{slug}', [RecipientController::class, 'upStatVer'])->name('recipients.upStatVerif');
});

