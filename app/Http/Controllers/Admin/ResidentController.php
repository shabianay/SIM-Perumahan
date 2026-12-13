<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Resident;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ResidentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** F-02: anggota keluarga, pemilik, penyewa, dan kendaraan per unit. */
class ResidentController extends Controller
{
    public function __construct(private ResidentService $residents) {}

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|min:9|max:20',
            'relation' => ['required', Rule::in(array_keys(config('sim.resident_relations')))],
            'nik' => 'nullable|digits:16',
            'is_primary' => 'boolean',
            'moved_in_at' => 'nullable|date',
        ];
    }

    public function store(Request $request, Unit $unit)
    {
        $data = $request->validate($this->rules() + ['grant_access' => 'boolean'], [], ['name' => 'nama', 'phone' => 'nomor HP', 'relation' => 'hubungan']);
        $data['phone'] = User::normalizePhone($data['phone'] ?? null);

        if (in_array($data['relation'], ['pemilik', 'penyewa'], true) && $unit->residents()->where('relation', $data['relation'])->exists()) {
            return back()->withErrors(['relation' => 'Unit ini sudah punya '.$data['relation'].'. Ubah data yang ada.'])->withInput();
        }

        $resident = $unit->residents()->create(collect($data)->except('grant_access')->all());
        if ($resident->is_primary) {
            $unit->residents()->whereKeyNot($resident->id)->update(['is_primary' => false]);
        }
        if ($request->boolean('grant_access')) {
            $this->residents->grantAccess($resident);
        }
        AuditLog::record('penghuni.ditambah', $resident, ['unit' => $unit->code]);

        return back()->with('status', $resident->name.' ditambahkan.');
    }

    public function update(Request $request, Resident $resident)
    {
        $data = $request->validate($this->rules());
        $data['phone'] = User::normalizePhone($data['phone'] ?? null);
        $data['is_primary'] = $request->boolean('is_primary');
        if (($data['nik'] ?? null) === null) {
            unset($data['nik']); // kosong = tidak mengubah NIK tersimpan
        }

        // satu unit hanya punya satu pemilik dan satu penyewa (sama seperti saat menambah)
        if (in_array($data['relation'], ['pemilik', 'penyewa'], true)
            && $resident->unit->residents()->whereKeyNot($resident->id)->where('relation', $data['relation'])->exists()) {
            return back()->withErrors(['relation' => 'Unit ini sudah punya '.$data['relation'].'.'])->withInput();
        }

        // nomor HP penghuni = nomor login akunnya; keduanya harus berubah bersama
        $user = $resident->user;
        $phoneChanged = $user && $data['phone'] !== $user->phone;
        if ($phoneChanged && ! $data['phone']) {
            return back()->withErrors(['phone' => 'Penghuni ini punya akun aplikasi. Cabut aksesnya dulu sebelum mengosongkan nomor HP.'])->withInput();
        }
        if ($phoneChanged && User::where('phone', $data['phone'])->whereKeyNot($user->id)->exists()) {
            return back()->withErrors(['phone' => 'Nomor HP sudah dipakai akun lain.'])->withInput();
        }

        DB::transaction(function () use ($resident, $data, $user, $phoneChanged) {
            $resident->update($data);
            if ($resident->is_primary) {
                $resident->unit->residents()->whereKeyNot($resident->id)->update(['is_primary' => false]);
            }
            $user?->update(['name' => $resident->name] + ($phoneChanged ? ['phone' => $data['phone']] : []));
        });
        if ($phoneChanged) {
            $user->endAllSessions(); // pemegang nomor lama tidak boleh tetap masuk
        }
        AuditLog::record('penghuni.diubah', $resident, ['unit' => $resident->unit->code] + ($phoneChanged ? ['nomor_login_diganti' => true] : []));

        return back()->with('status', 'Data '.$resident->name.' diperbarui.');
    }

    public function destroy(Resident $resident)
    {
        $this->residents->revokeAccess($resident);
        AuditLog::record('penghuni.dihapus', $resident, ['unit' => $resident->unit->code, 'nama' => $resident->name]);
        $resident->delete();

        return back()->with('status', 'Penghuni dihapus.');
    }

    public function grant(Resident $resident)
    {
        $this->residents->grantAccess($resident);

        return back()->with('status', $resident->name.' kini bisa masuk dengan nomor HP '.$resident->phone.'.');
    }

    public function revoke(Resident $resident)
    {
        $this->residents->revokeAccess($resident);

        return back()->with('status', 'Akses aplikasi '.$resident->name.' dicabut.');
    }

    public function storeVehicle(Request $request, Unit $unit)
    {
        $data = $request->validate([
            'plate_number' => 'required|string|max:15',
            'type' => ['required', Rule::in(array_keys(config('sim.vehicle_types')))],
            'brand' => 'nullable|string|max:60',
            'color' => 'nullable|string|max:30',
        ], [], ['plate_number' => 'nomor polisi', 'type' => 'jenis']);
        $data['plate_number'] = Vehicle::normalizePlate($data['plate_number']);

        $unit->vehicles()->updateOrCreate(['plate_number' => $data['plate_number']], $data);

        return back()->with('status', 'Kendaraan '.$data['plate_number'].' disimpan.');
    }

    public function destroyVehicle(Vehicle $vehicle)
    {
        $vehicle->delete();

        return back()->with('status', 'Kendaraan dihapus.');
    }
}
