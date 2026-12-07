<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Halaman pemesanan makanan untuk tamu, diakses dengan memindai
 * QR Code yang tertempel di kamar (/pesan/{qr_token}).
 */
class PesanMakananController extends Controller
{
    public function tampilkan(string $qrToken)
    {
        $kamar = Kamar::where('qr_token', $qrToken)->firstOrFail();
        $reservasi = $kamar->reservasiAktif;

        $menus = Menu::where('tersedia', true)
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get()
            ->groupBy('kategori');

        $pesananSaya = Pesanan::with('details')
            ->where('kamar_id', $kamar->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('tamu.pesan', [
            'kamar'       => $kamar,
            'reservasi'   => $reservasi,
            'namaTamu'    => $reservasi?->namaTamu() ?? 'Tamu',
            'menus'       => $menus,
            'pesananSaya' => $pesananSaya,
        ]);
    }

    public function simpan(Request $request, string $qrToken)
    {
        $kamar = Kamar::where('qr_token', $qrToken)->firstOrFail();

        $data = $request->validate([
            'catatan'         => 'nullable|string|max:255',
            'items'           => 'required|array|min:1',
            'items.*'         => 'integer|min:0|max:20',
        ]);

        // Ambil item dengan jumlah > 0
        $dipilih = collect($data['items'])->filter(fn ($q) => (int) $q > 0);

        if ($dipilih->isEmpty()) {
            return back()->with('error', 'Pilih minimal satu menu sebelum memesan.');
        }

        $menus = Menu::whereIn('id', $dipilih->keys())->where('tersedia', true)->get()->keyBy('id');

        if ($menus->count() !== $dipilih->count()) {
            return back()->with('error', 'Ada menu yang sudah tidak tersedia. Silakan pilih ulang.');
        }

        $reservasi = $kamar->reservasiAktif;
        $total = $dipilih->sum(fn ($q, $id) => $menus[$id]->harga * (int) $q);

        $pesanan = DB::transaction(function () use ($dipilih, $menus, $kamar, $reservasi, $total, $data) {
            $pesanan = Pesanan::create([
                'kode_pesanan' => Pesanan::buatKode(),
                'kamar_id'     => $kamar->id,
                'reservasi_id' => $reservasi?->id,
                'nama_tamu'    => $reservasi?->namaTamu() ?? 'Tamu ' . $kamar->nama_kamar,
                'total_harga'  => $total,
                'status'       => 'pending',
                'catatan'      => $data['catatan'] ?? null,
            ]);

            foreach ($dipilih as $menuId => $jumlah) {
                $menu = $menus[$menuId];
                PesananDetail::create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id'    => $menu->id,
                    'nama_menu'  => $menu->nama_menu,
                    'harga'      => $menu->harga,
                    'jumlah'     => (int) $jumlah,
                    'subtotal'   => $menu->harga * (int) $jumlah,
                ]);
            }

            $reservasi?->hitungTagihan();

            return $pesanan;
        });

        return redirect()
            ->route('tamu.pesan', $qrToken)
            ->with('success', "Pesanan {$pesanan->kode_pesanan} berhasil dikirim ke dapur.");
    }
}
