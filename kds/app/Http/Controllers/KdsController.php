<?php

namespace App\Http\Controllers;

use App\Services\HmsApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kitchen Display System (KDS).
 *
 * Controller ini hanya berbicara dengan HMS lewat REST API. Tidak ada model
 * atau koneksi database di sisi KDS, sesuai batasan pada Project Charter:
 * "Kitchen Display System tidak mengakses database secara langsung."
 */
class KdsController extends Controller
{
    public function __construct(
        private HmsApiClient $hms
    ) {}

    /** Papan dapur: pesanan baru + yang sedang diproses */
    public function papan()
    {
        return view('kds.papan', $this->dataPapan());
    }

    /**
     * Data papan sebagai JSON, dipakai halaman untuk memperbarui isi kolom
     * tanpa memuat ulang seluruh halaman.
     */
    public function papanJson(): JsonResponse
    {
        $data = $this->dataPapan();
        $data['waktu_server'] = now()->format('H:i:s');

        return response()->json($data);
    }

    /** Kumpulkan seluruh data papan dari HMS */
    private function dataPapan(): array
    {
        $baru = $this->hms->daftarPesanan('pending');
        $diproses = $this->hms->daftarPesanan('preparing');
        $siap = $this->hms->daftarPesanan('ready');
        $statistik = $this->hms->statistik();

        return [
            'baru' => $baru,
            'diproses' => $diproses,
            'siap' => $siap,
            'statistik' => $statistik,
            'terhubung' => $this->hms->terhubung(),
        ];
    }

    /** Detail satu pesanan */
    public function detail(int $id)
    {
        $pesanan = $this->hms->detailPesanan($id);

        if (! $pesanan) {
            return redirect()->route('kds.papan')
                ->with('error', 'Pesanan tidak ditemukan atau sistem hotel tidak terjangkau.');
        }

        return view('kds.detail', compact('pesanan'));
    }

    /** Dapur mengubah status pesanan, dikirim balik ke HMS lewat REST API */
    public function ubahStatus(Request $request, int $id)
    {
        $request->validate([
            'status' => 'required|in:pending,preparing,ready,delivered',
        ]);

        $hasil = $this->hms->ubahStatus($id, $request->status);

        if (! ($hasil['success'] ?? false)) {
            return back()->with('error', $hasil['message'] ?? 'Gagal memperbarui status.');
        }

        $label = [
            'preparing' => 'Pesanan mulai diproses dapur.',
            'ready' => 'Pesanan siap diantar ke kamar.',
            'delivered' => 'Pesanan sudah diantar ke kamar.',
        ][$request->status] ?? 'Status pesanan diperbarui.';

        return back()->with('success', $label);
    }

    /** Riwayat pesanan yang sudah selesai */
    public function riwayat()
    {
        $pesanans = $this->hms->riwayat();

        return view('kds.riwayat', compact('pesanans'));
    }
}
