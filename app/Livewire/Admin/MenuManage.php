<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Menu;
use Illuminate\Support\Facades\Storage;

#[\Livewire\Attributes\Layout('admin.layouts.app')]
class MenuManage extends Component
{
    use WithPagination, WithFileUploads;

    public $menuId;
    public $nama_menu, $kategori = 'Makanan', $deskripsi, $harga, $tersedia = true;
    public $foto, $fotoFile;
    public $search = '';
    public $filterKategori = '';
    public $editMode = false;
    public $showModal = false;
    public $confirmingDelete = false;
    public $menuIdToDelete;

    protected $rules = [
        'nama_menu' => 'required|string|max:255',
        'kategori'  => 'required|string|max:50',
        'harga'     => 'required|integer|min:0',
        'deskripsi' => 'nullable|string',
        'tersedia'  => 'boolean',
        'fotoFile'  => 'nullable|image|max:2048',
    ];

    public function resetForm()
    {
        $this->reset(['menuId', 'nama_menu', 'deskripsi', 'harga', 'foto', 'fotoFile', 'editMode']);
        $this->kategori = 'Makanan';
        $this->tersedia = true;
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

        $path = $this->foto;
        if ($this->fotoFile) {
            $path = $this->fotoFile->store('menu', 'public');
        }

        $data = [
            'nama_menu' => $this->nama_menu,
            'kategori'  => $this->kategori,
            'deskripsi' => $this->deskripsi,
            'harga'     => $this->harga,
            'tersedia'  => (bool) $this->tersedia,
            'foto'      => $path,
        ];

        if ($this->editMode) {
            $menu = Menu::findOrFail($this->menuId);
            if ($this->fotoFile && $menu->foto && Storage::disk('public')->exists($menu->foto)) {
                Storage::disk('public')->delete($menu->foto);
            }
            $menu->update($data);
        } else {
            Menu::create($data);
        }

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', 'Menu berhasil disimpan.');
    }

    public function edit($id)
    {
        $menu = Menu::findOrFail($id);

        $this->menuId    = $menu->id;
        $this->nama_menu = $menu->nama_menu;
        $this->kategori  = $menu->kategori;
        $this->deskripsi = $menu->deskripsi;
        $this->harga     = $menu->harga;
        $this->tersedia  = (bool) $menu->tersedia;
        $this->foto      = $menu->foto;
        $this->editMode  = true;
        $this->showModal = true;
    }

    public function toggleTersedia($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->update(['tersedia' => ! $menu->tersedia]);

        session()->flash('success', 'Status ketersediaan menu diperbarui.');
    }

    public function confirmDelete($id)
    {
        $this->menuIdToDelete = $id;
        $this->confirmingDelete = true;
    }

    public function deleteConfirmed()
    {
        $menu = Menu::findOrFail($this->menuIdToDelete);

        if ($menu->foto && Storage::disk('public')->exists($menu->foto)) {
            Storage::disk('public')->delete($menu->foto);
        }
        $menu->delete();

        $this->confirmingDelete = false;
        session()->flash('success', 'Menu berhasil dihapus.');
    }

    public function render()
    {
        $menus = Menu::query()
            ->when($this->search, fn ($q) => $q->where('nama_menu', 'like', '%' . $this->search . '%'))
            ->when($this->filterKategori, fn ($q) => $q->where('kategori', $this->filterKategori))
            ->orderBy('kategori')
            ->orderBy('nama_menu')
            ->paginate(10);

        $kategoris = Menu::select('kategori')->distinct()->pluck('kategori');

        return view('livewire.admin.menu-manage', compact('menus', 'kategoris'));
    }
}
