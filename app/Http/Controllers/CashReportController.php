<?php

namespace App\Http\Controllers;

use App\Support\CashReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** F-09: laporan kas bulanan bisa dilihat warga (rincian pemasukan per unit hanya untuk pengurus). */
class CashReportController extends Controller
{
    private function month(Request $request): string
    {
        $month = $request->input('bulan', now()->format('Y-m'));

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }

    public function index(Request $request)
    {
        return view('cash.report', [
            'report' => CashReport::for($this->month($request)),
            'detailed' => ! $request->user()->hasRole('warga'),
        ]);
    }

    public function pdf(Request $request)
    {
        $report = CashReport::for($this->month($request));

        return Pdf::loadView('pdf.cash-report', ['report' => $report, 'detailed' => ! $request->user()->hasRole('warga')])
            ->download('laporan-kas-'.$report['month'].'.pdf');
    }
}
