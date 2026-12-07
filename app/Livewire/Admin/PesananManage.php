<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Kamar;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use Illuminate\Support\Facades\DB;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class PesananManage extends Component
{
    use WithPagination;

    public $kamarId;
    public $catatan;
    public $keranjang = [];   // [menu_id => ['nama','harga','jumlah']]
    public $showForm = false;

    public $search = '';
    public $filterStatus = '';
    public $detailId = null;
    public $showDetail = false;

    protected $rules = [
        'kamarId' => 'required|exists:kamars,id',
        'catatan' => 'nullable|string|max:255',
    ];

    // ---------- Pembuatan pesanan ----------

    public function bukaForm()
    {
        $this->reset(['kamarId', 'catatan', 'keranjang']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function tambahItem($menuId)
    {
        $menu = Menu::where('tersedia', true)->findOrFail($menuId);

        if (isset($this->keranjang[$menu->id])) {
            $this->keranjang[$menu->id]['jumlah']++;
        } else {
            $this->keranjang[$menu->id] = [
                'nama'   => $menu->nama_menu,
                'harga'  => $menu->harga,
                'jumlah' => 1,
            ];
        }
    }

    public function kurangiItem($menuId)
    {
        if (! isset($this->keranjang[$menuId])) {
            return;
        }

        $this->keranjang[$menuId]['jumlah']--;

        if ($this->keranjang[$menuId]['jumlah'] <= 0) {
            unset($this->keranjang[$menuId]);
        }
    }

    public function hapusItem($menuId)
    {
        unset($this->keranjang[$menuId]);
    }

    public function getTotalProperty(): int
    {
        $total = 0;
        foreach ($this->keranjang as $item) {
            $total += $item['harga'] * $item['jumlah'];
        }

        return $total;
    }

    public function simpan()
    {
        $this->validate();

        if (count($this->keranjang) === 0) {
            $this->addError('keranjang', 'Pilih minimal satu menu sebelum menyimpan pesanan.');
            return;
        }

        $kamar = Kamar::findOrFail($this->kamarId);
        $reservasi = $kamar->reservasiAktif;
        $total = $this->totalProperty;

        DB::transaction(function () use ($kamar, $reservasi, $total) {
            $pesanan = Pesanan::create([
                'kode_pesanan' => Pesanan::buatKode(),
                'kamar_id'     => $kamar->id,
                'reservasi_id' => $reservasi?->id,
                'nama_tamu'    => $reservasi?->namaTamu() ?? $kamar->nama_kamar,
                'total_harga'  => $total,
                'status'       => 'pending',
                'catatan'      => $this->catatan,
            ]);

            foreach ($this->keranjang as $menuId => $item) {
                PesananDetail::create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id'    => $menuId,
                    'nama_menu'  => $item['nama'],
                    'harga'      => $item['harga'],
                    'jumlah'     => $item['jumlah'],
                    'subtotal'   => $item['harga'] * $item['jumlah'],
                ]);
            }

            // Tagihan reservasi ikut diperbarui begitu pesanan dibuat
            $reservasi?->hitungTagihan();
        });

        $this->showForm = false;
        $this->reset(['kamarId', 'catatan', 'keranjang']);
        session()->flash('success', 'Pesanan berhasil dibuat dan dikirim ke dapur.');
    }

    // ---------- Pemantauan status ----------

    public function ubahStatus($id, $status)
    {
        if (! array_key_exists($status, Pesanan::STATUS)) {
            return;
        }

        $pesanan = Pesanan::findOrFail($id);
        $pesanan->update(['status' => $status]);
        $pesanan->reservasi?->hitungTagihan();

        session()->flash('success', "Status {$pesanan->kode_pesanan} diubah menjadi " . $pesanan->labelStatus() . '.');
    }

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

    public function render()
    {
        $pesanans = Pesanan::with(['kamar', 'details'])
            ->when($this->search, function ($q) {
                $q->where(function ($qq) {
                    $qq->where('kode_pesanan', 'like', '%' . $this->search . '%')
                       ->orWhere('nama_tamu', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->orderByRaw("FIELD(status, 'pending', 'preparing', 'ready', 'delivered')")
            ->orderByDesc('created_at')
            ->paginate(10);

        $menus = Menu::where('tersedia', true)->orderBy('kategori')->orderBy('nama_menu')->get();
        $kamars = Kamar::orderBy('nama_kamar')->get();
        $detail = $this->detailId ? Pesanan::with(['kamar', 'details'])->find($this->detailId) : null;

        $rekap = [
            'pending'   => Pesanan::where('status', 'pending')->count(),
            'preparing' => Pesanan::where('status', 'preparing')->count(),
            'ready'     => Pesanan::where('status', 'ready')->count(),
            'delivered' => Pesanan::where('status', 'delivered')->count(),
        ];

        return view('livewire.admin.pesanan-manage',
            compact('pesanans', 'menus', 'kamars', 'detail', 'rekap'));
    }
}
