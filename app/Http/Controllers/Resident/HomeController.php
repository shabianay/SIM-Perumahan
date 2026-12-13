<?php

namespace App\Http\Controllers\Resident;

use App\Models\Announcement;
use App\Models\Ticket;
use App\Support\CashReport;
use Illuminate\Http\Request;

class HomeController extends ResidentController
{
    public function index(Request $request)
    {
        $unit = $this->currentUnit($request)->load('houseType');

        return view('resident.home', [
            'unit' => $unit,
            'unpaid' => $unit->bills()->unpaid()->orderBy('period')->get(),
            'announcements' => Announcement::published()->forBlock($unit->block)->orderByDesc('is_pinned')->latest('published_at')->limit(3)->get(),
            'tickets' => $request->user()->hasRole('warga')
                ? Ticket::where('reporter_id', $request->user()->id)->open()->latest()->limit(3)->get()
                : collect(),
            'cash' => CashReport::for(now()->format('Y-m')),
        ]);
    }

    public function unit(Request $request)
    {
        $unit = $this->currentUnit($request)->load(['houseType', 'residents', 'vehicles']);

        return view('resident.unit', compact('unit'));
    }
}
