<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Kamar;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Reservasi;
use App\Models\User;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class DashboardComponent extends Component
{
    public function render()
    {
        $statistik = [
            'kamar_tersedia'   => Kamar::where('status', 'available')->count(),
            'kamar_terisi'     => Kamar::where('status', 'occupied')->count(),
            'kamar_perbaikan'  => Kamar::where('status', 'maintenance')->count(),
            'total_kamar'      => Kamar::count(),
            'total_menu'       => Menu::where('tersedia', true)->count(),
            'tamu_menginap'    => Reservasi::where('status', 'check_in')->count(),
            'reservasi_baru'   => Reservasi::where('status', 'menunggu')->count(),
            'pesanan_hari_ini' => Pesanan::whereDate('created_at', today())->count(),
            'total_tamu'       => User::where('role', 'TAMU')->count(),
        ];

        $pesananPerStatus = [
            'pending'   => Pesanan::where('status', 'pending')->count(),
            'preparing' => Pesanan::where('status', 'preparing')->count(),
            'ready'     => Pesanan::where('status', 'ready')->count(),
            'delivered' => Pesanan::where('status', 'delivered')->count(),
        ];

        $pendapatanPesanan = (int) Pesanan::whereDate('created_at', today())->sum('total_harga');
        $tagihanAktif = (int) Reservasi::where('status', 'check_in')->sum('total_tagihan');

        $pesananTerbaru = Pesanan::with(['kamar', 'details'])
            ->latest()
            ->limit(5)
            ->get();

        $kamarAktif = Kamar::with('reservasiAktif.user')
            ->where('status', 'occupied')
            ->orderBy('nama_kamar')
            ->get();

        return view('livewire.admin.dashboard-component', compact(
            'statistik',
            'pesananPerStatus',
            'pendapatanPesanan',
            'tagihanAktif',
            'pesananTerbaru',
            'kamarAktif'
        ));
    }
}
