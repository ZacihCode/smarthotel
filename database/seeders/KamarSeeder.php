<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Kamar;

class KamarSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Deluxe 101', '101', 'Deluxe',    450000, 2, 'Kamar deluxe dengan pemandangan taman'],
            ['Deluxe 102', '102', 'Deluxe',    450000, 2, 'Kamar deluxe dengan pemandangan kolam'],
            ['Superior 201', '201', 'Superior', 350000, 2, 'Kamar superior dengan balkon kecil'],
            ['Superior 202', '202', 'Superior', 350000, 2, 'Kamar superior dekat lift'],
            ['Suite 301', '301', 'Suite',      750000, 2, 'Suite dengan ruang tamu terpisah'],
        ];

        foreach ($daftar as [$nama, $nomor, $tipe, $harga, $bed, $deskripsi]) {
            Kamar::firstOrCreate(
                ['nama_kamar' => $nama],
                [
                    'nomor_kamar' => $nomor,
                    'tipe'        => $tipe,
                    'harga'       => $harga,
                    'jumlah_bed'  => $bed,
                    'deskripsi'   => $deskripsi,
                    'status'      => 'available',
                    'qr_token'    => Kamar::buatQrToken(),
                ]
            );
        }

        // Pastikan semua kamar punya token QR
        foreach (Kamar::whereNull('qr_token')->get() as $k) {
            $k->qr_token = Kamar::buatQrToken();
            $k->save();
        }

        $this->command->info('Kamar: ' . Kamar::count() . ' unit, semua punya qr_token.');
    }
}
