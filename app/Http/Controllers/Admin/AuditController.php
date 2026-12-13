<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->input('aksi'), fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->latest('created_at')->latest('id')
            ->paginate(40)->withQueryString();

        return view('admin.audit', compact('logs'));
    }
}
