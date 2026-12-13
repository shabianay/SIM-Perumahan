<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\ReminderLog;
use App\Models\Setting;
use App\Notifications\GeneralNotification;
use Carbon\CarbonInterface;

/**
 * F-05: pengingat sebelum & sesudah jatuh tempo. Jadwal diatur admin di Pengaturan
 * (mis. "3,1" hari sebelum dan "1,7" hari sesudah). Dikirim ke lonceng aplikasi dan WhatsApp.
 */
class ReminderService
{
    public function run(?CarbonInterface $today = null): int
    {
        $today = ($today ?? today())->copy()->startOfDay();
        $schedule = [];
        foreach (Setting::intList('reminder_days_before') as $d) {
            $schedule["sebelum_{$d}"] = $today->copy()->addDays($d); // jatuh tempo d hari lagi
        }
        foreach (Setting::intList('reminder_days_after') as $d) {
            $schedule["sesudah_{$d}"] = $today->copy()->subDays($d); // jatuh tempo d hari lalu
        }

        $sent = 0;
        foreach ($schedule as $kind => $dueDate) {
            Bill::unpaid()->whereDate('due_date', $dueDate)
                ->with('unit.residents.user')
                ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'paid'))
                ->get()
                ->each(function (Bill $bill) use ($kind, &$sent) {
                    $log = ReminderLog::firstOrCreate(['bill_id' => $bill->id, 'kind' => $kind], ['sent_at' => now()]);
                    if (! $log->wasRecentlyCreated) {
                        return;
                    }
                    [$when, $days] = explode('_', $kind);
                    $title = $when === 'sebelum'
                        ? "Tagihan IPL jatuh tempo {$days} hari lagi"
                        : "Tagihan IPL lewat jatuh tempo {$days} hari";
                    foreach ($bill->unit->residents as $resident) {
                        $resident->user?->notify(new GeneralNotification(
                            $title,
                            'IPL '.period_label($bill->period).' unit '.$bill->unit->code.' sebesar '.rupiah($bill->amount).' (jatuh tempo '.tanggal($bill->due_date).').',
                            route('resident.bills.show', $bill),
                            whatsapp: true,
                        ));
                    }
                    $sent++;
                });
        }

        return $sent;
    }
}
