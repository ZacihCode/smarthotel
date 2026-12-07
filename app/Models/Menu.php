<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_menu', 'kategori', 'deskripsi', 'harga', 'foto', 'tersedia',
    ];

    protected $casts = [
        'tersedia' => 'boolean',
        'harga'    => 'integer',
    ];

    public function details()
    {
        return $this->hasMany(PesananDetail::class);
    }
}
