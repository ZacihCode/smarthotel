<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ApiLog extends Model
{
    protected $fillable = [
        'method', 'endpoint', 'status_code', 'sumber', 'durasi_ms', 'keterangan',
    ];

    /**
     * Catat satu pertukaran data. Dipanggil oleh middleware pada setiap
     * request API sehingga tabel ini menjadi bukti integrasi untuk laporan.
     */
    public static function catat(Request $request, int $statusCode, int $durasiMs, ?string $keterangan = null): void
    {
        try {
            static::create([
                'method'      => $request->method(),
                'endpoint'    => '/' . ltrim($request->path(), '/'),
                'status_code' => $statusCode,
                'sumber'      => $request->header('X-SUMBER-APP', 'KDS'),
                'durasi_ms'   => $durasiMs,
                'keterangan'  => $keterangan,
            ]);
        } catch (\Throwable $e) {
            // Logging tidak boleh menggagalkan request
            Log::warning('Gagal mencatat api_logs: ' . $e->getMessage());
        }
    }

    public function labelSumber(): string
    {
        return $this->sumber ?: '-';
    }
}
