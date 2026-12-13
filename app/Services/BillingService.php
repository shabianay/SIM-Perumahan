<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Setting;
use App\Models\Unit;
use App\Notifications\GeneralNotification;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * F-03: tagihan IPL otomatis per bulan sesuai tipe unit, tanpa tagihan ganda.
 */
class BillingService
{
    /**
     * Unit yang ditagih: unit yang sudah terjual (sudah serah terima ke pemilik).
     *
     * @return array{created:int, skipped:int}
     */
    public function generate(string $period, bool $notify = true): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $dueDay = min(max((int) Setting::get('bill_due_day'), 1), 28);
        $dueDate = $start->copy()->day($dueDay);

        $created = 0;
        $skipped = 0;

        Unit::with(['houseType', 'residents.user'])
            ->where('sales_status', 'terjual')
            ->orderBy('code')
            ->chunk(100, function ($units) use ($period, $dueDate, $notify, &$created, &$skipped) {
                foreach ($units as $unit) {
                    if (Bill::where('unit_id', $unit->id)->where('period', $period)->exists()) {
                        $skipped++;

                        continue;
                    }

                    try {
                        $bill = DB::transaction(fn () => Bill::create([
                            'number' => $this->billNumber($period, $unit),
                            'unit_id' => $unit->id,
                            'period' => $period,
                            'amount' => $unit->houseType->ipl_amount,
                            'due_date' => $dueDate,
                        ]));
                    } catch (QueryException) {
                        // dijaga juga oleh unique index (unit_id, period)
                        $skipped++;

                        continue;
                    }

                    $created++;

                    if ($notify) {
                        foreach ($unit->residents as $resident) {
                            $resident->user?->notify(new GeneralNotification(
                                'Tagihan IPL '.period_label($period),
                                'Tagihan '.rupiah($bill->amount).' untuk unit '.$unit->code.', jatuh tempo '.tanggal($bill->due_date).'.',
                                route('resident.bills.show', $bill),
                            ));
                        }
                    }
                }
            });

        AuditLog::record('tagihan.dibuat', null, ['period' => $period, 'created' => $created, 'skipped' => $skipped]);

        return compact('created', 'skipped');
    }

    public function billNumber(string $period, Unit $unit): string
    {
        return 'IPL/'.str_replace('-', '', $period).'/'.$unit->code;
    }
}
