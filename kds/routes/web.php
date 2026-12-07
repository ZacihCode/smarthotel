<?php

use App\Http\Controllers\KdsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Kitchen Display System (KDS)
|--------------------------------------------------------------------------
| Aplikasi dapur. Semua data pesanan berasal dari REST API Hotel Management
| System melalui App\Services\HmsApiClient — tidak ada akses database langsung.
*/

Route::get('/', [KdsController::class, 'papan'])->name('kds.papan');
Route::get('/papan-json', [KdsController::class, 'papanJson'])->name('kds.papan.json');
Route::get('/pesanan/{id}', [KdsController::class, 'detail'])->name('kds.detail');
Route::patch('/pesanan/{id}/status', [KdsController::class, 'ubahStatus'])->name('kds.status');
Route::get('/riwayat', [KdsController::class, 'riwayat'])->name('kds.riwayat');
