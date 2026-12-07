<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi REST API: header X-API-KEY harus sama dengan SMART_HOTEL_API_KEY.
 * Dipakai KDS dan halaman pemesanan QR saat memanggil API HMS.
 */
class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $kunciValid = config('app.api_key');

        if (empty($kunciValid)) {
            return response()->json([
                'success' => false,
                'message' => 'API key belum dikonfigurasi pada server.',
            ], 503);
        }

        if ($request->header('X-API-KEY') !== $kunciValid) {
            return response()->json([
                'success' => false,
                'message' => 'API key tidak valid.',
            ], 401);
        }

        return $next($request);
    }
}
