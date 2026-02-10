<?php

namespace App\Livewire\Pages\Jabatan;

use Livewire\Component;
use App\Models\Position;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $name, $position_id;
    public $isOpen = false;
    public $search = '';
    public $isEdit = false;

    public function render()
    {
        $positions = Position::where('name', 'like', '%' . $this->search . '%')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('livewire.pages.jabatan.index', [
            'positions' => $positions,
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
        $this->position_id = null;
        $this->isEdit = false;
        $this->resetErrorBag();
    }

    public function store()
    {
        $this->validate([
            'name' => 'required|unique:positions,name',
        ]);

        Position::create([
            'name' => $this->name,
        ]);

        session()->flash('message', 'Jabatan berhasil dibuat.');
        $this->closeModal();
    }

    public function edit($id)
    {
        $position = Position::findOrFail($id);
        $this->position_id = $id;
        $this->name = $position->name;
        $this->isEdit = true;

        $this->openModal();
    }

    public function update()
    {
        $this->validate([
            'name' => 'required|unique:positions,name,' . $this->position_id,
        ]);

        $position = Position::findOrFail($this->position_id);
        $position->update([
            'name' => $this->name,
        ]);

        session()->flash('message', 'Jabatan berhasil diperbarui.');
        $this->closeModal();
    }

    public function delete($id)
    {
        Position::find($id)->delete();
        session()->flash('message', 'Jabatan berhasil dihapus.');
    }
}
