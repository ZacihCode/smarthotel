@extends('kds.layout')

@section('title', 'Papan Dapur')

@section('aksi-header')
    <span id="indikator" class="kds-badge kds-badge-hijau">
        <i class="fas fa-circle" style="font-size:.4rem"></i> Terhubung
    </span>

    {{-- Strip angka: hanya antrian yang menuntut tindakan yang diberi warna --}}
    <div class="flex items-center gap-1.5 kds-num">
        <span class="kds-badge kds-badge-kuning" title="Menunggu diproses">
            <i class="fas fa-hourglass-half"></i> <span id="badge-pending">{{ $statistik['pending'] ?? 0 }}</span>
        </span>
        <span class="kds-badge kds-badge-merah" title="Sedang diproses">
            <i class="fas fa-fire"></i> <span id="badge-preparing">{{ $statistik['preparing'] ?? 0 }}</span>
        </span>
        <span class="kds-badge kds-badge-hijau" title="Siap diantar">
            <i class="fas fa-check"></i> <span id="badge-ready">{{ $statistik['ready'] ?? 0 }}</span>
        </span>
    </div>

    <button id="btn-suara" class="kds-btn kds-btn-netral" title="Aktifkan suara notifikasi">
        <i class="fas fa-volume-xmark"></i> <span class="hidden sm:inline">Suara</span>
    </button>
    <button id="btn-besar" class="kds-btn kds-btn-netral" title="Perbesar tampilan untuk layar dapur">
        <i class="fas fa-expand"></i> <span class="hidden sm:inline">Layar Besar</span>
    </button>
    <a href="{{ route('kds.riwayat') }}" class="kds-btn kds-btn-utama">
        <i class="fas fa-clock-rotate-left"></i> Riwayat
    </a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    {{-- Kolom 1: Pesanan baru --}}
    <section class="kds-panel flex flex-col">
        <div class="kds-panel-head">
            <span class="kds-panel-title">
                <i class="fas fa-bell text-amber-600"></i> Pesanan Baru
            </span>
            <span class="kds-badge kds-badge-kuning kds-num" id="jumlah-pending">{{ count($baru) }}</span>
        </div>
        <div class="kds-kolom flex-1" id="kolom-pending"></div>
    </section>

    {{-- Kolom 2: Sedang diproses --}}
    <section class="kds-panel flex flex-col">
        <div class="kds-panel-head">
            <span class="kds-panel-title">
                <i class="fas fa-fire" style="color:#b91c1c"></i> Sedang Diproses
            </span>
            <span class="kds-badge kds-badge-merah kds-num" id="jumlah-preparing">{{ count($diproses) }}</span>
        </div>
        <div class="kds-kolom flex-1" id="kolom-preparing"></div>
    </section>

    {{-- Kolom 3: Siap diantar --}}
    <section class="kds-panel flex flex-col">
        <div class="kds-panel-head">
            <span class="kds-panel-title">
                <i class="fas fa-circle-check text-green-700"></i> Siap Diantar
            </span>
            <span class="kds-badge kds-badge-hijau kds-num" id="jumlah-ready">{{ count($siap) }}</span>
        </div>
        <div class="kds-kolom flex-1" id="kolom-ready"></div>
    </section>
</div>

<p class="text-xs text-gray-400 mt-3 mb-0">
    <i class="fas fa-arrows-rotate mr-1"></i>
    Kolom diperbarui otomatis setiap <span id="interval-detik">15</span> detik tanpa memuat ulang halaman.
    Terakhir diperbarui <span id="waktu-update" class="kds-num">-</span>
</p>
@endsection

@push('scripts')
<script>
(function () {
    const INTERVAL = 15000;
    const URL_JSON = "{{ route('kds.papan.json') }}";
    const URL_STATUS = "{{ route('kds.status', 0) }}".replace('/0/', '/');
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    let jumlahPendingTerakhir = {{ count($baru) }};
    let suaraAktif = false;

    /* ---------- Notifikasi suara ---------- */
    function bunyiNotifikasi() {
        if (!suaraAktif) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            [880, 1180].forEach(function (freq, i) {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.frequency.value = freq;
                osc.type = 'sine';
                const t = ctx.currentTime + i * 0.18;
                gain.gain.setValueAtTime(0.0001, t);
                gain.gain.exponentialRampToValueAtTime(0.32, t + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.16);
                osc.start(t);
                osc.stop(t + 0.18);
            });
        } catch (e) {
            console.warn('Audio tidak tersedia', e);
        }
    }

    const btnSuara = document.getElementById('btn-suara');
    btnSuara.addEventListener('click', function () {
        suaraAktif = !suaraAktif;
        btnSuara.innerHTML = suaraAktif
            ? '<i class="fas fa-volume-high"></i> <span class="hidden sm:inline">Suara Aktif</span>'
            : '<i class="fas fa-volume-xmark"></i> <span class="hidden sm:inline">Suara</span>';
        btnSuara.classList.toggle('kds-btn-hijau', suaraAktif);
        btnSuara.classList.toggle('kds-btn-netral', !suaraAktif);
        if (suaraAktif) bunyiNotifikasi();
    });

    /* ---------- Mode layar besar ---------- */
    const btnBesar = document.getElementById('btn-besar');
    const besarAktif = localStorage.getItem('kds-besar') === '1';
    if (besarAktif) document.body.classList.add('kds-besar');
    btnBesar.innerHTML = besarAktif
        ? '<i class="fas fa-compress"></i> <span class="hidden sm:inline">Normal</span>'
        : '<i class="fas fa-expand"></i> <span class="hidden sm:inline">Layar Besar</span>';

    btnBesar.addEventListener('click', function () {
        const nyala = document.body.classList.toggle('kds-besar');
        localStorage.setItem('kds-besar', nyala ? '1' : '0');
        btnBesar.innerHTML = nyala
            ? '<i class="fas fa-compress"></i> <span class="hidden sm:inline">Normal</span>'
            : '<i class="fas fa-expand"></i> <span class="hidden sm:inline">Layar Besar</span>';
    });

    /* ---------- Utilitas ---------- */
    // Semua teks dari API wajib lewat esc() sebelum masuk innerHTML.
    // Angka (id, jumlah) dikonversi Number() sehingga tidak bisa menyisipkan tag.
    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function waktuRelatif(iso) {
        if (!iso) return '-';
        const detik = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
        if (detik < 60) return 'baru saja';
        const menit = Math.floor(detik / 60);
        if (menit < 60) return menit + ' menit lalu';
        const jam = Math.floor(menit / 60);
        return jam + ' jam lalu';
    }

    /* ---------- Kartu pesanan ---------- */
    function kartu(p) {
        const items = (p.items || []).map(function (it) {
            return '<li class="kds-item"><span class="kds-jumlah">' + Number(it.jumlah) + 'x</span>'
                 + esc(it.menu) + '</li>';
        }).join('');

        const catatan = p.catatan
            ? '<div class="kds-catatan"><i class="fas fa-comment-dots mr-1"></i>' + esc(p.catatan) + '</div>'
            : '';

        let tombol = '';
        if (p.status === 'pending') {
            tombol = '<button class="kds-btn kds-btn-kuning" data-aksi="' + Number(p.id) + '" data-status="preparing">'
                   + '<i class="fas fa-fire"></i> Proses</button>';
        } else if (p.status === 'preparing') {
            tombol = '<button class="kds-btn kds-btn-hijau" data-aksi="' + Number(p.id) + '" data-status="ready">'
                   + '<i class="fas fa-check"></i> Siap</button>';
        } else if (p.status === 'ready') {
            tombol = '<button class="kds-btn kds-btn-utama" data-aksi="' + Number(p.id) + '" data-status="delivered">'
                   + '<i class="fas fa-paper-plane"></i> Antar</button>';
        }

        return ''
        + '<article class="kds-kartu" data-status="' + esc(p.status) + '">'
        +   '<div class="flex items-start justify-between gap-2">'
        +     '<div class="min-w-0">'
        +       '<div class="kds-nomor-kamar">' + (p.nomor_kamar ? esc(p.nomor_kamar) : '&mdash;') + '</div>'
        +       '<div class="kds-tamu">' + esc(p.nama_tamu) + '</div>'
        +     '</div>'
        +     '<span class="kds-kode">' + esc(p.kode) + '</span>'
        +   '</div>'
        +   '<ul class="list-none mt-2 mb-2 p-0">' + items + '</ul>'
        +   catatan
        +   '<div class="flex items-center justify-between gap-2 mt-2">'
        +     '<span class="kds-waktu"><i class="far fa-clock mr-1"></i>'
        +       '<span class="waktu" data-waktu="' + esc(p.waktu_pesan) + '">' + waktuRelatif(p.waktu_pesan) + '</span>'
        +     '</span>'
        +     '<div class="flex items-center gap-1.5">' + tombol
        +       '<a href="/pesanan/' + Number(p.id) + '" class="kds-btn kds-btn-netral" title="Detail">'
        +         '<i class="fas fa-eye"></i></a>'
        +     '</div>'
        +   '</div>'
        + '</article>';
    }

    const KOSONG = '<div class="kds-kosong"><i class="fas fa-inbox"></i>Tidak ada pesanan</div>';

    function isiKolom(id, data) {
        const el = document.getElementById('kolom-' + id);
        el.innerHTML = data.length ? data.map(kartu).join('') : KOSONG;
    }

    /* ---------- Ambil data terbaru ---------- */
    async function perbarui() {
        try {
            const res = await fetch(URL_JSON, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const d = await res.json();

            isiKolom('pending', d.baru || []);
            isiKolom('preparing', d.diproses || []);
            isiKolom('ready', d.siap || []);

            const nPending = (d.baru || []).length;
            document.getElementById('jumlah-pending').textContent = nPending;
            document.getElementById('jumlah-preparing').textContent = (d.diproses || []).length;
            document.getElementById('jumlah-ready').textContent = (d.siap || []).length;

            const st = d.statistik || {};
            document.getElementById('badge-pending').textContent = st.pending ?? 0;
            document.getElementById('badge-preparing').textContent = st.preparing ?? 0;
            document.getElementById('badge-ready').textContent = st.ready ?? 0;

            if (nPending > jumlahPendingTerakhir) bunyiNotifikasi();
            jumlahPendingTerakhir = nPending;

            document.getElementById('waktu-update').textContent =
                d.waktu_server || new Date().toLocaleTimeString('id-ID');

            const ind = document.getElementById('indikator');
            ind.className = 'kds-badge ' + (d.terhubung ? 'kds-badge-hijau' : 'kds-badge-merah');
            ind.innerHTML = d.terhubung
                ? '<i class="fas fa-circle" style="font-size:.4rem"></i> Terhubung'
                : '<i class="fas fa-triangle-exclamation"></i> HMS Tidak Terjangkau';
        } catch (e) {
            const ind = document.getElementById('indikator');
            ind.className = 'kds-badge kds-badge-merah';
            ind.innerHTML = '<i class="fas fa-triangle-exclamation"></i> Koneksi Gagal';
        }
    }

    /* ---------- Ubah status ---------- */
    document.addEventListener('click', async function (ev) {
        const btn = ev.target.closest('[data-aksi]');
        if (!btn) return;

        btn.disabled = true;
        try {
            const res = await fetch(URL_STATUS + btn.dataset.aksi + '/status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({ _method: 'PATCH', status: btn.dataset.status })
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            await perbarui();
        } catch (e) {
            alert('Gagal mengubah status. Periksa koneksi ke HMS.');
            await perbarui();
        }
    });

    /* ---------- Label waktu ---------- */
    setInterval(function () {
        document.querySelectorAll('.waktu').forEach(function (el) {
            el.textContent = waktuRelatif(el.dataset.waktu);
        });
    }, 20000);

    perbarui();
    setInterval(perbarui, INTERVAL);
})();
</script>
@endpush
