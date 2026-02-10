<?php

namespace App\Livewire\Pages\Salary;

use Livewire\Component;
use App\Models\Salary;
use App\Models\Position;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $nominal, $positions_id, $salary_id;
    public $isOpen = false;
    public $search = '';
    public $isEdit = false;

    public function render()
    {
        $salaries = Salary::with('position')
            ->whereHas('position', function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->orWhere('nominal', 'like', '%' . $this->search . '%')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('livewire.pages.salary.index', [
            'salaries' => $salaries,
            'positions' => Position::all(),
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
        $this->nominal = '';
        $this->positions_id = '';
        $this->salary_id = null;
        $this->isEdit = false;
        $this->resetErrorBag();
    }

    public function store()
    {
        $this->validate([
            'positions_id' => 'required|exists:positions,id',
            'nominal' => 'required|numeric',
        ]);

        Salary::create([
            'positions_id' => $this->positions_id,
            'nominal' => $this->nominal,
        ]);

        session()->flash('message', 'Salary berhasil dibuat.');
        $this->closeModal();
    }

    public function edit($id)
    {
        $salary = Salary::findOrFail($id);
        $this->salary_id = $id;
        $this->positions_id = $salary->positions_id;
        $this->nominal = $salary->nominal;
        $this->isEdit = true;

        $this->openModal();
    }

    public function update()
    {
        $this->validate([
            'positions_id' => 'required|exists:positions,id',
            'nominal' => 'required|numeric',
        ]);

        $salary = Salary::findOrFail($this->salary_id);
        $salary->update([
            'positions_id' => $this->positions_id,
            'nominal' => $this->nominal,
        ]);

        session()->flash('message', 'Salary berhasil diperbarui.');
        $this->closeModal();
    }

    public function delete($id)
    {
        Salary::find($id)->delete();
        session()->flash('message', 'Salary berhasil dihapus.');
    }
}
