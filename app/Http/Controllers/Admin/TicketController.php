<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    /** Petugas (bukan pengelola) hanya menangani tiket yang ditugaskan kepadanya. */
    private function visible(Request $request)
    {
        return Ticket::query()->when(
            ! $request->user()->can('tickets.manage'),
            fn ($q) => $q->where('assignee_id', $request->user()->id)
        );
    }

    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        abort_unless($this->visible($request)->whereKey($ticket->id)->exists(), 404);
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'terbuka');

        $tickets = $this->visible($request)->with(['unit', 'reporter', 'assignee'])
            ->when($status === 'terbuka', fn ($q) => $q->open())
            ->when(! in_array($status, ['terbuka', 'semua', null], true), fn ($q) => $q->where('status', $status))
            ->when($request->input('kategori'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->boolean('lewat_sla'), fn ($q) => $q->open()->where('sla_due_at', '<', now()))
            ->orderByRaw("CASE status WHEN 'baru' THEN 0 WHEN 'dikerjakan' THEN 1 WHEN 'ditugaskan' THEN 2 WHEN 'menunggu_konfirmasi' THEN 3 ELSE 4 END")
            ->orderBy('sla_due_at')
            ->paginate(20)->withQueryString();

        return view('admin.tickets.index', compact('tickets', 'status'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load(['unit', 'reporter', 'assignee', 'activities.user']);

        $workers = User::where('is_active', true)->whereIn('role', ['pengelola', 'keamanan', 'super_admin'])->orderBy('name')->get()
            ->filter(fn ($u) => Gate::forUser($u)->allows('tickets.work'));

        return view('admin.tickets.show', compact('ticket', 'workers'));
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['assignee_id' => 'required|exists:users,id', 'note' => 'nullable|string|max:500'], [], ['assignee_id' => 'petugas']);
        abort_unless($ticket->isOpen(), 422);
        $this->tickets->assign($ticket, User::findOrFail($data['assignee_id']), $request->user(), $data['note'] ?? null);

        return back()->with('status', 'Tiket ditugaskan.');
    }

    public function start(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        abort_unless(in_array($ticket->status, ['baru', 'ditugaskan'], true), 422);
        if (! $ticket->assignee_id) {
            $ticket->update(['assignee_id' => $request->user()->id, 'assigned_at' => now()]);
        }
        $this->tickets->start($ticket, $request->user());

        return back()->with('status', 'Tiket sedang dikerjakan.');
    }

    public function resolve(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        abort_unless(in_array($ticket->status, ['ditugaskan', 'dikerjakan'], true), 422);
        $data = $request->validate(['note' => 'required|string|max:1000', 'photo' => 'nullable|image|max:5120'], [], ['note' => 'catatan', 'photo' => 'foto']);
        $this->tickets->resolve($ticket, $request->user(), $data['note'], $request->file('photo'));

        return back()->with('status', 'Ditandai selesai. Menunggu konfirmasi warga.');
    }

    public function close(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['note' => 'required|string|max:500'], [], ['note' => 'alasan']);
        abort_unless($ticket->isOpen(), 422);
        $this->tickets->close($ticket, $request->user(), $data['note']);

        return back()->with('status', 'Tiket ditutup.');
    }

    public function comment(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['note' => 'required|string|max:1000'], [], ['note' => 'catatan']);
        $this->tickets->comment($ticket, $request->user(), $data['note']);

        return back();
    }
}
