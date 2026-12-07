<div class="p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
        <p class="text-sm text-gray-500 mt-1">Ringkasan kondisi hotel dan pesanan hari ini.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs text-gray-500">Kamar Terisi</p>
                <i class="fas fa-door-closed text-rose-500"></i>
            </div>
            <p class="text-2xl font-bold text-gray-800 mt-1">
                {{ $statistik['kamar_terisi'] }}
                <span class="text-sm font-normal text-gray-400">/ {{ $statistik['total_kamar'] }}</span>
            </p>
            <p class="text-xs text-gray-400 mt-1">{{ $statistik['kamar_tersedia'] }} tersedia</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs text-gray-500">Tamu Menginap</p>
                <i class="fas fa-user-check text-blue-500"></i>
            </div>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $statistik['tamu_menginap'] }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ $statistik['reservasi_baru'] }} reservasi menunggu</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs text-gray-500">Pesanan Hari Ini</p>
                <i class="fas fa-receipt text-amber-500"></i>
            </div>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $statistik['pesanan_hari_ini'] }}</p>
            <p class="text-xs text-gray-400 mt-1">Rp{{ number_format($pendapatanPesanan, 0, ',', '.') }}</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs text-gray-500">Tagihan Aktif</p>
                <i class="fas fa-file-invoice-dollar text-green-500"></i>
            </div>
            <p class="text-xl font-bold text-gray-800 mt-1">Rp{{ number_format($tagihanAktif, 0, ',', '.') }}</p>
            <p class="text-xs text-gray-400 mt-1">dari tamu yang menginap</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h2 class="font-semibold text-gray-800 mb-4">Status Pesanan</h2>
            <div class="space-y-3">
                @foreach (['pending' => 'Menunggu', 'preparing' => 'Diproses', 'ready' => 'Siap', 'delivered' => 'Selesai'] as $key => $label)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">{{ $label }}</span>
                        <span class="text-sm font-bold text-gray-800">{{ $pesananPerStatus[$key] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 pt-4 border-t border-gray-100 space-y-2">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Menu tersedia</span>
                    <span class="font-medium">{{ $statistik['total_menu'] }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Kamar perbaikan</span>
                    <span class="font-medium">{{ $statistik['kamar_perbaikan'] }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Total user tamu</span>
                    <span class="font-medium">{{ $statistik['total_tamu'] }}</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-gray-800">Pesanan Terbaru</h2>
                <a href="{{ route('pesanan') }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium">Lihat semua</a>
            </div>

            @forelse ($pesananTerbaru as $p)
                @php
                    $warna = [
                        'pending'   => 'bg-yellow-100 text-yellow-700',
                        'preparing' => 'bg-blue-100 text-blue-700',
                        'ready'     => 'bg-purple-100 text-purple-700',
                        'delivered' => 'bg-green-100 text-green-700',
                    ][$p->status] ?? 'bg-gray-100 text-gray-600';
                @endphp
                <div class="flex items-center justify-between py-2.5 border-b border-gray-50 last:border-0">
                    <div>
                        <p class="text-sm font-medium text-gray-800">{{ $p->kode_pesanan }}</p>
                        <p class="text-xs text-gray-400">
                            {{ $p->kamar->nama_kamar ?? '-' }} &middot; {{ $p->nama_tamu }}
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $warna }}">
                            {{ $p->labelStatus() }}
                        </span>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Rp{{ number_format($p->total_harga, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 py-6 text-center">Belum ada pesanan masuk.</p>
            @endforelse
        </div>
    </div>

    @if ($kamarAktif->count())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mt-5">
            <h2 class="font-semibold text-gray-800 mb-4">Kamar Sedang Terisi</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($kamarAktif as $k)
                    <div class="border border-gray-100 rounded-lg p-3">
                        <p class="text-sm font-semibold text-gray-800">{{ $k->nama_kamar }}</p>
                        <p class="text-xs text-gray-500">{{ $k->reservasiAktif->namaTamu() ?? 'Tamu tidak tercatat' }}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            Check-out:
                            {{ $k->reservasiAktif ? \Carbon\Carbon::parse($k->reservasiAktif->check_out)->format('d/m/Y') : '-' }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>