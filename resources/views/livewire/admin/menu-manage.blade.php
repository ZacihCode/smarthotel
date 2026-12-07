<div class="p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Pengelolaan Menu Makanan</h1>
            <p class="text-sm text-gray-500 mt-1">Daftar menu yang bisa dipesan tamu dari kamar.</p>
        </div>
        <button wire:click="tambah"
                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
            <i class="fas fa-plus mr-1"></i> Tambah Menu
        </button>
    </div>

    @if (session()->has('success'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-4 flex flex-wrap gap-3 border-b border-gray-100">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Cari nama menu..."
                   class="flex-1 min-w-[200px] border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <select wire:model.live="filterKategori"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach ($kategoris as $k)
                    <option value="{{ $k }}">{{ $k }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Menu</th>
                        <th class="px-4 py-3 font-semibold">Kategori</th>
                        <th class="px-4 py-3 font-semibold">Harga</th>
                        <th class="px-4 py-3 font-semibold">Ketersediaan</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($menus as $menu)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($menu->foto)
                                        <img src="{{ asset('storage/' . $menu->foto) }}"
                                             class="w-10 h-10 rounded-lg object-cover" alt="">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400">
                                            <i class="fas fa-utensils"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-medium text-gray-800">{{ $menu->nama_menu }}</p>
                                        @if ($menu->deskripsi)
                                            <p class="text-xs text-gray-500">{{ Str::limit($menu->deskripsi, 45) }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $menu->kategori }}</td>
                            <td class="px-4 py-3 font-medium">Rp{{ number_format($menu->harga, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <button wire:click="toggleTersedia({{ $menu->id }})"
                                        class="px-2 py-1 rounded-full text-xs font-medium
                                        {{ $menu->tersedia ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ $menu->tersedia ? 'Tersedia' : 'Kosong' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="edit({{ $menu->id }})"
                                        class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3">Edit</button>
                                <button wire:click="confirmDelete({{ $menu->id }})"
                                        class="text-red-600 hover:text-red-800 text-xs font-medium">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-gray-400 text-sm">
                                Belum ada menu. Klik "Tambah Menu" untuk mulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100">{{ $menus->links() }}</div>
    </div>

    {{-- Modal form --}}
    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-lg">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h2 class="font-semibold text-gray-800">{{ $editMode ? 'Edit Menu' : 'Tambah Menu' }}</h2>
                    <button wire:click="$set('showModal', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form wire:submit="save" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Menu</label>
                        <input type="text" wire:model="nama_menu"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        @error('nama_menu') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                            <select wire:model="kategori"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option>Makanan</option>
                                <option>Minuman</option>
                                <option>Snack</option>
                                <option>Dessert</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Harga (Rp)</label>
                            <input type="number" wire:model="harga" min="0"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            @error('harga') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                        <textarea wire:model="deskripsi" rows="2"
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Foto Menu</label>
                        <input type="file" wire:model="fotoFile" accept="image/*"
                               class="w-full text-sm text-gray-600">
                        @error('fotoFile') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        <div wire:loading wire:target="fotoFile" class="text-xs text-blue-600 mt-1">Mengunggah...</div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model="tersedia" class="rounded">
                        Tersedia untuk dipesan
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)"
                                class="px-4 py-2 text-sm rounded-lg border border-gray-300 text-gray-700">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 text-sm rounded-lg bg-blue-600 text-white font-medium">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Konfirmasi hapus --}}
    @if ($confirmingDelete)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5">
                <h2 class="font-semibold text-gray-800 mb-2">Hapus menu ini?</h2>
                <p class="text-sm text-gray-500 mb-4">Menu akan hilang dari daftar pemesanan tamu.</p>
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('confirmingDelete', false)"
                            class="px-4 py-2 text-sm rounded-lg border border-gray-300 text-gray-700">Batal</button>
                    <button wire:click="deleteConfirmed"
                            class="px-4 py-2 text-sm rounded-lg bg-red-600 text-white font-medium">Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
