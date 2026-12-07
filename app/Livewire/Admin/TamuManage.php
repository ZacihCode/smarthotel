<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Tamu;
use App\Models\Kamar;
use App\Models\Reservasi;
use Carbon\Carbon;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class TamuManage extends Component
{
    use WithPagination;

    public $tamuId;
    public $nama, $nik, $no_hp, $email, $alamat, $jenis_identitas = 'KTP', $catatan;
    public $search = '';
    public $editMode = false;
    public $showModal = false;
    public $confirmingDelete = false;
    public $tamuIdToDelete;

    // Modal reservasi cepat
    public $showReservasi = false;
    public $resTamuId;
    public $resKamarId;
    public $resCheckIn;
    public $resCheckOut;
    public $resTotal = 0;

    protected function rules()
    {
        return [
            'nama'            => 'required|string|max:255',
            'nik'             => 'nullable|string|max:20|unique:tamus,nik' . ($this->tamuId ? ',' . $this->tamuId : ''),
            'no_hp'           => 'nullable|string|max:25',
            'email'           => 'nullable|email|max:255',
            'alamat'          => 'nullable|string',
            'jenis_identitas' => 'required|string|max:20',
            'catatan'         => 'nullable|string',
        ];
    }

    protected $messages = [
        'nik.unique' => 'NIK ini sudah terdaftar untuk tamu lain.',
        'nama.required' => 'Nama tamu wajib diisi.',
    ];

    public function resetForm()
    {
        $this->reset(['tamuId', 'nama', 'nik', 'no_hp', 'email', 'alamat', 'catatan', 'editMode']);
        $this->jenis_identitas = 'KTP';
        $this->resetValidation();
    }

    public function tambah()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        $data = [
            'nama'            => $this->nama,
            'nik'             => $this->nik ?: null,
            'no_hp'           => $this->no_hp ?: null,
            'email'           => $this->email ?: null,
            'alamat'          => $this->alamat,
            'jenis_identitas' => $this->jenis_identitas,
            'catatan'         => $this->catatan,
        ];

        if ($this->editMode) {
            Tamu::findOrFail($this->tamuId)->update($data);
            $pesan = 'Data tamu berhasil diperbarui.';
        } else {
            Tamu::create($data);
            $pesan = 'Tamu baru berhasil didaftarkan.';
        }

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', $pesan);
    }

    public function edit($id)
    {
        $t = Tamu::findOrFail($id);

        $this->tamuId          = $t->id;
        $this->nama            = $t->nama;
        $this->nik             = $t->nik;
        $this->no_hp           = $t->no_hp;
        $this->email           = $t->email;
        $this->alamat          = $t->alamat;
        $this->jenis_identitas = $t->jenis_identitas ?: 'KTP';
        $this->catatan         = $t->catatan;
        $this->editMode        = true;
        $this->showModal       = true;
    }

    // ---------- Reservasi cepat untuk tamu ini ----------

    public function bukaReservasi($tamuId)
    {
        $this->reset(['resTamuId', 'resKamarId', 'resCheckIn', 'resCheckOut', 'resTotal']);
        $this->resetValidation();

        $this->resTamuId  = $tamuId;
        $this->resCheckIn = now()->toDateString();
        $this->resCheckOut = now()->addDay()->toDateString();
        $this->showReservasi = true;
    }

    public function updatedResKamarId()
    {
        $this->hitungTotal();
    }

    public function updatedResCheckIn()
    {
        $this->hitungTotal();
    }

    public function updatedResCheckOut()
    {
        $this->hitungTotal();
    }

    private function hitungTotal()
    {
        $kamar = $this->resKamarId ? Kamar::find($this->resKamarId) : null;

        if (! $kamar || ! $this->resCheckIn || ! $this->resCheckOut) {
            $this->resTotal = 0;
            return;
        }

        $hari = (strtotime($this->resCheckOut) - strtotime($this->resCheckIn)) / 86400;
        $this->resTotal = $hari > 0 ? (int) ($hari * $kamar->harga) : 0;
    }

    public function simpanReservasi()
    {
        $this->validate([
            'resTamuId'   => 'required|exists:tamus,id',
            'resKamarId'  => 'required|exists:kamars,id',
            'resCheckIn'  => 'required|date',
            'resCheckOut' => 'required|date|after:resCheckIn',
        ]);

        $kamar = Kamar::findOrFail($this->resKamarId);

        Reservasi::create([
            'tamu_id'     => $this->resTamuId,
            'kamar_id'    => $kamar->id,
            'check_in'    => $this->resCheckIn,
            'check_out'   => $this->resCheckOut,
            'total_harga' => $this->resTotal,
            'status'      => 'menunggu',
        ]);

        $this->showReservasi = false;
        $this->reset(['resTamuId', 'resKamarId', 'resCheckIn', 'resCheckOut', 'resTotal']);

        session()->flash('success', 'Reservasi berhasil dibuat dengan status Menunggu.');
    }

    public function confirmDelete($id)
    {
        $this->tamuIdToDelete = $id;
        $this->confirmingDelete = true;
    }

    public function deleteConfirmed()
    {
        $tamu = Tamu::withCount('reservasis')->findOrFail($this->tamuIdToDelete);

        // Tamu yang punya riwayat reservasi tidak boleh dihapus, cukup diedit
        if ($tamu->reservasis_count > 0) {
            $this->confirmingDelete = false;
            session()->flash('error', 'Tamu ini memiliki ' . $tamu->reservasis_count
                . ' riwayat reservasi sehingga tidak bisa dihapus.');
            return;
        }

        $tamu->delete();
        $this->confirmingDelete = false;
        session()->flash('success', 'Data tamu berhasil dihapus.');
    }

    public function render()
    {
        $tamus = Tamu::with(['reservasiAktif.kamar'])
            ->when($this->search, function ($q) {
                $q->where(function ($qq) {
                    $qq->where('nama', 'like', '%' . $this->search . '%')
                       ->orWhere('nik', 'like', '%' . $this->search . '%')
                       ->orWhere('no_hp', 'like', '%' . $this->search . '%')
                       ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('nama')
            ->paginate(10);

        $kamars = Kamar::orderBy('nama_kamar')->get();

        return view('livewire.admin.tamu-manage', compact('tamus', 'kamars'));
    }
}
