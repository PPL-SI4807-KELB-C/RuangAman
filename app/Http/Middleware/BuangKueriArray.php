<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filter dan pencarian di aplikasi ini selalu bernilai tunggal. Parameter array
 * seperti ?search[]=x dibuang supaya halaman daftar tidak berujung HTTP 500.
 */
class BuangKueriArray
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            $request->query->replace(array_filter($request->query->all(), fn ($nilai) => ! is_array($nilai)));
        }

        return $next($request);
    }
}
