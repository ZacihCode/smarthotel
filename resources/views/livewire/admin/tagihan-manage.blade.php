<div class="p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Pengelolaan Tagihan</h1>
            <p class="text-sm text-gray-500 mt-1">
                Biaya kamar ditambah seluruh pesanan makanan, digabung saat check-out.
            </p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-3">
            <p class="text-xs text-gray-500">Total tagihan tamu aktif</p>
            <p class="text-xl font-bold text-blue-700">
                Rp{{ number_format($totalPendapatan, 0, ',', '.') }}
            </p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-4 flex flex-wrap gap-3 border-b border-gray-100">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Cari nama tamu..."
                   class="flex-1 min-w-[200px] border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <select wire:model.live="filterStatus"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach (\App\Models\Reservasi::STATUS as $k => $v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Tamu</th>
                        <th class="px-4 py-3 font-semibold">Kamar</th>
                        <th class="px-4 py-3 font-semibold text-right">Biaya Kamar</th>
                        <th class="px-4 py-3 font-semibold text-right">Pesanan</th>
                        <th class="px-4 py-3 font-semibold text-right">Total</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($reservasis as $r)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $r->namaTamu() }}</p>
                                <p class="text-xs text-gray-400">
                                    {{ \Carbon\Carbon::parse($r->check_in)->format('d/m') }}
                                    -
                                    {{ \Carbon\Carbon::parse($r->check_out)->format('d/m/Y') }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $r->kamar->nama_kamar ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">Rp{{ number_format($r->total_harga, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">
                                Rp{{ number_format($r->total_pesanan, 0, ',', '.') }}
                                <span class="text-xs text-gray-400 block">{{ $r->pesanans->count() }} pesanan</span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-gray-800">
                                Rp{{ number_format($r->total_tagihan, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                    {{ $r->labelStatus() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="lihatDetail({{ $r->id }})"
                                        class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3">Rincian</button>
                                <button wire:click="hitungUlang({{ $r->id }})"
                                        class="text-gray-500 hover:text-gray-700 text-xs font-medium">Hitung Ulang</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-gray-400 text-sm">
                                Belum ada reservasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100">{{ $reservasis->links() }}</div>
    </div>

    {{-- Rincian tagihan --}}
    @if ($showDetail && $detail)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-lg">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <div>
                        <h2 class="font-semibold text-gray-800">Rincian Tagihan</h2>
                        <p class="text-xs text-gray-500">
                            {{ $detail->namaTamu() }} &middot; {{ $detail->kamar->nama_kamar ?? '-' }}
                        </p>
                    </div>
                    <button wire:click="tutupDetail" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div class="flex justify-between text-sm py-2 border-b border-gray-100">
                        <span class="text-gray-600">Biaya kamar ({{ $detail->check_in }} s/d {{ $detail->check_out }})</span>
                        <span class="font-medium">Rp{{ number_format($detail->total_harga, 0, ',', '.') }}</span>
                    </div>

                    @if ($detail->pesanans->count())
                        <div>
                            <p class="text-sm font-semibold text-gray-700 mb-2">Pesanan makanan</p>
                            @foreach ($detail->pesanans as $p)
                                <div class="flex justify-between text-sm py-1.5">
                                    <span class="text-gray-600">
                                        {{ $p->kode_pesanan }}
                                        <span class="text-xs text-gray-400">({{ $p->labelStatus() }})</span>
                                    </span>
                                    <span>Rp{{ number_format($p->total_harga, 0, ',', '.') }}</span>
                                </div>
                                <div class="pl-3 pb-2">
                                    @foreach ($p->details as $d)
                                        <p class="text-xs text-gray-400">
                                            {{ $d->nama_menu }} x{{ $d->jumlah }}
                                        </p>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-400">Belum ada pesanan makanan.</p>
                    @endif

                    <div class="flex justify-between pt-3 border-t-2 border-gray-200">
                        <span class="font-semibold text-gray-800">Total Tagihan</span>
                        <span class="font-bold text-lg text-blue-700">
                            Rp{{ number_format($detail->total_tagihan, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
