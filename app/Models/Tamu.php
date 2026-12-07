<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tamu extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama', 'nik', 'no_hp', 'email', 'alamat', 'jenis_identitas', 'catatan',
    ];

    public function reservasis()
    {
        return $this->hasMany(Reservasi::class);
    }

    /** Reservasi yang sedang berjalan untuk tamu ini */
    public function reservasiAktif()
    {
        return $this->hasOne(Reservasi::class)->where('status', 'check_in')->latestOfMany();
    }

    public function totalMenginap(): int
    {
        return $this->reservasis()->whereIn('status', ['check_in', 'check_out'])->count();
    }
}
