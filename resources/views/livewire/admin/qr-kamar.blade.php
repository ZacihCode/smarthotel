<div class="p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">QR Code Kamar</h1>
        <p class="text-sm text-gray-500 mt-1">
            Cetak QR ini dan tempel di kamar. Tamu memindainya untuk memesan makanan.
        </p>
    </div>

    @if (session('success'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
            <div class="px-4 py-3 border-b border-gray-100 font-semibold text-gray-800 text-sm">
                Daftar Kamar
            </div>
            <div class="divide-y divide-gray-100">
                @foreach ($kamars as $k)
                    <div class="px-4 py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $k->nama_kamar }}</p>
                            <p class="text-xs text-gray-400 font-mono">
                                {{ $k->qr_token ?: 'belum ada token' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @php
                                $warna = [
                                    'available'   => 'bg-green-100 text-green-700',
                                    'occupied'    => 'bg-indigo-100 text-indigo-700',
                                    'maintenance' => 'bg-amber-100 text-amber-700',
                                ][$k->status] ?? 'bg-gray-100';
                            @endphp
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $warna }}">
                                {{ $k->labelStatus() }}
                            </span>
                            <button wire:click="pilih({{ $k->id }})"
                                    class="text-blue-600 hover:text-blue-800 text-xs font-medium">Lihat</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            @if ($kamarTerpilih)
                <h2 class="font-semibold text-gray-800 mb-1">{{ $kamarTerpilih->nama_kamar }}</h2>
                <p class="text-xs text-gray-500 mb-4">
                    Nomor {{ $kamarTerpilih->nomor_kamar }} &middot; {{ $kamarTerpilih->tipe }}
                </p>

                @if ($kamarTerpilih->qr_token)
                    <div class="flex justify-center mb-4">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data={{ urlencode(route('tamu.pesan', $kamarTerpilih->qr_token)) }}"
                             alt="QR {{ $kamarTerpilih->nama_kamar }}"
                             class="border border-gray-200 rounded-lg p-2">
                    </div>

                    <div class="bg-gray-50 rounded-lg p-3 mb-4">
                        <p class="text-xs text-gray-500 mb-1">Alamat halaman tamu</p>
                        <p class="text-xs font-mono text-gray-700 break-all">
                            {{ route('tamu.pesan', $kamarTerpilih->qr_token) }}
                        </p>
                    </div>

                    <div class="flex gap-2">
                        <a href="{{ route('tamu.pesan', $kamarTerpilih->qr_token) }}" target="_blank"
                           class="flex-1 text-center px-3 py-2 rounded-lg bg-rose-700 text-white text-sm font-medium">
                            <i class="fas fa-external-link-alt mr-1"></i> Buka Halaman
                        </a>
                        <button wire:click="buatToken({{ $kamarTerpilih->id }})"
                                wire:confirm="Buat ulang token? QR lama tidak akan berlaku lagi."
                                class="px-3 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">
                            <i class="fas fa-sync"></i>
                        </button>
                    </div>
                @else
                    <div class="text-center py-8">
                        <p class="text-sm text-gray-500 mb-3">Kamar ini belum punya token QR.</p>
                        <button wire:click="buatToken({{ $kamarTerpilih->id }})"
                                class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium">
                            Buat Token QR
                        </button>
                    </div>
                @endif
            @else
                <div class="text-center py-16 text-gray-400">
                    <i class="fas fa-qrcode text-4xl mb-3"></i>
                    <p class="text-sm">Pilih kamar di sebelah kiri untuk melihat QR Code.</p>
                </div>
            @endif
        </div>
    </div>
</div>
