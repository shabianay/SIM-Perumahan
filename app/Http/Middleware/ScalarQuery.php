<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Semua filter di aplikasi ini berupa satu nilai. Query string berbentuk array (mis. ?q[]=a)
 * dibuang agar tidak memicu galat 500 saat nilainya dipakai sebagai teks.
 */
class ScalarQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query->all();
        $scalar = array_filter($query, fn ($v) => ! is_array($v));

        if (count($scalar) !== count($query)) {
            $request->query->replace($scalar);
        }

        return $next($request);
    }
}
