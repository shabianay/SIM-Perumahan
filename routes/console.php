<?php

use App\Models\Payment;
use App\Services\BillingService;
use App\Services\ReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('ipl:generate {period? : Periode YYYY-MM, default bulan ini}', function (BillingService $billing) {
    $period = $this->argument('period') ?? now()->format('Y-m');
    if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
        $this->error('Format periode harus YYYY-MM.');

        return 1;
    }
    $result = $billing->generate($period);
    $this->info("Tagihan {$period}: {$result['created']} dibuat, {$result['skipped']} dilewati (sudah ada).");
})->purpose('F-03: buat tagihan IPL bulanan untuk semua unit');

Artisan::command('ipl:remind', function (ReminderService $reminders) {
    $this->info('Pengingat terkirim untuk '.$reminders->run().' tagihan.');
})->purpose('F-05: kirim pengingat sebelum/sesudah jatuh tempo');

Artisan::command('payments:expire', function () {
    $n = Payment::where('status', 'pending')->where('expires_at', '<', now())->update(['status' => 'expired']);
    $this->info("{$n} transaksi kedaluwarsa.");
})->purpose('Tandai kode bayar yang kedaluwarsa');

Schedule::command('ipl:generate')->monthlyOn(1, '00:05');
Schedule::command('ipl:remind')->dailyAt('08:00');
Schedule::command('payments:expire')->everyFifteenMinutes();
Schedule::command('backup:database')->dailyAt('01:00');
