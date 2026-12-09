<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Middleware ini menjaga seluruh area /admin: siapa pun yang login dan
     * akunnya berstatus Aktif (Admin, Guru, maupun Wali Murid) boleh masuk.
     *
     * Pembatasan yang lebih spesifik per role (misalnya Cetak Report & Akun
     * yang khusus Admin) ditangani middleware 'role.admin' pada masing-masing
     * route, dan pembatasan per kelas untuk Wali Murid ditangani di
     * masing-masing controller lewat trait RestrictsByKelas.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! Auth::user()->isActive()) {
            Auth::logout();

            return redirect()->route('login')->with('error', 'Akun Anda tidak aktif. Hubungi admin madrasah.');
        }

        return $next($request);
    }
}
