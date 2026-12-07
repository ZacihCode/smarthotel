<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;
use App\Models\Kamar;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Nasi Goreng Kampung', 'Makanan', 35000, 'Nasi goreng dengan telur, ayam, dan kerupuk'],
            ['Nasi Ayam Bakar',     'Makanan', 45000, 'Ayam bakar bumbu kecap dengan lalapan'],
            ['Mie Goreng Spesial',  'Makanan', 30000, 'Mie goreng dengan sayuran dan telur'],
            ['Sate Ayam',           'Makanan', 40000, 'Sepuluh tusuk sate dengan saus kacang'],
            ['Sup Buntut',          'Makanan', 55000, 'Sup buntut sapi kuah bening'],
            ['Kentang Goreng',      'Snack',   25000, 'Kentang goreng dengan saus tomat'],
            ['Pisang Goreng Keju',  'Snack',   22000, 'Pisang goreng taburan keju'],
            ['Es Teh Manis',        'Minuman', 10000, 'Teh manis dingin'],
            ['Jus Alpukat',         'Minuman', 20000, 'Alpukat segar dengan susu kental manis'],
            ['Kopi Susu',           'Minuman', 18000, 'Kopi hitam dengan susu segar'],
            ['Air Mineral',         'Minuman',  8000, 'Botol 600 ml'],
            ['Puding Cokelat',      'Dessert', 15000, 'Puding cokelat lembut dengan fla'],
        ];

        foreach ($daftar as [$nama, $kategori, $harga, $deskripsi]) {
            Menu::firstOrCreate(
                ['nama_menu' => $nama],
                [
                    'kategori'  => $kategori,
                    'harga'     => $harga,
                    'deskripsi' => $deskripsi,
                    'tersedia'  => true,
                ]
            );
        }

        // Lengkapi nomor kamar dan qr_token untuk kamar yang belum punya
        foreach (Kamar::all() as $index => $kamar) {
            if (! $kamar->qr_token) {
                $kamar->qr_token = Kamar::buatQrToken();
            }
            if (! $kamar->nomor_kamar) {
                $kamar->nomor_kamar = (string) (101 + $index);
            }
            $kamar->save();
        }

        $this->command->info('Menu: ' . Menu::count() . ' item. Kamar dengan QR token: ' . Kamar::whereNotNull('qr_token')->count());
    }
}
