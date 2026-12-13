<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AnnouncementFeedController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\CashReportController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\Resident;
use App\Support\Menu;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal pencari rumah (publik, tanpa login, tanpa data penghuni)
|--------------------------------------------------------------------------
*/
Route::name('portal.')->group(function () {
    Route::get('/', [Portal\PortalController::class, 'home'])->name('home');
    Route::get('/katalog', [Portal\PortalController::class, 'catalog'])->name('catalog');
    Route::get('/unit/{code}', [Portal\PortalController::class, 'unit'])->name('unit');
    Route::get('/site-plan', [Portal\PortalController::class, 'siteplan'])->name('siteplan');
    Route::get('/lokasi', [Portal\PortalController::class, 'location'])->name('location');
    Route::get('/privasi', [Portal\PortalController::class, 'privacy'])->name('privacy');
    Route::get('/api/units/status', [Portal\PortalController::class, 'status'])->name('units.status');
    Route::post('/unit/{code}/minat', [Portal\LeadController::class, 'store'])->middleware('throttle:leads')->name('lead');
});

Route::post('/webhooks/pembayaran', PaymentWebhookController::class)->middleware('throttle:120,1')->name('webhooks.payment');

/*
|--------------------------------------------------------------------------
| Masuk dengan nomor HP + OTP (F-01)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [OtpLoginController::class, 'create'])->name('login');
    Route::post('/masuk', [OtpLoginController::class, 'send'])->middleware('throttle:otp')->name('login.send');
    Route::get('/masuk/verifikasi', [OtpLoginController::class, 'verifyForm'])->name('login.verify');
    Route::post('/masuk/verifikasi', [OtpLoginController::class, 'verify'])->middleware('throttle:20,1')->name('login.verify.submit');
});
Route::post('/keluar', [OtpLoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/beranda', fn () => redirect()->route(Menu::homeRoute(auth()->user())))->name('app.home');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/pengumuman', [AnnouncementFeedController::class, 'index'])->name('announcements.feed');
    Route::get('/pengumuman/{announcement}', [AnnouncementFeedController::class, 'show'])->name('announcements.view');

    Route::get('/laporan-kas', [CashReportController::class, 'index'])->middleware('can:cash.report')->name('cash.report');
    Route::get('/laporan-kas/pdf', [CashReportController::class, 'pdf'])->middleware('can:cash.report')->name('cash.report.pdf');

    Route::get('/kuitansi/{payment}', [ReceiptController::class, 'show'])->name('receipts.show');

    // berkas pribadi: diperiksa hak aksesnya, tidak ada di /storage publik
    Route::get('/berkas/pengaduan/{ticket}', [FileController::class, 'ticket'])->name('files.ticket');
    Route::get('/berkas/pengaduan/{ticket}/aktivitas/{activity}', [FileController::class, 'ticketActivity'])->scopeBindings()->name('files.ticket-activity');
    Route::get('/berkas/kas/{transaction}', [FileController::class, 'cashProof'])->middleware('can:cash.report')->name('files.cash-proof');

    /*
    |----------------------------------------------------------------------
    | Portal warga (pemilik / penyewa)
    |----------------------------------------------------------------------
    */
    Route::prefix('warga')->name('resident.')->middleware('can:resident.portal')->group(function () {
        Route::get('/', [Resident\HomeController::class, 'index'])->name('home');
        Route::get('/unit-saya', [Resident\HomeController::class, 'unit'])->name('unit');

        Route::get('/tagihan', [Resident\BillController::class, 'index'])->name('bills.index');
        Route::get('/tagihan/{bill}', [Resident\BillController::class, 'show'])->name('bills.show');
        Route::post('/tagihan/{bill}/bayar', [Resident\BillController::class, 'pay'])->name('bills.pay');
        Route::get('/pembayaran/{payment}', [Resident\BillController::class, 'payment'])->name('payments.show');
        Route::get('/pembayaran/{payment}/status', [Resident\BillController::class, 'paymentStatus'])->name('payments.status');
        Route::post('/pembayaran/{payment}/simulasi', [Resident\BillController::class, 'simulate'])->name('payments.simulate');

        Route::get('/pengaduan', [Resident\TicketController::class, 'index'])->name('tickets.index');
        Route::get('/pengaduan/buat', [Resident\TicketController::class, 'create'])->name('tickets.create');
        Route::post('/pengaduan', [Resident\TicketController::class, 'store'])->name('tickets.store');
        Route::get('/pengaduan/{ticket}', [Resident\TicketController::class, 'show'])->name('tickets.show');
        Route::post('/pengaduan/{ticket}/konfirmasi', [Resident\TicketController::class, 'confirm'])->name('tickets.confirm');
        Route::post('/pengaduan/{ticket}/belum-beres', [Resident\TicketController::class, 'reopen'])->name('tickets.reopen');

        Route::get('/fasilitas', [Resident\FacilityController::class, 'index'])->name('facilities.index');
        Route::post('/fasilitas/reservasi', [Resident\FacilityController::class, 'store'])->name('facilities.store');
        Route::delete('/fasilitas/reservasi/{reservation}', [Resident\FacilityController::class, 'cancel'])->name('facilities.cancel');
    });

    /*
    |----------------------------------------------------------------------
    | Panel pengelola, bendahara, keamanan, pemasaran, super admin
    |----------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');

        // Unit, warga, kendaraan (F-02) + status jual, harga, progres (F-13–F-15)
        Route::middleware('can:units.view')->group(function () {
            Route::get('/unit', [Admin\UnitController::class, 'index'])->name('units.index');
            Route::get('/unit/impor', [Admin\ImportController::class, 'create'])->middleware('can:units.manage')->name('units.import');
            Route::get('/unit/impor/templat', [Admin\ImportController::class, 'template'])->middleware('can:units.manage')->name('units.import.template');
            Route::post('/unit/impor', [Admin\ImportController::class, 'store'])->middleware('can:units.manage')->name('units.import.store');
            Route::get('/unit/{unit}', [Admin\UnitController::class, 'show'])->name('units.show');
        });
        Route::middleware('can:units.sales')->group(function () {
            Route::get('/unit-baru', [Admin\UnitController::class, 'create'])->name('units.create');
            Route::post('/unit', [Admin\UnitController::class, 'store'])->name('units.store');
            Route::put('/unit/{unit}/penjualan', [Admin\UnitController::class, 'updateSales'])->name('units.sales');
            Route::post('/unit/{unit}/progres', [Admin\UnitController::class, 'storeProgress'])->name('units.progress');
        });
        Route::middleware('can:units.manage')->group(function () {
            Route::put('/unit/{unit}/hunian', [Admin\UnitController::class, 'updateOccupancy'])->name('units.occupancy');
            Route::post('/unit/{unit}/penghuni', [Admin\ResidentController::class, 'store'])->name('residents.store');
            Route::put('/penghuni/{resident}', [Admin\ResidentController::class, 'update'])->name('residents.update');
            Route::delete('/penghuni/{resident}', [Admin\ResidentController::class, 'destroy'])->name('residents.destroy');
            Route::post('/penghuni/{resident}/akses', [Admin\ResidentController::class, 'grant'])->name('residents.grant');
            Route::delete('/penghuni/{resident}/akses', [Admin\ResidentController::class, 'revoke'])->name('residents.revoke');
            Route::post('/unit/{unit}/kendaraan', [Admin\ResidentController::class, 'storeVehicle'])->name('vehicles.store');
            Route::delete('/kendaraan/{vehicle}', [Admin\ResidentController::class, 'destroyVehicle'])->name('vehicles.destroy');
        });

        Route::get('/keamanan', [Admin\SecurityController::class, 'index'])->middleware('can:security.lookup')->name('security.index');

        // Tagihan & pembayaran (F-03, F-04, F-05)
        Route::middleware('can:bills.manage')->group(function () {
            Route::get('/tagihan', [Admin\BillController::class, 'index'])->name('bills.index');
            Route::post('/tagihan/generate', [Admin\BillController::class, 'generate'])->name('bills.generate');
            Route::post('/tagihan/kirim-pengingat', [Admin\BillController::class, 'remind'])->name('bills.remind');
            Route::get('/tagihan/{bill}', [Admin\BillController::class, 'show'])->name('bills.show');
            Route::post('/tagihan/{bill}/tunai', [Admin\BillController::class, 'cash'])->name('bills.cash');
            Route::get('/pembayaran', [Admin\BillController::class, 'payments'])->name('payments.index');
        });

        // Kas lingkungan (F-09)
        Route::middleware('can:cash.manage')->group(function () {
            Route::get('/kas', [Admin\CashController::class, 'index'])->name('cash.index');
            Route::post('/kas', [Admin\CashController::class, 'store'])->name('cash.store');
            Route::delete('/kas/{transaction}', [Admin\CashController::class, 'destroy'])->name('cash.destroy');
        });

        // Pengaduan (F-06)
        Route::middleware('can:tickets.work')->group(function () {
            Route::get('/pengaduan', [Admin\TicketController::class, 'index'])->name('tickets.index');
            Route::get('/pengaduan/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
            Route::post('/pengaduan/{ticket}/tugaskan', [Admin\TicketController::class, 'assign'])->middleware('can:tickets.manage')->name('tickets.assign');
            Route::post('/pengaduan/{ticket}/kerjakan', [Admin\TicketController::class, 'start'])->name('tickets.start');
            Route::post('/pengaduan/{ticket}/selesai', [Admin\TicketController::class, 'resolve'])->name('tickets.resolve');
            Route::post('/pengaduan/{ticket}/tutup', [Admin\TicketController::class, 'close'])->middleware('can:tickets.manage')->name('tickets.close');
            Route::post('/pengaduan/{ticket}/catatan', [Admin\TicketController::class, 'comment'])->name('tickets.comment');
        });

        // Pengumuman (F-07)
        Route::resource('pengumuman', Admin\AnnouncementController::class)
            ->parameters(['pengumuman' => 'announcement'])->except('show')
            ->names('announcements')->middleware('can:announcements.manage');

        // Peminat (F-16)
        Route::middleware('can:leads.manage')->group(function () {
            Route::get('/peminat', [Admin\LeadController::class, 'index'])->name('leads.index');
            Route::put('/peminat/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
        });

        // Fasilitas (F-11)
        Route::middleware('can:facilities.manage')->group(function () {
            Route::get('/fasilitas', [Admin\FacilityController::class, 'index'])->name('facilities.index');
            Route::post('/fasilitas', [Admin\FacilityController::class, 'store'])->name('facilities.store');
            Route::put('/fasilitas/{facility}', [Admin\FacilityController::class, 'update'])->name('facilities.update');
            Route::delete('/reservasi/{reservation}', [Admin\FacilityController::class, 'cancel'])->name('reservations.cancel');
        });

        // Sistem (super admin)
        Route::resource('pengguna', Admin\UserController::class)
            ->parameters(['pengguna' => 'user'])->except(['show', 'destroy'])
            ->names('users')->middleware('can:users.manage');
        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/tipe-rumah', [Admin\HouseTypeController::class, 'index'])->name('house-types.index');
            Route::post('/tipe-rumah', [Admin\HouseTypeController::class, 'store'])->name('house-types.store');
            Route::put('/tipe-rumah/{houseType}', [Admin\HouseTypeController::class, 'update'])->name('house-types.update');
            Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
        });
        Route::get('/audit', [Admin\AuditController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
    });
});
