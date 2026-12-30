<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\GuruAuthController;
use App\Http\Middleware\HanyaGuru;
use App\Http\Controllers\Walikelas\DashboardController;
use App\Http\Controllers\Walikelas\NotifikasiController;
use App\Http\Controllers\Walikelas\RiwayatController;
use App\Http\Controllers\Walikelas\RuanganController;
use App\Http\Controllers\Api\SensorController;

Route::get('/', function () {
    return redirect()->route('portal');
});

Route::get('/portal', [PageController::class, 'portal'])->name('portal');

Route::get('/login', function () {
    return view('Auth.Login');
})->name('login');

Route::post('/login', [GuruAuthController::class, 'login'])
    ->middleware('throttle:5,1')   // maksimal 5 percobaan per menit
    ->name('login.proses');

Route::post('/logout', [GuruAuthController::class, 'logout'])->name('logout');

Route::prefix('walikelas')->name('walikelas.')->middleware(HanyaGuru::class)->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan');
    Route::get('/ruangan/{room}', [RuanganController::class, 'show'])->name('ruangan.show');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat');
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
    Route::post('/notifikasi/baca', [NotifikasiController::class, 'markRead'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('notifikasi.baca-semua');

    Route::get('/pengaturan', function () {
        return view('WaliKelas.Pengaturan');
    })->name('pengaturan');
});

// Proses login Petugas TU: terbuka untuk umum
Route::post('/tu/login', [PageController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('tu.login.proses');

// Halaman di bawah dijaga di PageController (hanya Petugas TU yang sudah login)
Route::prefix('tu')->name('tu.')->group(function () {
    Route::get('/beranda', [PageController::class, 'beranda'])->name('beranda');
    Route::get('/ruangan', [PageController::class, 'ruangan'])->name('ruangan');
    Route::get('/guru', [PageController::class, 'guru'])->name('guru');
    Route::post('/guru', [PageController::class, 'guruStore'])->name('guru.store');
    Route::put('/guru/{id}', [PageController::class, 'guruUpdate'])->name('guru.update');
    Route::delete('/guru/{id}', [PageController::class, 'guruDestroy'])->name('guru.destroy');
    Route::get('/riwayat', [PageController::class, 'riwayat'])->name('riwayat');
    Route::get('/profil', [PageController::class, 'profil'])->name('profil');
    Route::put('/profil', [PageController::class, 'profilUpdate'])->name('profil.update');
    Route::post('/profil/foto', [PageController::class, 'profilFoto'])->name('profil.foto');
    Route::post('/keluar', [PageController::class, 'logout'])->name('keluar');
});

Route::post('/sensor-readings', [SensorController::class, 'store'])
    ->middleware('throttle:60,1');