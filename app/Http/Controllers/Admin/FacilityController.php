<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Reservation;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    private function rules(): array
    {
        return ['name' => 'required|string|max:100', 'description' => 'nullable|string|max:500', 'capacity' => 'nullable|integer|min:1'];
    }

    public function index()
    {
        return view('admin.facilities', [
            'facilities' => Facility::withCount(['reservations' => fn ($q) => $q->where('status', 'disetujui')->where('end_at', '>=', now())])->get(),
            'reservations' => Reservation::with(['facility', 'unit', 'user'])->where('end_at', '>=', now()->subDays(7))->orderBy('start_at')->paginate(30),
        ]);
    }

    public function store(Request $request)
    {
        Facility::create($request->validate($this->rules()));

        return back()->with('status', 'Fasilitas ditambahkan.');
    }

    public function update(Request $request, Facility $facility)
    {
        $facility->update($request->validate($this->rules()) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Fasilitas diperbarui.');
    }

    public function cancel(Reservation $reservation)
    {
        $reservation->update(['status' => 'dibatalkan']);

        return back()->with('status', 'Reservasi dibatalkan.');
    }
}
