<div class="p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Manajemen Tamu</h1>
            <p class="text-sm text-gray-500 mt-1">
                Data tamu hotel. Tamu tidak wajib punya akun login.
            </p>
        </div>
        <button wire:click="tambah"
                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
            <i class="fas fa-plus mr-1"></i> Daftarkan Tamu
        </button>
    </div>

    @if (session('success'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded-lg mb-4 text-sm">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-4 border-b border-gray-100">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Cari nama, NIK, no HP, atau email..."
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Nama</th>
                        <th class="px-4 py-3 font-semibold">Identitas</th>
                        <th class="px-4 py-3 font-semibold">Kontak</th>
                        <th class="px-4 py-3 font-semibold">Menginap</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($tamus as $t)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $t->nama }}</p>
                                @if ($t->alamat)
                                    <p class="text-xs text-gray-400">{{ Str::limit($t->alamat, 40) }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <p class="text-xs text-gray-400">{{ $t->jenis_identitas }}</p>
                                <p>{{ $t->nik ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <p>{{ $t->no_hp ?: '-' }}</p>
                                <p class="text-xs text-gray-400">{{ $t->email ?: '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $t->totalMenginap() }}x</td>
                            <td class="px-4 py-3">
                                @if ($t->reservasiAktif)
                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700">
                                        Kamar {{ $t->reservasiAktif->kamar->nomor_kamar ?? '-' }}
                                    </span>
                                @else
                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                        Tidak menginap
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="bukaReservasi({{ $t->id }})"
                                        class="text-green-600 hover:text-green-800 text-xs font-medium mr-3">Reservasi</button>
                                <button wire:click="edit({{ $t->id }})"
                                        class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3">Edit</button>
                                <button wire:click="confirmDelete({{ $t->id }})"
                                        class="text-red-600 hover:text-red-800 text-xs font-medium">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-400 text-sm">
                                Belum ada data tamu. Klik "Daftarkan Tamu" untuk mulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100">{{ $tamus->links() }}</div>
    </div>

    {{-- Modal form tamu --}}
    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4 overflow-y-auto">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-lg my-8">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h2 class="font-semibold text-gray-800">{{ $editMode ? 'Edit Data Tamu' : 'Daftarkan Tamu Baru' }}</h2>
                    <button wire:click="$set('showModal', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form wire:submit="save" class="p-5 space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" wire:model="nama"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        @error('nama') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Identitas</label>
                            <select wire:model="jenis_identitas"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option>KTP</option>
                                <option>SIM</option>
                                <option>Paspor</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Identitas</label>
                            <input type="text" wire:model="nik"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            @error('nik') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">No. HP</label>
                            <input type="text" wire:model="no_hp"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" wire:model="email"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            @error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea wire:model="alamat" rows="2"
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                        <input type="text" wire:model="catatan"
                               placeholder="Contoh: alergi seafood"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>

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

    {{-- Modal reservasi cepat --}}
    @if ($showReservasi)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h2 class="font-semibold text-gray-800">Buat Reservasi</h2>
                    <button wire:click="$set('showReservasi', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form wire:submit="simpanReservasi" class="p-5 space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kamar</label>
                        <select wire:model.live="resKamarId"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <option value="">Pilih kamar</option>
                            @foreach ($kamars as $k)
                                <option value="{{ $k->id }}">
                                    {{ $k->nama_kamar }} — Rp{{ number_format($k->harga, 0, ',', '.') }}/malam
                                </option>
                            @endforeach
                        </select>
                        @error('resKamarId') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Check-in</label>
                            <input type="date" wire:model.live="resCheckIn"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Check-out</label>
                            <input type="date" wire:model.live="resCheckOut"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    @error('resCheckOut') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror

                    <div class="bg-blue-50 rounded-lg px-3 py-2 flex justify-between items-center">
                        <span class="text-sm text-gray-600">Total biaya kamar</span>
                        <span class="text-sm font-bold text-blue-700">
                            Rp{{ number_format($resTotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" wire:click="$set('showReservasi', false)"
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
                <h2 class="font-semibold text-gray-800 mb-2">Hapus data tamu?</h2>
                <p class="text-sm text-gray-500 mb-4">
                    Tamu yang punya riwayat reservasi tidak akan bisa dihapus.
                </p>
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
