<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Berkas pribadi (foto pengaduan dari rumah warga, bukti kas) disimpan di disk privat
 * dan hanya dibuka lewat sini setelah hak akses diperiksa — bukan lewat /storage publik.
 */
class FileController extends Controller
{
    public function ticket(Request $request, Ticket $ticket): StreamedResponse
    {
        abort_unless($this->canSeeTicket($request->user(), $ticket), 404);

        return $this->serve($ticket->photo_path);
    }

    public function ticketActivity(Request $request, Ticket $ticket, TicketActivity $activity): StreamedResponse
    {
        abort_unless($this->canSeeTicket($request->user(), $ticket), 404);

        return $this->serve($activity->photo_path);
    }

    public function cashProof(CashTransaction $transaction): StreamedResponse
    {
        return $this->serve($transaction->proof_path);
    }

    private function canSeeTicket(User $user, Ticket $ticket): bool
    {
        return $ticket->reporter_id === $user->id
            || $user->can('tickets.manage')
            || ($user->can('tickets.work') && $ticket->assignee_id === $user->id);
    }

    private function serve(?string $path): StreamedResponse
    {
        // berkas lama mungkin masih di disk publik (sebelum dipindah ke disk privat)
        foreach (['local', 'public'] as $disk) {
            if ($path && Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, null, ['Cache-Control' => 'private, max-age=3600']);
            }
        }

        abort(404);
    }
}
