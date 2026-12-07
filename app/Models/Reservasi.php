<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Reservasi extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tamu_id',
        'kamar_id',
        'check_in',
        'check_out',
        'total_harga',
        'status',
        'waktu_check_in',
        'waktu_check_out',
        'total_pesanan',
        'total_tagihan',
    ];

    public const STATUS = [
        'menunggu'  => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak'   => 'Ditolak',
        'check_in'  => 'Sedang Menginap',
        'check_out' => 'Selesai',
    ];

    public function kamar()
    {
        return $this->belongsTo(Kamar::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Tamu yang menempati kamar. Bisa ada tanpa akun login (walk-in). */
    public function tamu()
    {
        return $this->belongsTo(Tamu::class);
    }

    public function pesanans()
    {
        return $this->hasMany(Pesanan::class);
    }

    /**
     * Hitung ulang tagihan tamu: biaya kamar ditambah seluruh
     * pesanan makanan yang terhubung ke reservasi ini.
     */
    public function hitungTagihan(): self
    {
        $this->total_pesanan = (int) $this->pesanans()->sum('total_harga');
        $this->total_tagihan = (int) $this->total_harga + $this->total_pesanan;
        $this->save();

        return $this;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function namaTamu(): string
    {
        return $this->tamu->nama ?? $this->user->name ?? '-';
    }
}
