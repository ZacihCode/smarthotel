<div class="p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Pesanan Makanan</h1>
            <p class="text-sm text-gray-500 mt-1">Buat pesanan untuk tamu dan pantau statusnya.</p>
        </div>
        <button wire:click="bukaForm"
                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
            <i class="fas fa-plus mr-1"></i> Buat Pesanan
        </button>
    </div>

    @if (session()->has('success'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">
            {{ session('success') }}
        </div>
    @endif

    {{-- Rekap status --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        @foreach (['pending' => 'Menunggu', 'preparing' => 'Diproses', 'ready' => 'Siap', 'delivered' => 'Selesai'] as $key => $label)
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                <p class="text-xs text-gray-500">{{ $label }}</p>
                <p class="text-2xl font-bold text-gray-800">{{ $rekap[$key] }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-4 flex flex-wrap gap-3 border-b border-gray-100">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Cari kode pesanan atau nama tamu..."
                   class="flex-1 min-w-[200px] border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <select wire:model.live="filterStatus"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach (\App\Models\Pesanan::STATUS as $k => $v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Kode</th>
                        <th class="px-4 py-3 font-semibold">Kamar / Tamu</th>
                        <th class="px-4 py-3 font-semibold">Item</th>
                        <th class="px-4 py-3 font-semibold">Total</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($pesanans as $p)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $p->kode_pesanan }}</p>
                                <p class="text-xs text-gray-400">{{ $p->created_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <p class="font-medium text-gray-700">{{ $p->kamar->nama_kamar ?? '-' }}</p>
                                <p class="text-xs">{{ $p->nama_tamu }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $p->details->count() }} item</td>
                            <td class="px-4 py-3 font-medium">Rp{{ number_format($p->total_harga, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $warna = [
                                        'pending'   => 'bg-yellow-100 text-yellow-700',
                                        'preparing' => 'bg-blue-100 text-blue-700',
                                        'ready'     => 'bg-purple-100 text-purple-700',
                                        'delivered' => 'bg-green-100 text-green-700',
                                    ][$p->status] ?? 'bg-gray-100 text-gray-600';
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-medium {{ $warna }}">
                                    {{ $p->labelStatus() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="lihatDetail({{ $p->id }})"
                                        class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3">Detail</button>

                                @if ($p->status === 'pending')
                                    <button wire:click="ubahStatus({{ $p->id }}, 'preparing')"
                                            class="text-indigo-600 hover:text-indigo-800 text-xs font-medium">Proses</button>
                                @elseif ($p->status === 'preparing')
                                    <button wire:click="ubahStatus({{ $p->id }}, 'ready')"
                                            class="text-purple-600 hover:text-purple-800 text-xs font-medium">Siap</button>
                                @elseif ($p->status === 'ready')
                                    <button wire:click="ubahStatus({{ $p->id }}, 'delivered')"
                                            class="text-green-600 hover:text-green-800 text-xs font-medium">Antar</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-400 text-sm">
                                Belum ada pesanan masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100">{{ $pesanans->links() }}</div>
    </div>

    {{-- Form buat pesanan --}}
    @if ($showForm)
        <div class="fixed inset-0 bg-black/40 flex items-start justify-center z-50 p-4 overflow-y-auto">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-3xl my-8">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h2 class="font-semibold text-gray-800">Buat Pesanan Baru</h2>
                    <button wire:click="$set('showForm', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form wire:submit="simpan" class="p-5 space-y-4">
                    <div class="grid md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kamar</label>
                            <select wire:model="kamarId"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option value="">Pilih kamar</option>
                                @foreach ($kamars as $k)
                                    <option value="{{ $k->id }}">
                                        {{ $k->nama_kamar }} ({{ $k->labelStatus() }})
                                    </option>
                                @endforeach
                            </select>
                            @error('kamarId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            <p class="text-xs text-gray-400 mt-1">
                                Nama tamu diambil otomatis dari reservasi yang sedang check-in.
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                            <input type="text" wire:model="catatan"
                                   placeholder="Contoh: tanpa sambal"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="border border-gray-200 rounded-lg overflow-hidden">
                        <div class="bg-gray-50 px-4 py-2 text-sm font-semibold text-gray-700">Pilih Menu</div>
                        <div class="max-h-56 overflow-y-auto divide-y divide-gray-100">
                            @foreach ($menus as $menu)
                                <div class="flex items-center justify-between px-4 py-2">
                                    <div>
                                        <p class="text-sm text-gray-800">{{ $menu->nama_menu }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $menu->kategori }} &middot;
                                            Rp{{ number_format($menu->harga, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <button type="button" wire:click="tambahItem({{ $menu->id }})"
                                            class="text-blue-600 hover:text-blue-800 text-xs font-medium">
                                        <i class="fas fa-plus-circle mr-1"></i> Tambah
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if (count($keranjang) > 0)
                        <div class="border border-gray-200 rounded-lg overflow-hidden">
                            <div class="bg-gray-50 px-4 py-2 text-sm font-semibold text-gray-700">Keranjang</div>
                            <div class="divide-y divide-gray-100">
                                @foreach ($keranjang as $id => $item)
                                    <div class="flex items-center justify-between px-4 py-2">
                                        <div>
                                            <p class="text-sm text-gray-800">{{ $item['nama'] }}</p>
                                            <p class="text-xs text-gray-500">
                                                Rp{{ number_format($item['harga'], 0, ',', '.') }} x {{ $item['jumlah'] }}
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="button" wire:click="kurangiItem({{ $id }})"
                                                    class="w-6 h-6 rounded border border-gray-300 text-gray-600">-</button>
                                            <span class="text-sm w-6 text-center">{{ $item['jumlah'] }}</span>
                                            <button type="button" wire:click="tambahItem({{ $id }})"
                                                    class="w-6 h-6 rounded border border-gray-300 text-gray-600">+</button>
                                            <button type="button" wire:click="hapusItem({{ $id }})"
                                                    class="ml-2 text-red-500 text-xs">Hapus</button>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="px-4 py-3 flex justify-between bg-blue-50">
                                    <span class="text-sm font-semibold text-gray-700">Total</span>
                                    <span class="text-sm font-bold text-blue-700">
                                        Rp{{ number_format($this->total, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @error('keranjang') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showForm', false)"
                                class="px-4 py-2 text-sm rounded-lg border border-gray-300 text-gray-700">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 text-sm rounded-lg bg-blue-600 text-white font-medium">
                            Simpan & Kirim ke Dapur
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Detail pesanan --}}
    @if ($showDetail && $detail)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-lg">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <div>
                        <h2 class="font-semibold text-gray-800">{{ $detail->kode_pesanan }}</h2>
                        <p class="text-xs text-gray-500">
                            {{ $detail->kamar->nama_kamar ?? '-' }} &middot; {{ $detail->nama_tamu }}
                        </p>
                    </div>
                    <button wire:click="tutupDetail" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-5">
                    <table class="w-full text-sm mb-4">
                        <thead class="text-gray-500 text-left border-b border-gray-100">
                            <tr>
                                <th class="py-2 font-medium">Menu</th>
                                <th class="py-2 font-medium text-center">Qty</th>
                                <th class="py-2 font-medium text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($detail->details as $d)
                                <tr>
                                    <td class="py-2">{{ $d->nama_menu }}</td>
                                    <td class="py-2 text-center">{{ $d->jumlah }}</td>
                                    <td class="py-2 text-right">Rp{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-gray-200">
                                <td colspan="2" class="py-2 font-semibold text-gray-700">Total</td>
                                <td class="py-2 text-right font-bold text-blue-700">
                                    Rp{{ number_format($detail->total_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>

                    @if ($detail->catatan)
                        <p class="text-xs text-gray-500 mb-3">Catatan: {{ $detail->catatan }}</p>
                    @endif

                    <div class="flex flex-wrap gap-2 pt-2 border-t border-gray-100">
                        @foreach (\App\Models\Pesanan::STATUS as $k => $v)
                            <button wire:click="ubahStatus({{ $detail->id }}, '{{ $k }}')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium
                                    {{ $detail->status === $k ? 'bg-blue-600 text-white' : 'border border-gray-300 text-gray-600' }}">
                                {{ $v }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
