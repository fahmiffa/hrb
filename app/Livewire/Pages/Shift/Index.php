<?php

namespace App\Livewire\Pages\Shift;

use Livewire\Component;
use App\Models\Employe;
use App\Models\Jadwal;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $search = '';
    public $selectedEmployes = [];
    public $selectAll = false;
    public $selectedJadwalId = '';
    public $isOpen = false;

    protected $queryString = ['search'];

    public function updatedSearch()
    {
        $this->resetPage();
        $this->selectedEmployes = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedEmployes = Employe::where('name', 'like', '%' . $this->search . '%')
                ->pluck('id')
                ->map(fn($id) => (string)$id)
                ->toArray();
        } else {
            $this->selectedEmployes = [];
        }
    }

    public function openModal()
    {
        if (empty($this->selectedEmployes)) {
            session()->flash('error', 'Silakan pilih minimal satu karyawan.');
            return;
        }
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->selectedJadwalId = '';
    }

    public function applyShift()
    {
        $this->validate([
            'selectedJadwalId' => 'required|exists:jadwals,id',
        ]);

        Employe::whereIn('id', $this->selectedEmployes)->update([
            'jadwal_id' => $this->selectedJadwalId
        ]);

        session()->flash('message', count($this->selectedEmployes) . ' Karyawan berhasil diperbarui jadwalnya.');

        $this->closeModal();
        $this->selectedEmployes = [];
        $this->selectAll = false;
    }

    public function render()
    {
        $employes = Employe::with(['position', 'jadwal'])
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy('name', 'asc')
            ->paginate(10);

        $jadwals = Jadwal::all();

        return view('livewire.pages.shift.index', [
            'employes' => $employes,
            'jadwals' => $jadwals
        ]);
    }
}
