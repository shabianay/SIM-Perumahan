<?php

namespace App\Http\Controllers\Resident;

use App\Models\Facility;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** F-11: reservasi balai warga / lapangan — jadwal bentrok ditolak. */
class FacilityController extends ResidentController
{
    public function index(Request $request)
    {
        $facilities = Facility::where('is_active', true)->get();
        $upcoming = Reservation::with(['facility', 'unit'])->where('status', 'disetujui')
            ->where('end_at', '>=', now())->orderBy('start_at')->limit(30)->get();

        return view('resident.facilities', [
            'facilities' => $facilities,
            'upcoming' => $upcoming,
            'mine' => Reservation::with('facility')->where('user_id', $request->user()->id)->latest('start_at')->limit(10)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'facility_id' => ['required', Rule::exists('facilities', 'id')->where('is_active', true)],
            'date' => 'required|date|after_or_equal:today',
            'start' => 'required|date_format:H:i',
            'end' => 'required|date_format:H:i|after:start',
            'purpose' => 'required|string|max:150',
        ], [], ['facility_id' => 'fasilitas', 'date' => 'tanggal', 'start' => 'jam mulai', 'end' => 'jam selesai', 'purpose' => 'keperluan']);

        $start = Carbon::parse($data['date'].' '.$data['start']);
        $end = Carbon::parse($data['date'].' '.$data['end']);
        if ($start->isPast()) {
            return back()->withInput()->withErrors(['start' => 'Jam mulai sudah lewat.']);
        }

        $created = DB::transaction(function () use ($data, $start, $end, $request) {
            // kunci baris fasilitas agar dua permintaan bersamaan tidak lolos bersamaan
            Facility::whereKey($data['facility_id'])->lockForUpdate()->first();
            if (Reservation::overlapping($data['facility_id'], $start, $end)->exists()) {
                return false;
            }
            Reservation::create([
                'facility_id' => $data['facility_id'],
                'user_id' => $request->user()->id,
                'unit_id' => $this->currentUnit($request)->id,
                'start_at' => $start,
                'end_at' => $end,
                'purpose' => $data['purpose'],
            ]);

            return true;
        });

        if (! $created) {
            return back()->withInput()->withErrors(['start' => 'Jadwal bentrok dengan reservasi lain. Pilih waktu lain.']);
        }

        return back()->with('status', 'Reservasi berhasil dibuat.');
    }

    public function cancel(Request $request, Reservation $reservation)
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        if ($reservation->status !== 'disetujui' || $reservation->start_at->isPast()) {
            return back()->withErrors(['reservation' => 'Reservasi yang sudah lewat atau sudah dibatalkan tidak bisa dibatalkan lagi.']);
        }
        $reservation->update(['status' => 'dibatalkan']);

        return back()->with('status', 'Reservasi dibatalkan.');
    }
}
