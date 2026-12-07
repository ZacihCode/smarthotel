<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Makanan - {{ $kamar->nama_kamar }} - D'Hotel</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>

<body class="bg-slate-100 min-h-screen">

    {{-- Header kamar --}}
    <header class="bg-gradient-to-r from-rose-800 via-red-700 to-rose-900 text-white">
        <div class="max-w-3xl mx-auto px-4 py-5">
            <p class="text-xs uppercase tracking-widest text-white/60">D'Hotel Room Service</p>
            <div class="flex items-end justify-between mt-1">
                <div>
                    <h1 class="text-2xl font-bold">{{ $kamar->nama_kamar }}</h1>
                    <p class="text-sm text-white/80">
                        {{ $kamar->tipe }} &middot; Nomor {{ $kamar->nomor_kamar }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-white/60">Selamat datang</p>
                    <p class="font-semibold">{{ $namaTamu }}</p>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-6">

        @if (session('success'))
            <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-xl mb-4 text-sm flex items-start gap-2">
                <i class="fas fa-check-circle mt-0.5"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded-xl mb-4 text-sm flex items-start gap-2">
                <i class="fas fa-exclamation-circle mt-0.5"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded-xl mb-4 text-sm">
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($reservasi)
            <div class="bg-amber-50 border border-amber-300 text-amber-800 px-4 py-3 rounded-xl mb-4 text-sm">
                <i class="fas fa-info-circle mr-1"></i>
                Kamar ini belum terhubung ke reservasi yang sedang check-in.
                Pesanan tetap bisa dibuat, namun belum masuk ke tagihan kamar.
            </div>
        @endunless

        <form action="{{ route('tamu.pesan.simpan', $kamar->qr_token) }}" method="POST">
            @csrf

            @foreach ($menus as $kategori => $daftar)
                <div class="mb-6">
                    <h2 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-3">
                        {{ $kategori }}
                    </h2>

                    <div class="space-y-2">
                        @foreach ($daftar as $menu)
                            <div class="bg-white rounded-xl border border-slate-200 p-3 flex items-center gap-3">
                                @if ($menu->foto)
                                    <img src="{{ asset('storage/' . $menu->foto) }}"
                                         alt="{{ $menu->nama_menu }}"
                                         class="w-16 h-16 rounded-lg object-cover flex-shrink-0">
                                @else
                                    <div class="w-16 h-16 rounded-lg bg-slate-100 flex items-center justify-center text-slate-300 flex-shrink-0">
                                        <i class="fas fa-utensils text-xl"></i>
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-slate-800 text-sm">{{ $menu->nama_menu }}</p>
                                    @if ($menu->deskripsi)
                                        <p class="text-xs text-slate-500 line-clamp-2">{{ $menu->deskripsi }}</p>
                                    @endif
                                    <p class="text-sm font-bold text-rose-700 mt-0.5">
                                        Rp{{ number_format($menu->harga, 0, ',', '.') }}
                                    </p>
                                </div>

                                <input type="number"
                                       name="items[{{ $menu->id }}]"
                                       value="0" min="0" max="20"
                                       class="w-16 border border-slate-300 rounded-lg px-2 py-1.5 text-center text-sm
                                              focus:ring-2 focus:ring-rose-500 focus:border-rose-500">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="bg-white rounded-xl border border-slate-200 p-3 mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1">
                    Catatan untuk dapur
                </label>
                <input type="text" name="catatan" maxlength="255"
                       placeholder="Contoh: tanpa sambal, nasi setengah"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm
                              focus:ring-2 focus:ring-rose-500 focus:border-rose-500">
            </div>

            <button type="submit"
                    class="w-full bg-rose-700 hover:bg-rose-800 active:bg-rose-900 text-white font-semibold
                           py-3.5 rounded-xl transition-colors">
                <i class="fas fa-paper-plane mr-2"></i> Kirim Pesanan ke Dapur
            </button>

            <p class="text-center text-xs text-slate-400 mt-3">
                Isi jumlah pada menu yang ingin dipesan, biarkan 0 untuk yang tidak dipilih.
            </p>
        </form>

        @if ($pesananSaya->count())
            <div class="mt-8">
                <h2 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-3">
                    Pesanan Kamar Ini
                </h2>

                @foreach ($pesananSaya as $p)
                    @php
                        $warna = [
                            'pending'   => 'bg-amber-100 text-amber-700',
                            'preparing' => 'bg-blue-100 text-blue-700',
                            'ready'     => 'bg-purple-100 text-purple-700',
                            'delivered' => 'bg-green-100 text-green-700',
                        ][$p->status] ?? 'bg-slate-100 text-slate-600';
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-3 mb-2">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-slate-800 text-sm">{{ $p->kode_pesanan }}</p>
                                <p class="text-xs text-slate-500">{{ $p->created_at->format('H:i') }} &middot;
                                    {{ $p->details->count() }} item</p>
                            </div>
                            <span class="px-2 py-1 rounded-full text-xs font-medium {{ $warna }}">
                                {{ $p->labelStatus() }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

    <footer class="max-w-3xl mx-auto px-4 pb-8 text-center text-xs text-slate-400">
        Pesanan diproses langsung oleh dapur hotel &copy; {{ date('Y') }} D'Hotel
    </footer>
</body>

</html>
