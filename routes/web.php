<?php

use App\Http\Controllers\Admin\UnitKerjaController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspeksiController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/scan/{token}', [AsetController::class, 'byQr'])->name('aset.qr.public');
Route::get('/qr/{token}.svg', [QrController::class, 'svg'])->name('aset.qr.svg');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/profil/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::patch('/profil/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
    Route::get('/aset/baru', [AsetController::class, 'create'])->middleware('role:admin,manajemen')->name('aset.create');
    Route::post('/aset', [AsetController::class, 'store'])->middleware('role:admin,manajemen')->name('aset.store');
    Route::get('/aset/template-import', [AsetController::class, 'templateImport'])->middleware('role:admin,manajemen')->name('aset.template-import');
    Route::get('/aset/cetak-qr', [AsetController::class, 'cetakQr'])->middleware('role:admin,manajemen')->name('aset.cetak-qr');
    Route::post('/aset/import', [AsetController::class, 'importExcel'])->middleware('role:admin,manajemen')->name('aset.import');
    Route::get('/aset/{aset}/edit', [AsetController::class, 'edit'])->middleware('role:admin,manajemen')->name('aset.edit');
    Route::patch('/aset/{aset}', [AsetController::class, 'update'])->middleware('role:admin,manajemen')->name('aset.update');
    Route::get('/aset/{aset}', [AsetController::class, 'show'])->name('aset.show');
    Route::get('/api/aset/autocomplete', [AsetController::class, 'autocomplete'])->name('aset.autocomplete');
    Route::get('/api/tiket/cek-aktif', [TicketController::class, 'checkActive'])->name('tickets.check-active');
    Route::post('/api/unggah-foto', [TicketController::class, 'uploadWatermarked'])->name('tickets.upload-photo');

    Route::get('/tiket', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tiket/baru', [TicketController::class, 'create'])->middleware('role:tka')->name('tickets.create');
    Route::post('/tiket', [TicketController::class, 'store'])->middleware('role:tka')->name('tickets.store');
    Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::patch('/tiket/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
    Route::post('/tiket/{ticket}/handover', [TicketController::class, 'handover'])->name('tickets.handover');
    Route::post('/tiket/{ticket}/handover/terima', [TicketController::class, 'acceptHandover'])->name('tickets.handover.accept');

    Route::get('/inspeksi', [InspeksiController::class, 'index'])->name('inspeksi.index');
    Route::get('/inspeksi/baru', [InspeksiController::class, 'create'])->middleware('role:tka')->name('inspeksi.create');
    Route::post('/inspeksi', [InspeksiController::class, 'store'])->middleware('role:tka')->name('inspeksi.store');
    Route::get('/inspeksi/{inspeksi}', [InspeksiController::class, 'show'])->name('inspeksi.show');

    Route::get('/pindai', function () {
        return view('scan.index');
    })->name('scan.index');

    Route::middleware('role:admin,manajemen')->group(function () {
        Route::get('/laporan/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
        Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('/unit-kerja', [UnitKerjaController::class, 'index'])->name('unit-kerja.index');
        Route::post('/unit-kerja', [UnitKerjaController::class, 'store'])->name('unit-kerja.store');
        Route::get('/unit-kerja/{unit}/edit', [UnitKerjaController::class, 'edit'])->name('unit-kerja.edit');
        Route::patch('/unit-kerja/{unit}', [UnitKerjaController::class, 'update'])->name('unit-kerja.update');
    });
});
