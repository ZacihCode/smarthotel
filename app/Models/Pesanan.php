<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pesanan extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_pesanan', 'kamar_id', 'reservasi_id', 'nama_tamu',
        'total_harga', 'status', 'catatan',
    ];

    public const STATUS = [
        'pending'   => 'Menunggu',
        'preparing' => 'Diproses',
        'ready'     => 'Siap',
        'delivered' => 'Selesai',
    ];

    protected $casts = [
        'total_harga' => 'integer',
    ];

    public function kamar()
    {
        return $this->belongsTo(Kamar::class);
    }

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class);
    }

    public function details()
    {
        return $this->hasMany(PesananDetail::class);
    }

    /** Buat kode pesanan: PSN-20261130-0001 */
    public static function buatKode(): string
    {
        $tanggal = now()->format('Ymd');
        $urut = static::whereDate('created_at', today())->count() + 1;

        return sprintf('PSN-%s-%04d', $tanggal, $urut);
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
