<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HouseType;
use App\Models\Unit;
use App\Services\UnitService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function __construct(private UnitService $units) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));

        $units = Unit::with(['houseType', 'owner', 'tenant'])->withCount(['residents', 'vehicles'])
            ->when($request->input('blok'), fn ($query, $v) => $query->where('block', $v))
            ->when($request->input('status'), fn ($query, $v) => $query->where('sales_status', $v))
            ->when($request->input('huni'), fn ($query, $v) => $query->where('occupancy_status', $v))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('code', 'like', "%{$q}%")
                ->orWhereHas('residents', fn ($r) => $r->where('name', 'like', "%{$q}%"))))
            ->orderBy('block')->orderByRaw('CAST(number AS UNSIGNED)')
            ->paginate(25)->withQueryString();

        // kelengkapan data per blok (verifikasi sebelum go-live)
        $completeness = Unit::where('sales_status', 'terjual')
            ->selectRaw('block, count(*) as total')
            ->selectRaw('sum(case when exists (select 1 from residents r where r.unit_id = units.id and r.relation in (\'pemilik\', \'penyewa\')) then 1 else 0 end) as with_resident')
            ->selectRaw('sum(case when exists (select 1 from residents r where r.unit_id = units.id and r.user_id is not null) then 1 else 0 end) as with_account')
            ->groupBy('block')->orderBy('block')->get();

        return view('admin.units.index', [
            'units' => $units,
            'blocks' => Unit::distinct()->orderBy('block')->pluck('block'),
            'completeness' => $completeness,
        ]);
    }

    public function show(Unit $unit)
    {
        $unit->load(['houseType', 'residents.user', 'vehicles', 'histories.user', 'constructionUpdates.user', 'editor']);

        return view('admin.units.show', [
            'unit' => $unit,
            'types' => HouseType::orderBy('building_area')->get(),
            'bills' => $unit->bills()->latest('period')->limit(12)->get(),
        ]);
    }

    public function create()
    {
        return view('admin.units.create', ['types' => HouseType::orderBy('building_area')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'block' => 'required|string|max:10',
            'number' => 'required|string|max:10',
            'house_type_id' => 'required|exists:house_types,id',
            'price' => 'required|integer|min:0',
            'stock_status' => 'required|in:ready,indent',
            'plan_x' => 'nullable|integer|min:0|max:2000',
            'plan_y' => 'nullable|integer|min:0|max:2000',
        ]);
        $data['block'] = strtoupper($data['block']);
        $data['code'] = Unit::makeCode($data['block'], $data['number']);
        $request->merge(['code' => $data['code']]);
        $request->validate(['code' => 'unique:units,code'], ['code.unique' => 'Unit '.$data['code'].' sudah ada.']);

        $unit = Unit::create($data + ['sales_status' => 'tersedia', 'construction_progress' => $data['stock_status'] === 'ready' ? 100 : 0, 'updated_by' => $request->user()->id]);
        $this->units->publish($unit);

        return redirect()->route('admin.units.show', $unit)->with('status', 'Unit '.$unit->code.' ditambahkan.');
    }

    /** Super admin: status penjualan, harga, ketersediaan (tampil di portal ≤ 5 detik). */
    public function updateSales(Request $request, Unit $unit)
    {
        $data = $request->validate([
            'sales_status' => ['required', Rule::in(array_keys(config('sim.unit.sales_status')))],
            'stock_status' => ['required', Rule::in(array_keys(config('sim.unit.stock_status')))],
            'price' => 'required|integer|min:0|max:100000000000',
            'house_type_id' => 'required|exists:house_types,id',
            'is_published' => 'boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'plan_x' => 'required|integer|min:0|max:2000',
            'plan_y' => 'required|integer|min:0|max:2000',
            'plan_w' => 'required|integer|min:10|max:400',
            'plan_h' => 'required|integer|min:10|max:400',
            'notes' => 'nullable|string|max:1000',
        ]);
        $data['is_published'] = $request->boolean('is_published');

        $this->units->update($unit, $data, $request->user());

        return back()->with('status', 'Data penjualan unit '.$unit->code.' diperbarui dan langsung tampil di portal.');
    }

    public function updateOccupancy(Request $request, Unit $unit)
    {
        $data = $request->validate(['occupancy_status' => ['required', Rule::in(array_keys(config('sim.unit.occupancy_status')))]]);
        $this->units->update($unit, $data, $request->user());

        return back()->with('status', 'Status huni diperbarui.');
    }

    /** F-15: progres pembangunan (persentase, foto, tanggal). */
    public function storeProgress(Request $request, Unit $unit)
    {
        $data = $request->validate([
            'percent' => 'required|integer|min:0|max:100',
            'photo' => 'nullable|image|max:5120',
            'note' => 'nullable|string|max:255',
            'reported_at' => 'required|date|before_or_equal:today',
        ], [], ['percent' => 'persentase', 'photo' => 'foto', 'reported_at' => 'tanggal']);

        $this->units->addProgress($unit, (int) $data['percent'], $request->file('photo'), $data['note'] ?? null, $data['reported_at'], $request->user());

        return back()->with('status', 'Progres pembangunan dicatat.');
    }
}
