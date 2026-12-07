<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tamu;

class TamuSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Budi Santoso',   '1671012001900001', '081271234567', 'budi@gmail.com',   'Jl. Merdeka No. 12, Palembang'],
            ['Siti Aminah',    '1671014502920002', '081372345678', 'siti@gmail.com',   'Jl. Sudirman No. 45, Palembang'],
            ['Rizky Pratama',  '1671021108880003', '085273456789', 'rizky@gmail.com',  'Jl. Kapten A. Rivai No. 8, Palembang'],
            ['Dhias Habibi',   '1671032207000004', '082174567890', 'dhias@gmail.com',  'Jl. Demang Lebar Daun, Palembang'],
            ['Nurul Hidayah',  null,               '089675678901', null,               'Jl. Basuki Rahmat, Palembang'],
        ];

        foreach ($daftar as [$nama, $nik, $hp, $email, $alamat]) {
            Tamu::firstOrCreate(
                ['nama' => $nama],
                [
                    'nik'             => $nik,
                    'no_hp'           => $hp,
                    'email'           => $email,
                    'alamat'          => $alamat,
                    'jenis_identitas' => 'KTP',
                ]
            );
        }

        $this->command->info('Tamu: ' . Tamu::count() . ' orang.');
    }
}
