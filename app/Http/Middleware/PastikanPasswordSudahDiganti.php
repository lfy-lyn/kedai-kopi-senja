<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanPasswordSudahDiganti
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ubah_password) {
            return response()->json([
                'message' => 'Anda wajib mengganti password sementara sebelum melanjutkan.',
                'kode' => 'WAJIB_GANTI_PASSWORD',
            ], 403);
        }

        return $next($request);
    }
}