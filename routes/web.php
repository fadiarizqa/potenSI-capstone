<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterAcademicController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\ProfilKarierController;
use App\Http\Controllers\Mahasiswa\ResubmitController;
use App\Http\Controllers\Mahasiswa\StatusVerifikasiController;
use App\Http\Controllers\Prodi\ApprovalController;
use App\Http\Controllers\Prodi\DashboardController as ProdiDashboardController;
use App\Http\Controllers\Prodi\DataMahasiswaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->role->homeRoute())
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/registrasi', [RegisterController::class, 'create'])->name('register');
    Route::post('/registrasi', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/registrasi/nilai-akademik', [RegisterAcademicController::class, 'create'])->name('register.akademik');
    Route::post('/registrasi/nilai-akademik', [RegisterAcademicController::class, 'store'])->name('register.akademik.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/dashboard', MahasiswaDashboardController::class)->name('dashboard');
        Route::get('/khs', [ProfilKarierController::class, 'khs'])->name('khs');

        Route::controller(StatusVerifikasiController::class)->group(function () {
            Route::get('/status-verifikasi', 'index')->name('status-verifikasi.index');
            Route::get('/status-verifikasi/{nomor}', 'show')->whereNumber('nomor')->name('status-verifikasi.show');
            Route::get('/kegiatan/{kegiatan}/bukti', 'bukti')->name('kegiatan.bukti');
        });

        Route::controller(ResubmitController::class)->group(function () {
            Route::get('/status-verifikasi/{nomor}/resubmit', 'form')->whereNumber('nomor')->name('status-verifikasi.resubmit');
            Route::post('/status-verifikasi/{nomor}/resubmit', 'simpan')->whereNumber('nomor')->name('status-verifikasi.resubmit.simpan');
        });

        Route::controller(ProfilKarierController::class)->prefix('profil-karier')->name('profil-karier.')->group(function () {
            Route::get('/', 'profil')->name('profil');
            Route::post('/', 'simpanProfil')->name('profil.store');
            Route::get('/akademik', 'akademik')->name('akademik');
            Route::get('/non-akademik', 'nonAkademik')->name('non-akademik');
            Route::post('/non-akademik', 'submit')->name('submit');
        });
    });

    Route::middleware('role:prodi')->prefix('prodi')->name('prodi.')->group(function () {
        Route::get('/dashboard', ProdiDashboardController::class)->name('dashboard');

        Route::controller(ApprovalController::class)->group(function () {
            Route::get('/approval', 'index')->name('approval.index');
            Route::get('/approval/{pengajuan}', 'show')->name('approval.show');
            Route::post('/approval/{pengajuan}/verifikasi', 'verifikasi')->name('approval.verifikasi');
            Route::post('/approval/{pengajuan}/tolak', 'tolak')->name('approval.tolak');
            Route::get('/kegiatan/{kegiatan}/bukti', 'bukti')->name('kegiatan.bukti');
            Route::get('/mahasiswa/{user}/khs', 'khs')->name('khs');
        });

        Route::controller(DataMahasiswaController::class)->prefix('data-mahasiswa')->name('data-mahasiswa.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/unduh', 'unduh')->name('unduh');
            Route::get('/{user}', 'show')->name('show');
        });
    });
});
