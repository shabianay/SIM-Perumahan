<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\HouseType;
use Illuminate\Http\Request;

/** Super admin: tipe rumah & tarif IPL per tipe (dasar tagihan F-03). */
class HouseTypeController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:60',
            'land_area' => 'required|numeric|min:1',
            'building_area' => 'required|numeric|min:1',
            'bedrooms' => 'required|integer|min:0|max:20',
            'bathrooms' => 'required|integer|min:0|max:20',
            'ipl_amount' => 'required|integer|min:0',
            'description' => 'nullable|string|max:2000',
        ];
    }

    public function index()
    {
        return view('admin.house-types', ['types' => HouseType::withCount('units')->orderBy('building_area')->get()]);
    }

    public function store(Request $request)
    {
        $type = HouseType::create($request->validate($this->rules()));
        AuditLog::record('tipe.dibuat', $type, ['ipl' => $type->ipl_amount]);

        return back()->with('status', 'Tipe rumah ditambahkan.');
    }

    public function update(Request $request, HouseType $houseType)
    {
        $before = $houseType->ipl_amount;
        $houseType->update($request->validate($this->rules()));
        AuditLog::record('tipe.diubah', $houseType, ['ipl_sebelum' => $before, 'ipl_sesudah' => $houseType->ipl_amount]);

        return back()->with('status', 'Tipe '.$houseType->name.' diperbarui. Tarif baru berlaku untuk tagihan berikutnya.');
    }
}
