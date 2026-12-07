<?php

use App\Http\Controllers\Api\PesananApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Hotel Management System (API Provider)
|--------------------------------------------------------------------------
| Seluruh endpoint di bawah ini dipanggil oleh Kitchen Display System dan
| halaman pemesanan QR di kamar. Semua dilindungi header X-API-KEY.
*/

Route::middleware(['apikey', 'logapi'])->group(function () {
    // Data pendukung
    Route::get('/menu', [PesananApiController::class, 'menu']);
    Route::get('/kamar/{qr_token}', [PesananApiController::class, 'kamarDariQr']);
    Route::get('/statistik', [PesananApiController::class, 'statistik']);

    // Pesanan (dipakai KDS)
    Route::get('/pesanan', [PesananApiController::class, 'index']);
    Route::get('/pesanan-riwayat', [PesananApiController::class, 'riwayat']);
    Route::get('/pesanan/{id}', [PesananApiController::class, 'show'])->whereNumber('id');
    Route::patch('/pesanan/{id}/status', [PesananApiController::class, 'ubahStatus'])->whereNumber('id');

    // Pemesanan oleh tamu lewat QR Code
    Route::post('/pesanan', [PesananApiController::class, 'store']);
});
