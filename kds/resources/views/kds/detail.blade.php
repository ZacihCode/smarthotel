@extends('kds.layout')

@section('title', 'Detail Pesanan')

@section('aksi-header')
    <a href="{{ route('kds.papan') }}" class="kds-btn kds-btn-netral">
        <i class="fas fa-arrow-left"></i> Kembali ke Papan
    </a>
@endsection

@section('content')
@php
    $warnaStatus = [
        'pending'   => 'kds-badge-kuning',
        'preparing' => 'kds-badge-merah',
        'ready'     => 'kds-badge-hijau',
        'delivered' => 'kds-badge-abu',
    ][$pesanan['status']] ?? 'kds-badge-abu';

    $labelStatus = [
        'pending'   => 'Menunggu',
        'preparing' => 'Diproses',
        'ready'     => 'Siap',
        'delivered' => 'Selesai',
    ][$pesanan['status']] ?? $pesanan['status'];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- Rincian item --}}
    <section class="kds-panel lg:col-span-2 min-w-0">
        <div class="kds-panel-head">
            <div class="min-w-0">
                <p class="text-sm font-bold text-gray-800 leading-tight">{{ $pesanan['kode'] }}</p>
                <p class="text-xs text-gray-500 mt-0.5">
                    <i class="far fa-clock mr-1"></i>
                    {{ \Carbon\Carbon::parse($pesanan['waktu_pesan'])->format('d/m/Y H:i') }}
                </p>
            </div>
            <span class="kds-badge {{ $warnaStatus }}">{{ $labelStatus }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="kds-tabel">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th class="tengah" style="width:5rem">Jumlah</th>
                        <th class="kanan" style="width:7rem">Harga</th>
                        <th class="kanan" style="width:8rem">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesanan['items'] as $it)
                        <tr>
                            <td>{{ $it['menu'] }}</td>
                            <td class="tengah kds-num">{{ $it['jumlah'] }}</td>
                            <td class="kanan kds-num">Rp{{ number_format($it['harga_satuan'], 0, ',', '.') }}</td>
                            <td class="kanan kds-num">Rp{{ number_format($it['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="kanan">Total</td>
                        <td class="kanan kds-num" style="color:#9f1239">
                            Rp{{ number_format($pesanan['total'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    {{-- Sisi kanan --}}
    <div class="grid gap-4 min-w-0">

        {{-- Informasi tamu --}}
        <section class="kds-panel">
            <div class="kds-panel-head">
                <span class="kds-panel-title"><i class="fas fa-user"></i> Tamu &amp; Kamar</span>
            </div>
            <div class="kds-panel-body">
                <div class="flex items-baseline justify-between gap-3 mb-2">
                    <span class="text-xs text-gray-500">Kamar</span>
                    <span class="kds-nomor-kamar">{{ $pesanan['nomor_kamar'] ?? '—' }}</span>
                </div>
                <div class="flex items-baseline justify-between gap-3 mb-2">
                    <span class="text-xs text-gray-500">Nama tamu</span>
                    <span class="text-sm font-semibold text-gray-800 text-right">{{ $pesanan['nama_tamu'] }}</span>
                </div>
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-xs text-gray-500">Waktu pesan</span>
                    <span class="text-sm text-gray-700 kds-num">
                        {{ \Carbon\Carbon::parse($pesanan['waktu_pesan'])->format('H:i') }}
                    </span>
                </div>

                @if ($pesanan['catatan'])
                    <div class="kds-catatan mt-3 mb-0">
                        <i class="fas fa-comment-dots mr-1"></i>{{ $pesanan['catatan'] }}
                    </div>
                @endif
            </div>
        </section>

        {{-- Ubah status --}}
        <section class="kds-panel">
            <div class="kds-panel-head">
                <span class="kds-panel-title"><i class="fas fa-sliders"></i> Ubah Status</span>
            </div>
            <div class="kds-panel-body grid gap-2">
                @foreach ([
                    'preparing' => ['Mulai Diproses', 'kds-btn-kuning', 'fa-fire'],
                    'ready'     => ['Siap Diantar',   'kds-btn-hijau',  'fa-check'],
                    'delivered' => ['Sudah Diantar',  'kds-btn-utama',  'fa-paper-plane'],
                ] as $val => $b)
                    <form method="POST" action="{{ route('kds.status', $pesanan['id']) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $val }}">
                        <button class="kds-btn {{ $b[1] }} w-full justify-center"
                                @if ($pesanan['status'] === $val) disabled @endif>
                            <i class="fas {{ $b[2] }}"></i> {{ $b[0] }}
                        </button>
                    </form>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
