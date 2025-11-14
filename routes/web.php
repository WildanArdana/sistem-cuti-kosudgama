<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController; // <-- PASTIKAN INI ADA

// Halaman utama
Route::get('/', function () {
    return view('welcome');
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
        // INI ADALAH BARIS YANG DIPERBAIKI (sebelumnya: Route.::get)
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
        
        Route::get('/management/semua-karyawan', [UserController::class, 'indexAll'])
             ->name('management.all.index');
    });

    // === ROLE: PENGURUS ===
    Route::middleware('role:pengurus')->group(function() {
        Route::prefix('laporan')->name('report.')->group(function() {
            Route::get('/', [ReportController::class, 'index'])->name('index');
        });

        Route::get('/management/semua-karyawan', [UserController::class, 'indexAll'])
             ->name('management.all.index');
    });
});

// Load file auth.php bawaan Breeze
require __DIR__.'/auth.php';