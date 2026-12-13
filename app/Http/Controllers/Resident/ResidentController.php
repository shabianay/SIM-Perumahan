<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;

abstract class ResidentController extends Controller
{
    protected function currentUnit(Request $request): Unit
    {
        $unit = $request->user()->unit();
        abort_unless($unit, 403, 'Akun Anda belum terhubung ke unit. Hubungi pengelola.');

        return $unit;
    }
}
