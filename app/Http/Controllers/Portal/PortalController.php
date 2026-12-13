<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\HouseType;
use App\Models\Setting;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Portal pencari rumah: hanya informasi (tanpa booking/transaksi), tanpa data penghuni.
 */
class PortalController extends Controller
{
    public function home()
    {
        $counts = Unit::published()->selectRaw('sales_status, count(*) as total')->groupBy('sales_status')->pluck('total', 'sales_status');
        $types = HouseType::withCount(['units as available_count' => fn ($q) => $q->published()->where('sales_status', 'tersedia')])
            ->withMin(['units as min_price' => fn ($q) => $q->published()], 'price')
            ->get();
        $featured = Unit::published()->with('houseType')->where('sales_status', 'tersedia')
            ->orderByDesc('construction_progress')->limit(6)->get();

        $siteUnits = Unit::published()->get(['id', 'code', 'block', 'sales_status', 'plan_x', 'plan_y', 'plan_w', 'plan_h']);

        return view('portal.home', compact('counts', 'types', 'featured', 'siteUnits'));
    }

    public function catalog(Request $request)
    {
        $filters = $request->validate([
            'block' => 'nullable|string|max:10',
            'type' => 'nullable|integer',
            'stock' => 'nullable|in:ready,indent',
            'status' => 'nullable|in:tersedia,dipesan,terjual',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'sort' => 'nullable|in:harga_naik,harga_turun,progres,kode',
        ]);

        $units = Unit::published()->with('houseType')
            ->catalogFilter($filters)
            ->when(($filters['sort'] ?? 'kode') === 'harga_naik', fn ($q) => $q->orderBy('price'))
            ->when(($filters['sort'] ?? null) === 'harga_turun', fn ($q) => $q->orderByDesc('price'))
            ->when(($filters['sort'] ?? null) === 'progres', fn ($q) => $q->orderByDesc('construction_progress'))
            ->orderBy('block')->orderByRaw('CAST(number AS UNSIGNED)')
            ->paginate(18)->withQueryString();

        return view('portal.catalog', [
            'units' => $units,
            'filters' => $filters,
            'blocks' => Unit::published()->distinct()->orderBy('block')->pluck('block'),
            'types' => HouseType::orderBy('building_area')->get(),
        ]);
    }

    public function unit(string $code)
    {
        $unit = Unit::published()->with(['houseType', 'constructionUpdates'])->where('code', $code)->firstOrFail();

        return view('portal.unit', [
            'unit' => $unit,
            'siteUnits' => Unit::published()->get(['code', 'block', 'sales_status', 'plan_x', 'plan_y', 'plan_w', 'plan_h']),
        ]);
    }

    public function siteplan()
    {
        $units = Unit::published()->with('houseType')->orderBy('code')->get();

        return view('portal.siteplan', [
            'units' => $units,
            'payload' => $units->map->publicPayload()->keyBy('code'),
        ]);
    }

    public function location()
    {
        $units = Unit::published()->whereNotNull('latitude')->get(['code', 'latitude', 'longitude', 'sales_status', 'construction_progress', 'stock_status']);

        return view('portal.location', [
            'markers' => $units->map(fn ($u) => [
                'code' => $u->code,
                'latitude' => $u->latitude,
                'longitude' => $u->longitude,
                'sales_status' => $u->sales_status,
                'label' => config('sim.unit.sales_status.'.$u->sales_status).' · progres '.$u->construction_progress.'%',
                'url' => route('portal.unit', $u->code),
            ])->values(),
            'center' => [(float) Setting::get('estate_lat'), (float) Setting::get('estate_lng')],
        ]);
    }

    public function privacy()
    {
        return view('portal.privacy');
    }

    /** Fallback polling site plan bila koneksi realtime (Reverb) tidak tersedia. ETag mencegah unduhan ulang. */
    public function status(Request $request): JsonResponse
    {
        $version = Cache::rememberForever('units.version', fn () => now()->format('Uu'));
        $etag = '"units-'.$version.'"';

        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->setEtag($version);
        }

        $units = Unit::published()->with('houseType')->get()->map->publicPayload()->values();

        return response()->json(['version' => $version, 'units' => $units])
            ->header('ETag', $etag)
            ->header('Cache-Control', 'no-cache');
    }
}
