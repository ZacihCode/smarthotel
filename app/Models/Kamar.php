<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Kamar extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_kamar',
        'nomor_kamar',
        'tipe',
        'harga',
        'jumlah_bed',
        'deskripsi',
        'foto',
        'qr_token',
        'status',
    ];

    public const STATUS = [
        'available'   => 'Tersedia',
        'occupied'    => 'Terisi',
        'maintenance' => 'Perbaikan',
    ];

    public function reservasis()
    {
        return $this->hasMany(Reservasi::class);
    }

    public function pesanans()
    {
        return $this->hasMany(Pesanan::class);
    }

    /** Reservasi yang sedang aktif, yaitu tamu yang sedang menginap */
    public function reservasiAktif()
    {
        return $this->hasOne(Reservasi::class)
            ->where('status', 'check_in')
            ->latestOfMany();
    }

    public function tamu()
    {
        return $this->hasOneThrough(
            Tamu::class,
            Reservasi::class,
            'kamar_id',
            'id',
            'id',
            'tamu_id'
        )->where('reservasis.status', 'check_in');
    }

    /** Token QR unik per kamar, dipakai halaman pemesanan tamu */
    public static function buatQrToken(): string
    {
        do {
            $token = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(16));
        } while (static::where('qr_token', $token)->exists());

        return $token;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
