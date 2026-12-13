<?php

namespace App\Support;

use App\Models\CashTransaction;
use Carbon\Carbon;

/** Laporan kas bulanan (F-09). */
class CashReport
{
    public static function for(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $opening = (int) CashTransaction::where('transaction_date', '<', $start->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'masuk' THEN amount ELSE -amount END), 0) as balance")
            ->value('balance');

        $transactions = CashTransaction::whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('transaction_date')->orderBy('id')->get();

        $income = $transactions->where('type', 'masuk');
        $expense = $transactions->where('type', 'keluar');

        return [
            'month' => $month,
            'label' => $start->translatedFormat('F Y'),
            'opening' => $opening,
            'income_total' => (int) $income->sum('amount'),
            'expense_total' => (int) $expense->sum('amount'),
            'closing' => $opening + (int) $income->sum('amount') - (int) $expense->sum('amount'),
            'income_by_category' => $income->groupBy('category')->map(fn ($g) => ['count' => $g->count(), 'total' => (int) $g->sum('amount')])->sortByDesc('total'),
            'expense_by_category' => $expense->groupBy('category')->map(fn ($g) => ['count' => $g->count(), 'total' => (int) $g->sum('amount')])->sortByDesc('total'),
            'transactions' => $transactions,
            'expenses' => $expense->values(),
        ];
    }
}
