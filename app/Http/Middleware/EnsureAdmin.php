<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
/** Hanya Admin (petugas RO) yang boleh lewat; Kasir (magang) ditolak 403. */
class EnsureAdmin {
    public function handle(Request $request, Closure $next): Response {
        abort_unless($request->user()?->isAdmin(), 403, 'Halaman ini khusus Admin (petugas RO). Akun Kasir tidak punya akses.');
        return $next($request);
    }
}
