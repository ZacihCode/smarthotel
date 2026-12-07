<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Kamar;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class QrKamar extends Component
{
    public $kamarId = null;

    public function pilih($id)
    {
        $this->kamarId = $id;
    }

    /** Buat ulang token QR jika kamar belum punya atau tokennya rusak */
    public function buatToken($id)
    {
        $kamar = Kamar::findOrFail($id);
        $kamar->update(['qr_token' => Kamar::buatQrToken()]);

        session()->flash('success', 'Token QR ' . $kamar->nama_kamar . ' berhasil dibuat ulang.');
    }

    public function render()
    {
        $kamars = Kamar::orderBy('nama_kamar')->get();
        $kamarTerpilih = $this->kamarId ? Kamar::find($this->kamarId) : null;

        return view('livewire.admin.qr-kamar', compact('kamars', 'kamarTerpilih'));
    }
}
