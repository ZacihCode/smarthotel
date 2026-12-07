<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien REST API ke Hotel Management System (HMS).
 *
 * KDS TIDAK mengakses database HMS secara langsung. Seluruh data diperoleh
 * melalui endpoint API di bawah ini, sesuai pola integrasi pada Project Charter.
 */
class HmsApiClient
{
    protected string $baseUrl;
    protected string $apiKey;

    /** Status koneksi terakhir ke HMS, dipakai untuk indikator di layar dapur */
    protected bool $terhubung = true;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.hms.url', 'http://127.0.0.1:8003'), '/');
        $this->apiKey = config('services.hms.key', '');
    }

    /** Apakah panggilan terakhir ke HMS berhasil */
    public function terhubung(): bool
    {
        return $this->terhubung;
    }

    protected function client()
    {
        return Http::withHeaders([
                'X-API-KEY'    => $this->apiKey,
                'X-SUMBER-APP' => 'KDS',
            ])
            ->timeout(10)
            ->acceptJson();
    }

    /**
     * Menyamakan bentuk data dari HMS ke format yang dipakai view KDS.
     *
     * HMS mengirim: kode_pesanan, kamar{nama_kamar, nomor_kamar},
     *               total_harga, waktu_pesanan, detail[]{nama_menu, harga}
     * KDS membaca:  kode, nomor_kamar, nama_tamu, total, waktu_pesan,
     *               items[]{menu, harga_satuan}
     */
    protected function normalisasi(array $p): array
    {
        $detail = $p['detail'] ?? [];

        return [
            'id'          => $p['id'] ?? null,
            'kode'        => $p['kode_pesanan'] ?? ($p['kode'] ?? '-'),
            'status'      => $p['status'] ?? 'pending',
            'nama_tamu'   => $p['nama_tamu'] ?? '-',
            'nomor_kamar' => $p['kamar']['nomor_kamar']
                ?? ($p['kamar']['nama_kamar'] ?? ($p['nomor_kamar'] ?? null)),
            'nama_kamar'  => $p['kamar']['nama_kamar'] ?? null,
            'catatan'     => $p['catatan'] ?? null,
            'total'       => $p['total_harga'] ?? ($p['total'] ?? 0),
            'waktu_pesan' => $p['waktu_pesanan'] ?? ($p['waktu_pesan'] ?? null),
            'items'       => array_map(fn ($d) => [
                'menu'         => $d['nama_menu'] ?? ($d['menu'] ?? '-'),
                'jumlah'       => $d['jumlah'] ?? 1,
                'harga_satuan' => $d['harga'] ?? ($d['harga_satuan'] ?? 0),
                'subtotal'     => $d['subtotal'] ?? (($d['harga'] ?? 0) * ($d['jumlah'] ?? 1)),
            ], $detail),
        ];
    }

    /** GET /api/pesanan — daftar pesanan (dipakai papan dapur) */
    public function daftarPesanan(?string $status = null, ?string $tanggal = null): array
    {
        try {
            $r = $this->client()->get("{$this->baseUrl}/api/pesanan", array_filter([
                'status' => $status,
                'tanggal' => $tanggal,
            ]));

            return $r->successful() ? array_map(fn ($p) => $this->normalisasi($p), $r->json('data') ?? []) : $this->gagal($r, 'daftarPesanan');
        } catch (\Throwable $e) {
            return $this->errorKoneksi($e, 'daftarPesanan');
        }
    }

    /** GET /api/pesanan/{id} — detail pesanan */
    public function detailPesanan(int $id): ?array
    {
        try {
            $r = $this->client()->get("{$this->baseUrl}/api/pesanan/{$id}");

            $data = $r->successful() ? $r->json('data') : null;

            return $data ? $this->normalisasi($data) : $this->gagal($r, 'detailPesanan');
        } catch (\Throwable $e) {
            return $this->errorKoneksi($e, 'detailPesanan');
        }
    }

    /**
     * PATCH /api/pesanan/{id}/status — kirim perubahan status dari dapur
     * ke Hotel Management System.
     */
    public function ubahStatus(int $id, string $status): array
    {
        try {
            $r = $this->client()->patch("{$this->baseUrl}/api/pesanan/{$id}/status", [
                'status' => $status,
            ]);

            return $r->successful()
                ? ['success' => true, 'data' => $r->json('data')]
                : ['success' => false, 'message' => $r->json('message') ?? 'Gagal mengubah status.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Tidak dapat menghubungi sistem hotel.'];
        }
    }

    /** GET /api/pesanan-riwayat — riwayat pesanan selesai */
    public function riwayat(): array
    {
        try {
            $r = $this->client()->get("{$this->baseUrl}/api/pesanan-riwayat");

            return $r->successful() ? array_map(fn ($p) => $this->normalisasi($p), $r->json('data') ?? []) : $this->gagal($r, 'riwayat');
        } catch (\Throwable $e) {
            return $this->errorKoneksi($e, 'riwayat');
        }
    }

    /** GET /api/statistik — ringkasan status pesanan */
    public function statistik(): array
    {
        try {
            $r = $this->client()->get("{$this->baseUrl}/api/statistik");

            if (! $r->successful()) {
                return [];
            }

            // HMS mengirim pesanan_per_status{nama}, view membaca langsung per status
            return $r->json('data.pesanan_per_status') ?? ($r->json('data') ?? []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function gagal($r, string $fungsi): array
    {
        Log::warning("HMS API gagal di {$fungsi}", [
            'status' => $r->status(),
            'body' => $r->body(),
        ]);

        $this->terhubung = false;

        return [];
    }

    protected function errorKoneksi(\Throwable $e, string $fungsi): array
    {
        Log::error("HMS API tidak terjangkau di {$fungsi}", ['error' => $e->getMessage()]);

        $this->terhubung = false;

        return [];
    }
}
