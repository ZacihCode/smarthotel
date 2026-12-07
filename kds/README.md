# Kitchen Display System (KDS) — Smart Hotel

Aplikasi layar dapur untuk menerima dan memproses pesanan makanan dari
Hotel Management System (HMS).

## Posisi dalam arsitektur

KDS adalah **API Consumer**. Aplikasi ini **tidak memiliki database** dan
**tidak mengakses tabel HMS secara langsung**. Seluruh data diperoleh dari
REST API HMS melalui `App\Services\HmsApiClient`.

```
HMS (API Provider)  ──HTTP JSON + X-API-KEY──►  KDS (API Consumer)
   port 8003                                      port 8002
   punya database                                 tanpa database
```

Pola integrasi ini mengikuti Project Charter: *"Kitchen Display System tidak
mengakses database secara langsung."*

## Fitur

- Papan dapur tiga kolom: Pesanan Baru, Sedang Diproses, Siap Diantar
- Pembaruan otomatis setiap 15 detik **tanpa memuat ulang halaman**
- Notifikasi suara saat pesanan baru masuk
- Mode Layar Besar untuk monitor dapur
- Indikator koneksi ke HMS
- Detail pesanan dengan nomor kamar dan nama tamu
- Riwayat pesanan yang sudah siap atau selesai

## Kebutuhan

- PHP 8.3 atau lebih baru
- Composer
- HMS berjalan dan dapat diakses

> KDS menggunakan Laravel 13, sedangkan HMS pada repository ini menggunakan
> Laravel 10. Perbedaan versi bukan masalah karena kedua aplikasi hanya
> berkomunikasi melalui REST API, bukan melalui pemanggilan kode.

## Instalasi

Jalankan dari dalam folder `kds/`, bukan dari root repository.

```bash
cd kds
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env`:

```env
HMS_URL=http://127.0.0.1:8003
HMS_API_KEY=<samakan dengan SMART_HOTEL_API_KEY di .env HMS>
```

## Menjalankan

HMS harus berjalan lebih dulu.

```bash
# Terminal 1 — HMS (dari root repository)
php artisan serve --host=127.0.0.1 --port=8003

# Terminal 2 — KDS (dari folder kds/)
php artisan serve --host=127.0.0.1 --port=8002
```

Buka http://127.0.0.1:8002

## Halaman

| Halaman | Alamat |
|---|---|
| Papan dapur | `/` |
| Detail pesanan | `/pesanan/{id}` |
| Riwayat | `/riwayat` |
| Data papan (JSON) | `/papan-json` |

## Endpoint HMS yang dipakai

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/pesanan?status=pending` | Kolom Pesanan Baru |
| GET | `/api/pesanan?status=preparing` | Kolom Sedang Diproses |
| GET | `/api/pesanan?status=ready` | Kolom Siap Diantar |
| GET | `/api/pesanan/{id}` | Halaman detail |
| GET | `/api/pesanan-riwayat` | Halaman riwayat |
| GET | `/api/statistik` | Angka ringkas di header |
| PATCH | `/api/pesanan/{id}/status` | Tombol Proses / Siap / Antar |

Semua permintaan menyertakan header `X-API-KEY` dan `X-SUMBER-APP: KDS`.
Header terakhir dicatat pada tabel `api_logs` di HMS sebagai bukti
pertukaran data.

## Catatan implementasi

Struktur JSON antara HMS dan KDS sempat berbeda penamaan. HMS mengirim
`kode_pesanan`, `kamar.nomor_kamar`, `total_harga`, `waktu_pesanan`, dan
`detail[].nama_menu`, sedangkan view KDS membaca `kode`, `nomor_kamar`,
`total`, `waktu_pesan`, dan `items[].menu`.

Penyelesaiannya tanpa mengubah HMS: ditambahkan method `normalisasi()`
pada `HmsApiClient` yang memetakan kedua struktur. Dengan cara ini kontrak
API HMS tetap utuh dan tampilan KDS tidak perlu disesuaikan ulang.

## Jika HMS tidak terjangkau

KDS tetap terbuka dan menampilkan indikator **"HMS Tidak Terjangkau"**.
Kolom pesanan menjadi kosong sampai HMS kembali aktif, lalu data pulih
sendiri pada pembaruan berikutnya.
