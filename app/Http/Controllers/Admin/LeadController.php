<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-16: tim pemasaran menindaklanjuti peminat. */
class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = Lead::with(['unit.houseType', 'assignee'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->orderByRaw("CASE WHEN status = 'baru' THEN 0 ELSE 1 END")->latest()
            ->paginate(20)->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'counts' => Lead::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('sim.lead_status')))],
            'notes' => 'nullable|string|max:2000',
        ]);
        if ($data['status'] !== 'baru' && ! $lead->contacted_at) {
            $data['contacted_at'] = now();
        }
        $lead->update($data + ['assigned_to' => $lead->assigned_to ?? $request->user()->id]);

        return back()->with('status', 'Peminat '.$lead->name.' diperbarui.');
    }
}
