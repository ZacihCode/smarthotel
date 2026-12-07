<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PesananApiController extends Controller
{
    /** GET /api/menu — daftar menu yang tersedia */
    public function menu()
    {
        $menus = Menu::where('tersedia', true)
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->get()
            ->map(fn ($m) => [
                'id'        => $m->id,
                'nama_menu' => $m->nama_menu,
                'kategori'  => $m->kategori,
                'deskripsi' => $m->deskripsi,
                'harga'     => $m->harga,
                'foto'      => $m->foto ? asset('storage/' . $m->foto) : null,
            ]);

        return response()->json([
            'success' => true,
            'jumlah'  => $menus->count(),
            'data'    => $menus,
        ]);
    }

    /** GET /api/kamar/{qr_token} — identifikasi kamar dari QR Code */
    public function kamarDariQr(string $qrToken)
    {
        $kamar = Kamar::with(['reservasiAktif.user'])->where('qr_token', $qrToken)->first();

        if (! $kamar) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak dikenali.',
            ], 404);
        }

        $reservasi = $kamar->reservasiAktif;

        return response()->json([
            'success' => true,
            'data'    => [
                'kamar_id'     => $kamar->id,
                'nama_kamar'   => $kamar->nama_kamar,
                'nomor_kamar'  => $kamar->nomor_kamar,
                'tipe'         => $kamar->tipe,
                'status_kamar' => $kamar->status,
                'ada_tamu'     => (bool) $reservasi,
                'nama_tamu'    => $reservasi?->namaTamu(),
                'reservasi_id' => $reservasi?->id,
            ],
        ]);
    }

    /** GET /api/pesanan — daftar pesanan untuk papan KDS */
    public function index(Request $request)
    {
        $valid = ['pending', 'preparing', 'ready', 'delivered'];

        $query = Pesanan::with(['kamar', 'details'])->latest();

        if ($request->filled('status')) {
            $status = explode(',', $request->status);
            $status = array_values(array_intersect($status, $valid));

            if (empty($status)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status tidak valid. Pilihan: ' . implode(', ', $valid),
                ], 422);
            }
            $query->whereIn('status', $status);
        }

        $pesanans = $query->get()->map(fn ($p) => $this->bentukData($p));

        return response()->json([
            'success' => true,
            'jumlah'  => $pesanans->count(),
            'data'    => $pesanans,
        ]);
    }

    /** GET /api/pesanan/{id} — detail satu pesanan */
    public function show(int $id)
    {
        $pesanan = Pesanan::with(['kamar', 'details'])->find($id);

        if (! $pesanan) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $this->bentukData($pesanan)]);
    }

    /** GET /api/pesanan-riwayat — pesanan yang sudah selesai */
    public function riwayat()
    {
        $pesanans = Pesanan::with(['kamar', 'details'])
            ->whereIn('status', ['ready', 'delivered'])
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn ($p) => $this->bentukData($p));

        return response()->json([
            'success' => true,
            'jumlah'  => $pesanans->count(),
            'data'    => $pesanans,
        ]);
    }

    /** POST /api/pesanan — tamu/admin membuat pesanan */
    public function store(Request $request)
    {
        // Paksa JSON agar kegagalan validasi tetap dijawab 422, bukan redirect
        $request->headers->set('Accept', 'application/json');

        $data = $request->validate([
            'qr_token'          => 'nullable|string|exists:kamars,qr_token',
            'kamar_id'          => 'nullable|integer|exists:kamars,id',
            'catatan'           => 'nullable|string|max:255',
            'items'             => 'required|array|min:1',
            'items.*.menu_id'   => 'required|integer|exists:menus,id',
            'items.*.jumlah'    => 'required|integer|min:1|max:50',
        ]);

        $kamar = null;
        if (! empty($data['qr_token'])) {
            $kamar = Kamar::where('qr_token', $data['qr_token'])->first();
        } elseif (! empty($data['kamar_id'])) {
            $kamar = Kamar::find($data['kamar_id']);
        }

        if (! $kamar) {
            return response()->json([
                'success' => false,
                'message' => 'Kamar tidak dikenali. Sertakan qr_token atau kamar_id.',
            ], 422);
        }

        // Pastikan semua menu tersedia
        $menuIds = collect($data['items'])->pluck('menu_id')->unique();
        $menus = Menu::whereIn('id', $menuIds)->get()->keyBy('id');

        foreach ($data['items'] as $item) {
            if (! $menus[$item['menu_id']]->tersedia) {
                return response()->json([
                    'success' => false,
                    'message' => "Menu {$menus[$item['menu_id']]->nama_menu} sedang tidak tersedia.",
                ], 422);
            }
        }

        $reservasi = $kamar->reservasiAktif;
        $total = 0;
        foreach ($data['items'] as $item) {
            $total += $menus[$item['menu_id']]->harga * $item['jumlah'];
        }

        $pesanan = DB::transaction(function () use ($data, $kamar, $reservasi, $menus, $total) {
            $pesanan = Pesanan::create([
                'kode_pesanan' => Pesanan::buatKode(),
                'kamar_id'     => $kamar->id,
                'reservasi_id' => $reservasi?->id,
                'nama_tamu'    => $reservasi?->namaTamu() ?? $kamar->nama_kamar,
                'total_harga'  => $total,
                'status'       => 'pending',
                'catatan'      => $data['catatan'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $menu = $menus[$item['menu_id']];
                PesananDetail::create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id'    => $menu->id,
                    'nama_menu'  => $menu->nama_menu,
                    'harga'      => $menu->harga,
                    'jumlah'     => $item['jumlah'],
                    'subtotal'   => $menu->harga * $item['jumlah'],
                ]);
            }

            $reservasi?->hitungTagihan();

            return $pesanan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat dan dikirim ke dapur.',
            'data'    => $this->bentukData($pesanan->load(['kamar', 'details'])),
        ], 201);
    }

    /** PATCH /api/pesanan/{id}/status — KDS memperbarui status */
    public function ubahStatus(Request $request, int $id)
    {
        $pesanan = Pesanan::with(['kamar', 'details'])->find($id);

        if (! $pesanan) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $valid = array_keys(Pesanan::STATUS);

        if (! in_array($request->input('status'), $valid, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Status tidak valid. Pilihan: ' . implode(', ', $valid),
                'errors'  => ['status' => ['Status tidak valid.']],
            ], 422);
        }

        $pesanan->update(['status' => $request->input('status')]);
        $pesanan->reservasi?->hitungTagihan();

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan diperbarui menjadi ' . $pesanan->labelStatus() . '.',
            'data'    => $this->bentukData($pesanan->fresh(['kamar', 'details'])),
        ]);
    }

    /** GET /api/statistik — angka ringkas untuk papan KDS */
    public function statistik()
    {
        $perStatus = Pesanan::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return response()->json([
            'success' => true,
            'data'    => [
                'pesanan_per_status' => [
                    'pending'   => (int) ($perStatus['pending'] ?? 0),
                    'preparing' => (int) ($perStatus['preparing'] ?? 0),
                    'ready'     => (int) ($perStatus['ready'] ?? 0),
                    'delivered' => (int) ($perStatus['delivered'] ?? 0),
                ],
                'pesanan_hari_ini' => Pesanan::whereDate('created_at', today())->count(),
                'total_pendapatan_pesanan' => (int) Pesanan::sum('total_harga'),
                'kamar_terisi' => Kamar::where('status', 'occupied')->count(),
                'kamar_tersedia' => Kamar::where('status', 'available')->count(),
            ],
        ]);
    }

    /** Bentuk data pesanan yang dikirim ke KDS */
    private function bentukData(Pesanan $p): array
    {
        return [
            'id'              => $p->id,
            'kode_pesanan'    => $p->kode_pesanan,
            'status'          => $p->status,
            'label_status'    => $p->labelStatus(),
            'nama_tamu'       => $p->nama_tamu,
            'kamar'           => [
                'id'          => $p->kamar->id ?? null,
                'nama_kamar'  => $p->kamar->nama_kamar ?? null,
                'nomor_kamar' => $p->kamar->nomor_kamar ?? null,
            ],
            'total_harga'     => $p->total_harga,
            'catatan'         => $p->catatan,
            'waktu_pesanan'   => $p->created_at?->toIso8601String(),
            'waktu_pesanan_id' => $p->created_at?->translatedFormat('d F Y H:i'),
            'detail'          => $p->details->map(fn ($d) => [
                'menu_id'   => $d->menu_id,
                'nama_menu' => $d->nama_menu,
                'harga'     => $d->harga,
                'jumlah'    => $d->jumlah,
                'subtotal'  => $d->subtotal,
            ])->values(),
        ];
    }
}
