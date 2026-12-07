<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat setiap panggilan API ke tabel api_logs beserta durasi dan
 * status code. Pasang setelah ApiKeyMiddleware agar request yang ditolak
 * pun tercatat.
 */
class LogApiMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $mulai = microtime(true);

        $response = $next($request);

        $durasi = (int) round((microtime(true) - $mulai) * 1000);

        ApiLog::catat(
            $request,
            $response->getStatusCode(),
            $durasi,
            $request->method() . ' ' . $request->path()
        );

        return $response;
    }
}
