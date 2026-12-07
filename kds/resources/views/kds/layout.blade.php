<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kitchen Display System') - D'Hotels</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /*
         * Token desain diselaraskan dengan HMS (D'Hotels Admin):
         *   aksen   : rose-800 #9f1239 / red-700 #b91c1c
         *   surface : gray-50 #f9fafb, putih #ffffff
         *   garis   : gray-100 #f3f4f6, gray-200 #e5e7eb
         *   teks    : gray-800 #1f2937, gray-500 #6b7280
         *   radius  : 12px (rounded-xl) untuk panel, 8px (rounded-lg) untuk kontrol
         * Berbeda dari HMS pada satu hal yang disengaja: kontras dan skala huruf
         * dinaikkan karena layar dapur dilihat dari jarak jauh.
         */
        :root {
            --kds-aksen: #9f1239;
            --kds-aksen-terang: #b91c1c;
            --kds-surface: #ffffff;
            --kds-latar: #f9fafb;
            --kds-garis: #e5e7eb;
            --kds-garis-halus: #f3f4f6;
            --kds-teks: #1f2937;
            --kds-teks-lemah: #6b7280;
            --kds-radius: 12px;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--kds-latar);
            color: var(--kds-teks);
            -webkit-font-smoothing: antialiased;
        }

        /* Angka pakai tabular figures supaya lebar tidak bergeser saat berubah */
        .kds-num { font-variant-numeric: tabular-nums; }

        /* Panel: primitif bersama, dipakai semua halaman */
        .kds-panel {
            background: var(--kds-surface);
            border: 1px solid var(--kds-garis);
            border-radius: var(--kds-radius);
            min-width: 0;
        }
        .kds-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .85rem 1rem;
            border-bottom: 1px solid var(--kds-garis-halus);
        }
        .kds-panel-title {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--kds-teks-lemah);
        }
        .kds-panel-body { padding: .85rem 1rem; }

        /* Kartu pesanan */
        .kds-kartu {
            background: var(--kds-surface);
            border: 1px solid var(--kds-garis);
            border-radius: var(--kds-radius);
            padding: .9rem 1rem;
            margin-bottom: .75rem;
            min-width: 0;
            animation: kds-muncul .22s ease-out;
        }
        .kds-kartu:last-child { margin-bottom: 0; }
        @keyframes kds-muncul {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: none; }
        }

        /* Penanda kolom: garis kiri tebal, bukan header berwarna penuh */
        .kds-kartu[data-status="pending"] { border-left: 3px solid #d97706; }
        .kds-kartu[data-status="preparing"] { border-left: 3px solid var(--kds-aksen-terang); }
        .kds-kartu[data-status="ready"] { border-left: 3px solid #15803d; }

        .kds-nomor-kamar {
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.15;
            color: var(--kds-aksen);
            font-variant-numeric: tabular-nums;
        }
        .kds-kode {
            font-size: .7rem;
            font-family: ui-monospace, 'SF Mono', Menlo, Consolas, monospace;
            color: #9ca3af;
            letter-spacing: .02em;
        }
        .kds-tamu { font-size: .85rem; color: var(--kds-teks-lemah); }
        .kds-item { font-size: .95rem; margin-bottom: .2rem; }
        .kds-jumlah {
            display: inline-block;
            min-width: 1.9rem;
            text-align: center;
            padding: .05rem .35rem;
            border-radius: 6px;
            background: var(--kds-teks);
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            margin-right: .35rem;
        }
        .kds-catatan {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 8px;
            padding: .35rem .55rem;
            font-size: .8rem;
            margin-bottom: .55rem;
        }
        .kds-waktu { font-size: .72rem; color: #9ca3af; font-variant-numeric: tabular-nums; }

        /* Tombol */
        .kds-btn {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 8px;
            font-size: .8rem;
            font-weight: 600;
            padding: .4rem .75rem;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color .15s, border-color .15s, color .15s;
            white-space: nowrap;
        }
        .kds-btn:disabled { opacity: .5; cursor: not-allowed; }
        .kds-btn-utama { background: var(--kds-aksen); color: #fff; }
        .kds-btn-utama:hover:not(:disabled) { background: #881337; }
        .kds-btn-netral { background: #fff; border-color: var(--kds-garis); color: #374151; }
        .kds-btn-netral:hover:not(:disabled) { background: #f9fafb; }
        .kds-btn-kuning { background: #b45309; color: #fff; }
        .kds-btn-kuning:hover:not(:disabled) { background: #92400e; }
        .kds-btn-hijau { background: #15803d; color: #fff; }
        .kds-btn-hijau:hover:not(:disabled) { background: #166534; }

        /* Lencana status */
        .kds-badge {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .15rem .5rem;
            border-radius: 999px;
            font-size: .7rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .kds-badge-abu { background: #f3f4f6; color: #4b5563; }
        .kds-badge-kuning { background: #fef3c7; color: #92400e; }
        .kds-badge-merah { background: #fee2e2; color: #991b1b; }
        .kds-badge-hijau { background: #dcfce7; color: #166534; }

        /* Kolom papan: tinggi tetap, isi bergulir sendiri */
        .kds-kolom {
            max-height: 66vh;
            overflow-y: auto;
            padding: .75rem;
            min-width: 0;
        }
        .kds-kolom::-webkit-scrollbar { width: 8px; }
        .kds-kolom::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 4px; }

        .kds-kosong {
            text-align: center;
            color: #9ca3af;
            font-size: .85rem;
            padding: 2.5rem 1rem;
        }
        .kds-kosong i { display: block; font-size: 1.5rem; margin-bottom: .4rem; color: #d1d5db; }

        /* Tabel */
        .kds-tabel { width: 100%; border-collapse: collapse; font-size: .85rem; }
        .kds-tabel th {
            text-align: left;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: var(--kds-teks-lemah);
            padding: .6rem .75rem;
            border-bottom: 1px solid var(--kds-garis);
            background: #fafafa;
            white-space: nowrap;
        }
        .kds-tabel td {
            padding: .6rem .75rem;
            border-bottom: 1px solid var(--kds-garis-halus);
            vertical-align: top;
        }
        .kds-tabel tbody tr:hover { background: #fafafa; }
        .kds-tabel .kanan { text-align: right; }
        .kds-tabel .tengah { text-align: center; }
        .kds-tabel tfoot td {
            border-top: 2px solid var(--kds-garis);
            border-bottom: none;
            font-weight: 700;
        }

        /* Mode Layar Besar: skala naik untuk monitor dapur */
        body.kds-besar .kds-nomor-kamar { font-size: 1.9rem; }
        body.kds-besar .kds-item { font-size: 1.2rem; }
        body.kds-besar .kds-tamu { font-size: 1rem; }
        body.kds-besar .kds-kode { font-size: .8rem; }
        body.kds-besar .kds-waktu { font-size: .85rem; }
        body.kds-besar .kds-jumlah { font-size: .9rem; min-width: 2.2rem; }
        body.kds-besar .kds-btn { font-size: .95rem; padding: .55rem .9rem; }
        body.kds-besar .kds-catatan { font-size: .95rem; }
        body.kds-besar .kds-kolom { max-height: 72vh; }

        @media (max-width: 640px) {
            .kds-kolom { max-height: none; }
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">

    {{-- Header: aksen tipis, bukan bilah penuh warna seperti HMS adalah pilihan sadar
         agar layar dapur tidak menyilaukan saat dinyalakan seharian --}}
    <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
        <div class="px-4 lg:px-6 py-3 flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-rose-800 to-red-700 flex items-center justify-center flex-shrink-0">
                    <span class="text-white font-bold text-sm">KDS</span>
                </div>
                <div>
                    <h1 class="text-base font-bold text-gray-800 leading-tight">Dapur &mdash; D'Hotels</h1>
                    <p class="text-xs text-gray-500">Kitchen Display System</p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @yield('aksi-header')
            </div>
        </div>
    </header>

    <main class="flex-1 px-4 lg:px-6 py-4 min-w-0">
        @if (session('success'))
            <div class="mb-3 bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg px-4 py-2.5">
                <i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-3 bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg px-4 py-2.5">
                <i class="fas fa-exclamation-circle mr-1.5"></i>{{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="px-4 lg:px-6 py-3 border-t border-gray-200 bg-white">
        <p class="text-xs text-gray-400">
            <i class="fas fa-arrows-rotate mr-1"></i>
            Data diambil dari Hotel Management System melalui REST API.
        </p>
    </footer>

    @stack('scripts')
</body>

</html>
