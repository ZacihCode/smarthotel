<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Reservasi;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class ReservasiManage extends Component
{
    use WithPagination;

    public $reservasiId;
    public $status;
    public $search = '';
    public $filterStatus = '';

    public $confirmingDelete = false;
    public $reservasiIdToDelete;

    public $showEditModal = false;

    protected $rules = [
        'status' => 'required|in:menunggu,disetujui,ditolak,check_in,check_out',
    ];

    public function edit($id)
    {
        $reservasi = Reservasi::findOrFail($id);

        $this->reservasiId = $id;
        $this->status = $reservasi->status;

        $this->showEditModal = true;
    }

    public function updateStatus()
    {
        $this->validate();

        $reservasi = Reservasi::findOrFail($this->reservasiId);

        if ($this->status === 'check_in') {
            $this->checkIn($reservasi->id);
            $this->showEditModal = false;
            return;
        }

        if ($this->status === 'check_out') {
            $this->checkOut($reservasi->id);
            $this->showEditModal = false;
            return;
        }

        $reservasi->update(['status' => $this->status]);

        // Reservasi yang ditolak atau dikembalikan ke antrean membebaskan kamar
        if (in_array($this->status, ['ditolak', 'menunggu']) && $reservasi->kamar) {
            $reservasi->kamar->update(['status' => 'available']);
        }

        $this->showEditModal = false;
        session()->flash('success', 'Status reservasi telah diperbarui.');
    }

    /** Check-in: kamar menjadi occupied dan tamu dikaitkan ke kamar */
    public function checkIn($id)
    {
        $reservasi = Reservasi::with('kamar')->findOrFail($id);

        if ($reservasi->status === 'check_in') {
            session()->flash('error', 'Reservasi ini sudah check-in.');
            return;
        }

        if ($reservasi->kamar->status === 'occupied') {
            session()->flash('error', 'Kamar ' . $reservasi->kamar->nama_kamar . ' sedang terisi.');
            return;
        }

        $reservasi->update([
            'status'         => 'check_in',
            'waktu_check_in' => now(),
        ]);

        $reservasi->kamar->update(['status' => 'occupied']);
        $reservasi->hitungTagihan();

        session()->flash('success', 'Check-in ' . $reservasi->namaTamu()
            . ' berhasil. Kamar ' . $reservasi->kamar->nama_kamar . ' sekarang terisi.');
    }

    /** Check-out: tagihan final digabung, kamar kembali tersedia */
    public function checkOut($id)
    {
        $reservasi = Reservasi::with('kamar')->findOrFail($id);

        if ($reservasi->status !== 'check_in') {
            session()->flash('error', 'Hanya reservasi yang sedang menginap bisa check-out.');
            return;
        }

        $reservasi->hitungTagihan();
        $reservasi->update([
            'status'          => 'check_out',
            'waktu_check_out' => now(),
        ]);

        $reservasi->kamar->update(['status' => 'available']);

        session()->flash('success', 'Check-out selesai. Total tagihan Rp'
            . number_format($reservasi->total_tagihan, 0, ',', '.'));
    }

    public function confirmDelete($id)
    {
        $this->reservasiIdToDelete = $id;
        $this->confirmingDelete = true;
    }

    public function delete()
    {
        $reservasi = Reservasi::with('kamar')->findOrFail($this->reservasiIdToDelete);

        // Kamar ikut dibebaskan kalau reservasi yang dihapus sedang aktif
        if ($reservasi->status === 'check_in' && $reservasi->kamar) {
            $reservasi->kamar->update(['status' => 'available']);
        }

        $reservasi->delete();

        $this->confirmingDelete = false;
        session()->flash('success', 'Reservasi berhasil dihapus.');
    }

    public function render()
    {
        $reservasis = Reservasi::with(['user', 'kamar'])
            ->whereHas('user', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterStatus != '', function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('livewire.admin.reservasi-manage', compact('reservasis'));
    }
}
