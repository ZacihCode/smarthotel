<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Reservasi;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class TagihanManage extends Component
{
    use WithPagination;

    public $search = '';
    public $filterStatus = '';
    public $detailId = null;
    public $showDetail = false;

    public function lihatDetail($id)
    {
        $this->detailId = $id;
        $this->showDetail = true;
    }

    public function tutupDetail()
    {
        $this->showDetail = false;
        $this->detailId = null;
    }

    /** Hitung ulang tagihan: biaya kamar + total pesanan makanan */
    public function hitungUlang($id)
    {
        $reservasi = Reservasi::findOrFail($id);
        $reservasi->hitungTagihan();

        session()->flash('success', 'Tagihan ' . $reservasi->namaTamu() . ' berhasil dihitung ulang.');
    }

    public function render()
    {
        $reservasis = Reservasi::with(['user', 'kamar', 'pesanans'])
            ->when($this->search, function ($q) {
                $q->whereHas('user', fn ($qq) => $qq->where('name', 'like', '%' . $this->search . '%'));
            })
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('created_at')
            ->paginate(10);

        $detail = $this->detailId
            ? Reservasi::with(['user', 'kamar', 'pesanans.details'])->find($this->detailId)
            : null;

        $totalPendapatan = Reservasi::whereIn('status', ['check_in', 'check_out'])
            ->sum('total_tagihan');

        return view('livewire.admin.tagihan-manage',
            compact('reservasis', 'detail', 'totalPendapatan'));
    }
}
