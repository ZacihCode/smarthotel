<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PesananDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'pesanan_id', 'menu_id', 'nama_menu', 'harga', 'jumlah', 'subtotal',
    ];

    protected $casts = [
        'harga'    => 'integer',
        'jumlah'   => 'integer',
        'subtotal' => 'integer',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
