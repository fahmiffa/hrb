<?php

namespace App\Livewire\Pages\Jadwal;

use Livewire\Component;
use App\Models\Jadwal;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $name, $jam_masuk, $jam_keluar, $toleransi = 0, $jadwal_id;
    public $isOpen = false;
    public $search = '';
    public $isEdit = false;

    public function render()
    {
        $jadwals = Jadwal::where('name', 'like', '%' . $this->search . '%')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('livewire.pages.jadwal.index', [
            'jadwals' => $jadwals,
        ]);
    }

    public function create()
    {
        $this->resetInputFields();
        $this->openModal();
    }

    public function openModal()
    {
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->resetInputFields();
    }

    private function resetInputFields()
    {
        $this->name = '';
        $this->jam_masuk = '';
        $this->jam_keluar = '';
        $this->toleransi = 0;
        $this->jadwal_id = null;
        $this->isEdit = false;
        $this->resetErrorBag();
    }

    public function store()
    {
        $this->validate([
            'name' => 'required',
            'jam_masuk' => 'required',
            'jam_keluar' => 'required',
            'toleransi' => 'required|integer|min:0',
        ]);

        Jadwal::create([
            'name' => $this->name,
            'jam_masuk' => $this->jam_masuk,
            'jam_keluar' => $this->jam_keluar,
            'toleransi' => $this->toleransi,
        ]);

        session()->flash('message', 'Jadwal berhasil dibuat.');
        $this->closeModal();
    }

    public function edit($id)
    {
        $jadwal = Jadwal::findOrFail($id);
        $this->jadwal_id = $id;
        $this->name = $jadwal->name;
        $this->jam_masuk = $jadwal->jam_masuk;
        $this->jam_keluar = $jadwal->jam_keluar;
        $this->toleransi = $jadwal->toleransi;
        $this->isEdit = true;

        $this->openModal();
    }

    public function update()
    {
        $this->validate([
            'name' => 'required',
            'jam_masuk' => 'required',
            'jam_keluar' => 'required',
            'toleransi' => 'required|integer|min:0',
        ]);

        $jadwal = Jadwal::findOrFail($this->jadwal_id);
        $jadwal->update([
            'name' => $this->name,
            'jam_masuk' => $this->jam_masuk,
            'jam_keluar' => $this->jam_keluar,
            'toleransi' => $this->toleransi,
        ]);

        session()->flash('message', 'Jadwal berhasil diperbarui.');
        $this->closeModal();
    }

    public function delete($id)
    {
        Jadwal::find($id)->delete();
        session()->flash('message', 'Jadwal berhasil dihapus.');
    }
}
