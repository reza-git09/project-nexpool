<?php

use App\Http\Controllers\Admin\LaporanPenjualanController;
use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminMasterController;
use App\Http\Controllers\AdminMasterTransaksiController;
use App\Http\Controllers\Api\AdminMasterTransaksiApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FasilitasController;
use App\Http\Controllers\HargaTiketController;
use App\Http\Controllers\KolamRenangController;
use App\Http\Controllers\PenarikanSaldoController;
use App\Http\Controllers\PoolAdminApplicationController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HALAMAN UTAMA
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/login');

/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLoginForm'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.process');

Route::get('/login/otp', [AuthController::class, 'showOtpForm'])
    ->name('login.otp');

Route::post('/login/otp', [AuthController::class, 'verifyOtp'])
    ->middleware('throttle:10,1')
    ->name('login.otp.verify');

Route::post('/login/otp/resend', [AuthController::class, 'resendOtp'])
    ->middleware('throttle:3,1')
    ->name('login.otp.resend');

Route::get('/logout', [AuthController::class, 'logout'])
    ->name('logout');

/*
|--------------------------------------------------------------------------
| GANTI PASSWORD
|--------------------------------------------------------------------------
*/

Route::get('/admin/ganti-password', [ChangePasswordController::class, 'show'])
    ->middleware(['admin'])
    ->name('admin.change-password');

Route::post('/admin/ganti-password', [ChangePasswordController::class, 'update'])
    ->middleware(['admin'])
    ->name('admin.change-password.process');

/*
|--------------------------------------------------------------------------
| DASHBOARD ADMIN KOLAM
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['admin', 'admin.pool', 'must.change.password'])
    ->name('dashboard');

Route::get('/dashboard/grafik-data', [DashboardController::class, 'chartData'])
    ->middleware(['admin', 'admin.pool', 'must.change.password'])
    ->name('dashboard.chart-data');

/*
|--------------------------------------------------------------------------
| ADMIN MASTER - DASHBOARD
|--------------------------------------------------------------------------
*/

Route::get('/admin-master/dashboard', [AdminMasterController::class, 'index'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.dashboard');

Route::get('/admin-master/dashboard/grafik-pendapatan', [
    AdminMasterController::class,
    'grafikPendapatan',
])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.dashboard.grafik-pendapatan');

/*
|--------------------------------------------------------------------------
| ADMIN MASTER - TRANSAKSI PEMBAYARAN (WEB)
|--------------------------------------------------------------------------
*/

Route::get('/admin-master/transaksi', [
    AdminMasterTransaksiController::class,
    'index',
])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.transaksi.index');

/*
|--------------------------------------------------------------------------
| ADMIN MASTER - MANAJEMEN PENGAJUAN
|--------------------------------------------------------------------------
*/

Route::get('/admin/master/pengajuan', [AdminApplicationController::class, 'index'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.applications.index');

Route::post('/admin/master/pengajuan/{app}/approve', [AdminApplicationController::class, 'approve'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.applications.approve');

Route::post('/admin/master/pengajuan/{app}/reject', [AdminApplicationController::class, 'reject'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.applications.reject');

/*
|--------------------------------------------------------------------------
| PENGAJUAN ADMIN KOLAM RENANG
|--------------------------------------------------------------------------
*/

Route::middleware(['admin', 'admin.pool', 'must.change.password'])
    ->prefix('admin/pengajuan-admin')
    ->name('admin.pool.applications.')
    ->controller(PoolAdminApplicationController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
    });

/*
|--------------------------------------------------------------------------
| LAPORAN PENJUALAN
|--------------------------------------------------------------------------
*/

Route::get('/laporan-penjualan', [LaporanPenjualanController::class, 'index'])
    ->middleware(['admin', 'must.change.password'])
    ->name('admin.laporan.penjualan');

Route::get('/laporan-penjualan/export', [LaporanPenjualanController::class, 'export'])
    ->middleware(['admin', 'must.change.password'])
    ->name('admin.laporan.penjualan.export');

/*
|--------------------------------------------------------------------------
| PENARIKAN SALDO ADMIN KOLAM
|--------------------------------------------------------------------------
*/

Route::get('/penarikan-saldo', [PenarikanSaldoController::class, 'index'])
    ->middleware(['admin', 'must.change.password'])
    ->name('penarikan-saldo.index');

Route::post('/penarikan-saldo', [PenarikanSaldoController::class, 'store'])
    ->middleware(['admin', 'must.change.password'])
    ->name('penarikan-saldo.store');

Route::get('/penarikan-saldo/{withdrawal}/bukti', [PenarikanSaldoController::class, 'showTransferProof'])
    ->middleware(['admin', 'must.change.password'])
    ->name('penarikan-saldo.proof.show');

/*
|--------------------------------------------------------------------------
| PENCAIRAN SALDO ADMIN MASTER
|--------------------------------------------------------------------------
*/

Route::get('/admin-master/penarikan-saldo', [PenarikanSaldoController::class, 'indexForAdminMaster'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.penarikan-saldo.index');

Route::post('/admin-master/penarikan-saldo/{withdrawal}/bukti', [PenarikanSaldoController::class, 'uploadTransferProof'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.penarikan-saldo.proof');

Route::get('/admin-master/penarikan-saldo/{withdrawal}/bukti', [PenarikanSaldoController::class, 'showTransferProof'])
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.penarikan-saldo.proof.show');

/*
|--------------------------------------------------------------------------
| HARGA TIKET
|--------------------------------------------------------------------------
*/

Route::resource('harga-tiket', HargaTiketController::class)
    ->middleware(['admin', 'must.change.password']);

/*
|--------------------------------------------------------------------------
| FASILITAS
|--------------------------------------------------------------------------
*/

Route::resource('fasilitas', FasilitasController::class)
    ->middleware(['admin', 'must.change.password']);

/*
|--------------------------------------------------------------------------
| KOLAM RENANG
|--------------------------------------------------------------------------
*/

Route::resource('kolam-renang', KolamRenangController::class)
    ->middleware(['admin', 'must.change.password']);

/*
|--------------------------------------------------------------------------
| RESERVASI
|--------------------------------------------------------------------------
*/

Route::get('/reservasi/dikonfirmasi', [ReservasiController::class, 'dikonfirmasi'])
    ->middleware(['admin', 'must.change.password'])
    ->name('reservasi.dikonfirmasi');

Route::post(
    '/reservasi/reschedule-requests/{rescheduleRequest}/approve',
    [ReservasiController::class, 'approveReschedule'],
)
    ->middleware(['admin', 'must.change.password'])
    ->name('reservasi.reschedule-requests.approve');

Route::post(
    '/reservasi/reschedule-requests/{rescheduleRequest}/reject',
    [ReservasiController::class, 'rejectReschedule'],
)
    ->middleware(['admin', 'must.change.password'])
    ->name('reservasi.reschedule-requests.reject');

Route::resource('reservasi', ReservasiController::class)
    ->middleware(['admin', 'must.change.password']);

/*
|--------------------------------------------------------------------------
| PROMO
|--------------------------------------------------------------------------
*/

Route::resource('promo', PromoController::class)
    ->middleware(['admin', 'must.change.password']);

/*
|--------------------------------------------------------------------------
| REVIEW
|--------------------------------------------------------------------------
*/

Route::resource('review', ReviewController::class)
    ->middleware(['admin', 'must.change.password']);

/*
|--------------------------------------------------------------------------
| ADMIN MASTER - TRANSAKSI API
|--------------------------------------------------------------------------
*/

Route::prefix('admin/master/api')
    ->middleware(['admin', 'admin.master', 'must.change.password'])
    ->name('admin.master.api.')
    ->group(function () {

        Route::get('/dashboard', [
            AdminMasterTransaksiApiController::class,
            'dashboard',
        ])->name('dashboard');

        Route::get('/transaksi', [
            AdminMasterTransaksiApiController::class,
            'index',
        ])->name('transaksi.index');

        Route::get('/transaksi/{id}', [
            AdminMasterTransaksiApiController::class,
            'show',
        ])->name('transaksi.show');

        Route::get('/kolam', [
            AdminMasterTransaksiApiController::class,
            'kolam',
        ])->name('kolam');
    });
