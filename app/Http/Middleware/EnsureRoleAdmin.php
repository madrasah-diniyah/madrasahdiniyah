<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleAdmin
{
    /**
     * Khusus untuk route yang hanya boleh diakses role Admin, misalnya
     * Cetak Report dan Manajemen Akun. Middleware ini dipasang SETELAH
     * middleware 'admin' (yang memastikan user sudah login & aktif), jadi
     * di sini auth()->user() pasti sudah ada.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}
