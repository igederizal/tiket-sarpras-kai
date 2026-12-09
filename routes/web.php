<?php

use App\Http\Controllers\Admin\FormasiKeretaController;
use App\Http\Controllers\Admin\UnitKerjaController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DailyCheckController;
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

Route::middleware(['auth', 'force.password'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/profil/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::patch('/profil/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/api/dashboard/active-tickets', [DashboardController::class, 'activeTickets'])->middleware('role:kupt,tka')->name('dashboard.active-tickets');

    Route::middleware('role:admin')->group(function () {
        Route::get('/aset/template-import', [AsetController::class, 'templateImport'])->name('aset.template-import');
        Route::get('/aset/baru', [AsetController::class, 'create'])->name('aset.create');
        Route::post('/aset', [AsetController::class, 'store'])->name('aset.store');
        Route::post('/aset/import', [AsetController::class, 'importExcel'])->name('aset.import');
        Route::get('/aset/{aset}/edit', [AsetController::class, 'edit'])->name('aset.edit');
        Route::patch('/aset/{aset}', [AsetController::class, 'update'])->name('aset.update');
    });
    Route::get('/aset/cetak-qr', [AsetController::class, 'cetakQr'])->middleware('role:kupt')->name('aset.cetak-qr');
    Route::middleware('role:admin,kupt')->group(function () {
        Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
    });
    Route::middleware('role:admin,kupt,tka,dc')->group(function () {
        Route::get('/api/aset/autocomplete', [AsetController::class, 'autocomplete'])->name('aset.autocomplete');
        Route::get('/aset/{aset}', [AsetController::class, 'show'])->name('aset.show');
    });

    Route::middleware('role:kupt,tka')->group(function () {
        Route::get('/api/tiket/cek-aktif', [TicketController::class, 'checkActive'])->name('tickets.check-active');
        Route::post('/api/unggah-foto', [TicketController::class, 'uploadWatermarked'])->name('tickets.upload-photo');
        Route::get('/tiket', [TicketController::class, 'index'])->name('tickets.index');
    });
    Route::middleware('role:tka,kupt')->group(function () {
        Route::get('/tiket/baru', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tiket', [TicketController::class, 'store'])->name('tickets.store');
    });
    Route::middleware('role:kupt,tka')->group(function () {
        Route::patch('/tiket/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
        Route::post('/tiket/{ticket}/handover', [TicketController::class, 'handover'])->name('tickets.handover');
        Route::post('/tiket/{ticket}/handover/terima', [TicketController::class, 'acceptHandover'])->name('tickets.handover.accept');
        Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    });
    Route::middleware('role:tka')->group(function () {
        Route::post('/tiket/{ticket}/ambil', [TicketController::class, 'claim'])->name('tickets.claim');
    });
    Route::middleware('role:kupt')->group(function () {
        Route::post('/tiket/{ticket}/ambil-alih', [TicketController::class, 'takeover'])->name('tickets.takeover');
        Route::post('/tiket/{ticket}/tugaskan', [TicketController::class, 'assign'])->name('tickets.assign');
        Route::post('/tiket/{ticket}/buka-kembali', [TicketController::class, 'reopen'])->name('tickets.reopen');
    });
    Route::get('/api/kereta/{keretaApi}/sarana', [TicketController::class, 'trainAssets'])->middleware('role:tka,kupt')->name('trains.assets');

    Route::middleware('role:kupt,tka')->group(function () {
        Route::get('/inspeksi', [InspeksiController::class, 'index'])->name('inspeksi.index');
        Route::get('/inspeksi/baru', fn () => redirect()->route('daily-checks.index'))->name('inspeksi.create');
        Route::get('/inspeksi/{inspeksi}', [InspeksiController::class, 'show'])->name('inspeksi.show');
    });

    Route::middleware('role:dc,kupt,tka')->prefix('daily-check')->name('daily-checks.')->group(function () {
        Route::get('/', [DailyCheckController::class, 'index'])->name('index');
        Route::get('/rangkaian/{keretaApi}', [DailyCheckController::class, 'show'])->name('show');
        Route::post('/rangkaian/{keretaApi}/item', [DailyCheckController::class, 'storeItem'])->middleware('role:dc,kupt')->name('items.store');
        Route::post('/temuan/{finding}/selesai', [DailyCheckController::class, 'resolveFinding'])->middleware('role:dc,kupt')->name('findings.resolve');
    });

    Route::middleware('role:kupt')->get('/rekap-daily-check', [DailyCheckController::class, 'rekap'])->name('daily-checks.rekap');

    Route::get('/pindai', function () {
        return view('scan.index');
    })->middleware('role:dc,kupt,tka')->name('scan.index');

    Route::middleware('role:management,kupt')->group(function () {
        Route::get('/laporan/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
        Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::get('/users/template-import', [UserManagementController::class, 'templateImport'])->name('users.template-import');
        Route::post('/users/import', [UserManagementController::class, 'importExcel'])->name('users.import');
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

    Route::middleware('role:admin,kupt')->prefix('formasi-ka')->name('trains.')->group(function () {
        Route::get('/', [FormasiKeretaController::class, 'index'])->name('index');
        Route::put('/{keretaApi}', [FormasiKeretaController::class, 'update'])->name('update');
    });
});
