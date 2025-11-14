<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AbsenteeRecordController;
use App\Http\Controllers\SettingController; // <-- Pastikan ini di-import

// Halaman utama
Route::get('/', function () {
    return redirect()->route('login');
});

// Grup rute yang hanya bisa diakses setelah login
Route::middleware(['auth', 'verified'])->group(function () {
    
    // Halaman Dashboard Umum (Untuk semua role)
    Route::get('/dashboard', [LeaveRequestController::class, 'index'])->name('dashboard');
    
    // Profile (Bawaan Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // === ROLE: KARYAWAN ===
    Route::middleware('role:karyawan')
         ->prefix('cuti')
         ->name('cuti.')
         ->group(function() {
        Route::get('/create', [LeaveRequestController::class, 'create'])->name('create');
        Route::post('/', [LeaveRequestController::class, 'store'])->name('store');
    });

    // === ROLE: KEPALA UNIT ===
    Route::middleware('role:kepala_unit')->group(function() {
        Route::prefix('approval-unit')->name('approval.unit.')->group(function() {
            Route::get('/', [ApprovalController::class, 'indexUnit'])->name('index');
            Route::post('/approve/{id}', [ApprovalController::class, 'approveUnit'])->name('approve');
            Route::post('/reject/{id}', [ApprovalController::class, 'rejectUnit'])->name('reject');
        });
        
        Route::get('/management/unit-karyawan', [UserController::class, 'indexUnit'])
             ->name('management.unit.index');
    });

    // === ROLE: SDM ===
    Route::middleware('role:sdm')->group(function() {
        Route::prefix('approval-sdm')->name('approval.sdm.')->group(function() {
            Route::get('/', [ApprovalController::class, 'indexSdm'])->name('index');
            Route::post('/approve/{id}', [ApprovalController::class, 'approveSdm'])->name('approve');
            Route::post('/reject/{id}', [ApprovalController::class, 'rejectSdm'])->name('reject');
        });
             
        // Rute Data Absensi
        Route::prefix('data-absensi')->name('absentee.')->group(function() {
            Route::get('/', [AbsenteeRecordController::class, 'index'])->name('index');
            Route::get('/show/{user}', [AbsenteeRecordController::class, 'show'])->name('show');
            Route::get('/edit/{user}', [AbsenteeRecordController::class, 'edit'])->name('edit');
            Route::patch('/update/{user}', [AbsenteeRecordController::class, 'update'])->name('update');
        });

        // Rute Edit Catatan (INI YANG DIPERBAIKI)
        Route::prefix('settings')->name('settings.')->group(function() {
            Route::get('/notes', [SettingController::class, 'edit'])->name('notes.edit');
            Route::patch('/notes', [SettingController::class, 'update'])->name('notes.update');
        });
    });

    // === ROLE: PENGURUS ===
    Route::middleware('role:pengurus')->group(function() {
        Route::prefix('laporan')->name('report.')->group(function() {
            Route::get('/', [ReportController::class, 'index'])->name('index');
        });
    });

    // === RUTE GABUNGAN UNTUK SDM & PENGURUS ===
    Route::middleware('role:sdm,pengurus')
         ->get('/management/semua-karyawan', [UserController::class, 'indexAll'])
         ->name('management.all.index');
});

// Load file auth.php bawaan Breeze
require __DIR__.'/auth.php';