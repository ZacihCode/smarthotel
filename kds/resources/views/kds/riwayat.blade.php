@extends('kds.layout')

@section('title', 'Riwayat Pesanan')

@section('aksi-header')
    <a href="{{ route('kds.papan') }}" class="kds-btn kds-btn-netral">
        <i class="fas fa-arrow-left"></i> Kembali ke Papan
    </a>
@endsection

@section('content')
<div class="flex items-baseline justify-between gap-3 mb-3">
    <div>
        <h2 class="text-lg font-bold text-gray-800">Riwayat Pesanan</h2>
        <p class="text-xs text-gray-500 mt-0.5">Pesanan yang sudah siap atau selesai diantar.</p>
    </div>
    <span class="kds-badge kds-badge-abu kds-num">{{ count($pesanans) }} pesanan</span>
</div>

<section class="kds-panel min-w-0">
    <div class="overflow-x-auto">
        <table class="kds-tabel">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th class="tengah">Kamar</th>
                    <th>Tamu</th>
                    <th>Item</th>
                    <th class="kanan">Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanans as $p)
                    @php
                        $label = ['ready' => 'Siap', 'delivered' => 'Selesai'][$p['status']] ?? $p['status'];
                        $badge = $p['status'] === 'ready' ? 'kds-badge-hijau' : 'kds-badge-abu';
                    @endphp
                    <tr>
                        <td class="kds-kode">{{ $p['kode'] }}</td>
                        <td class="tengah">
                            <span class="font-bold text-gray-800 kds-num">{{ $p['nomor_kamar'] ?? '—' }}</span>
                        </td>
                        <td>{{ $p['nama_tamu'] }}</td>
                        <td class="text-gray-600">
                            @foreach ($p['items'] as $it)
                                <span class="whitespace-nowrap">{{ $it['jumlah'] }}x {{ $it['menu'] }}</span>@if (!$loop->last)<span class="text-gray-300 mx-1">&middot;</span>@endif
                            @endforeach
                        </td>
                        <td class="kanan kds-num">Rp{{ number_format($p['total'], 0, ',', '.') }}</td>
                        <td><span class="kds-badge {{ $badge }}">{{ $label }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="kds-kosong">
                                <i class="fas fa-clock-rotate-left"></i>
                                Belum ada riwayat pesanan
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
