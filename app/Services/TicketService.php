<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F-06 alur pengaduan: warga melapor → pengelola menugaskan petugas → petugas mengerjakan →
 * warga mengonfirmasi (tiket ditutup) atau menolak (dikerjakan ulang).
 */
class TicketService
{
    public function create(User $reporter, array $data, ?UploadedFile $photo = null): Ticket
    {
        $ticket = DB::transaction(function () use ($reporter, $data, $photo) {
            $sla = (int) config("sim.ticket_categories.{$data['category']}.sla", 72);
            $ticket = Ticket::create([
                'number' => 'TMP-'.uniqid(),
                'unit_id' => $data['unit_id'] ?? $reporter->unit()?->id,
                'reporter_id' => $reporter->id,
                'category' => $data['category'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'] ?? null,
                'photo_path' => $photo?->store('tickets', 'local'),
                'status' => 'baru',
                'sla_due_at' => now()->addHours($sla),
            ]);
            $ticket->update(['number' => 'TKT-'.now()->format('ym').'-'.str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT)]);
            $this->log($ticket, $reporter, 'dibuat');

            return $ticket;
        });

        $this->notify(
            User::whereIn('role', ['pengelola', 'super_admin'])->where('is_active', true)->get(),
            'Pengaduan baru '.$ticket->number,
            $ticket->categoryLabel().': '.$ticket->title,
            route('admin.tickets.show', $ticket),
        );

        return $ticket;
    }

    public function assign(Ticket $ticket, User $assignee, User $actor, ?string $note = null): void
    {
        abort_unless(Gate::forUser($assignee)->allows('tickets.work'), 422, 'Petugas tidak dapat ditugaskan.');

        $ticket->update(['assignee_id' => $assignee->id, 'status' => 'ditugaskan', 'assigned_at' => now()]);
        $this->log($ticket, $actor, 'ditugaskan', trim('Kepada '.$assignee->name.'. '.$note));

        $this->notify([$assignee], 'Tugas baru '.$ticket->number, $ticket->title, route('admin.tickets.show', $ticket));
        $this->notify([$ticket->reporter], 'Laporan Anda ditindaklanjuti', $ticket->number.' ditugaskan kepada petugas.', route('resident.tickets.show', $ticket));
    }

    public function start(Ticket $ticket, User $actor): void
    {
        $ticket->update(['status' => 'dikerjakan']);
        $this->log($ticket, $actor, 'dikerjakan');
    }

    public function resolve(Ticket $ticket, User $actor, ?string $note = null, ?UploadedFile $photo = null): void
    {
        $ticket->update(['status' => 'menunggu_konfirmasi', 'resolved_at' => now()]);
        $this->log($ticket, $actor, 'selesai_dikerjakan', $note, $photo);

        $this->notify([$ticket->reporter], 'Mohon konfirmasi '.$ticket->number, 'Petugas menandai laporan selesai. Mohon cek dan konfirmasi.', route('resident.tickets.show', $ticket), true);
    }

    public function confirm(Ticket $ticket, User $reporter): void
    {
        $ticket->update(['status' => 'ditutup', 'closed_at' => now()]);
        $this->log($ticket, $reporter, 'dikonfirmasi');
    }

    public function reopen(Ticket $ticket, User $reporter, string $note, ?UploadedFile $photo = null): void
    {
        $ticket->update([
            'status' => $ticket->assignee_id ? 'dikerjakan' : 'baru',
            'resolved_at' => null,
            'reopen_count' => $ticket->reopen_count + 1,
        ]);
        $this->log($ticket, $reporter, 'dibuka_ulang', $note, $photo);

        if ($ticket->assignee) {
            $this->notify([$ticket->assignee], $ticket->number.' perlu dikerjakan ulang', $note, route('admin.tickets.show', $ticket));
        }
    }

    public function close(Ticket $ticket, User $actor, ?string $note = null): void
    {
        $ticket->update(['status' => 'ditutup', 'closed_at' => now(), 'resolved_at' => $ticket->resolved_at ?? now()]);
        $this->log($ticket, $actor, 'ditutup', $note);
    }

    public function comment(Ticket $ticket, User $actor, string $note): void
    {
        $this->log($ticket, $actor, 'komentar', $note);
    }

    private function log(Ticket $ticket, User $actor, string $action, ?string $note = null, ?UploadedFile $photo = null): void
    {
        TicketActivity::create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor->id,
            'action' => $action,
            'note' => $note,
            'photo_path' => $photo?->store('tickets', 'local'),
        ]);
    }

    private function notify(iterable $users, string $title, string $body, string $url, bool $whatsapp = false): void
    {
        foreach ($users as $user) {
            $user?->notify(new GeneralNotification($title, $body, $url, $whatsapp));
        }
    }
}
