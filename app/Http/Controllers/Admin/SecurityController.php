<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\Vehicle;
use Illuminate\Http\Request;

/**
 * Petugas keamanan: hanya kendaraan, nama, dan nomor unit (tanpa NIK, tagihan, dsb.).
 */
class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $vehicles = collect();
        $units = collect();

        if (mb_strlen($q) >= 2) {
            $plate = preg_replace('/[^A-Z0-9]/', '', strtoupper($q));
            $vehicles = Vehicle::with('unit:id,code')
                ->whereRaw("REPLACE(plate_number, ' ', '') LIKE ?", ['%'.$plate.'%'])
                ->limit(20)->get();

            $units = Unit::with(['residents' => fn ($r) => $r->select('id', 'unit_id', 'name', 'relation'), 'vehicles'])
                ->where(fn ($w) => $w->where('code', 'like', "%{$q}%")
                    ->orWhereHas('residents', fn ($r) => $r->where('name', 'like', "%{$q}%")))
                ->limit(20)->get(['id', 'code', 'block', 'number', 'occupancy_status']);
        }

        return view('admin.security', compact('q', 'vehicles', 'units'));
    }
}
