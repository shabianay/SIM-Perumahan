<?php

namespace App\Http\Controllers\Resident;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;

class TicketController extends ResidentController
{
    public function __construct(private TicketService $tickets) {}

    private function own(Request $request, Ticket $ticket): Ticket
    {
        abort_unless($ticket->reporter_id === $request->user()->id, 404);

        return $ticket;
    }

    public function index(Request $request)
    {
        return view('resident.tickets.index', [
            'tickets' => Ticket::where('reporter_id', $request->user()->id)->latest()->paginate(15),
        ]);
    }

    public function create()
    {
        return view('resident.tickets.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:'.implode(',', array_keys(config('sim.ticket_categories'))),
            'title' => 'required|string|max:120',
            'description' => 'required|string|max:2000',
            'location' => 'nullable|string|max:150',
            'photo' => 'nullable|image|max:5120',
        ], [], ['category' => 'kategori', 'title' => 'judul', 'description' => 'keterangan', 'location' => 'lokasi', 'photo' => 'foto']);

        $data['unit_id'] = $this->currentUnit($request)->id;
        $ticket = $this->tickets->create($request->user(), $data, $request->file('photo'));

        return redirect()->route('resident.tickets.show', $ticket)->with('status', 'Laporan terkirim dengan nomor '.$ticket->number.'.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->own($request, $ticket)->load(['activities.user', 'assignee']);

        return view('resident.tickets.show', compact('ticket'));
    }

    public function confirm(Request $request, Ticket $ticket)
    {
        $this->own($request, $ticket);
        abort_unless($ticket->status === 'menunggu_konfirmasi', 422);
        $this->tickets->confirm($ticket, $request->user());

        return back()->with('status', 'Terima kasih, tiket ditutup.');
    }

    public function reopen(Request $request, Ticket $ticket)
    {
        $this->own($request, $ticket);
        abort_unless($ticket->status === 'menunggu_konfirmasi', 422);
        $data = $request->validate(['note' => 'required|string|max:1000', 'photo' => 'nullable|image|max:5120'], [], ['note' => 'alasan']);
        $this->tickets->reopen($ticket, $request->user(), $data['note'], $request->file('photo'));

        return back()->with('status', 'Laporan dikembalikan ke petugas untuk dikerjakan ulang.');
    }
}
