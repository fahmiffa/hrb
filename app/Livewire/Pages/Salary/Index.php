<?php

namespace App\Livewire\Pages\Salary;

use Livewire\Component;
use App\Models\Salary;
use App\Models\Position;
use App\Models\SalaryParameter;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $positions_id, $salary_id;
    public $isOpen = false;
    public $search = '';
    public $isEdit = false;

    /**
     * Array parameter dinamis: [['name' => '', 'nominal' => ''], ...]
     */
    public array $parameters = [];

    public function mount()
    {
        $this->parameters = [['name' => '', 'nominal' => '']];
    }

    public function render()
    {
        $salaries = Salary::with(['position', 'parameters'])
            ->whereHas('position', function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('livewire.pages.salary.index', [
            'salaries'  => $salaries,
            'positions' => Position::all(),
        ]);
    }

    // ── Baris parameter dinamis ───────────────────────────────────────────────

    public function addParameter()
    {
        $this->parameters[] = ['name' => '', 'nominal' => ''];
    }

    public function removeParameter(int $index)
    {
        if (count($this->parameters) > 1) {
            array_splice($this->parameters, $index, 1);
        }
    }

    // ── Modal ─────────────────────────────────────────────────────────────────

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
        $this->positions_id = '';
        $this->salary_id    = null;
        $this->isEdit       = false;
        $this->parameters   = [['name' => '', 'nominal' => '']];
        $this->resetErrorBag();
    }

    // ── CRUD ──────────────────────────────────────────────────────────────────

    public function store()
    {
        $this->validateInputs();

        // Hitung total nominal dari semua parameter
        $totalNominal = collect($this->parameters)->sum(fn($p) => (float) ($p['nominal'] ?? 0));

        $salary = Salary::create([
            'positions_id' => $this->positions_id,
            'nominal'      => $totalNominal,
        ]);

        $this->syncParameters($salary);

        session()->flash('message', 'Salary berhasil dibuat.');
        $this->closeModal();
    }

    public function edit($id)
    {
        $salary = Salary::with('parameters')->findOrFail($id);

        $this->salary_id    = $id;
        $this->positions_id = $salary->positions_id;
        $this->isEdit       = true;

        // Isi parameter dari database
        if ($salary->parameters->isNotEmpty()) {
            $this->parameters = $salary->parameters->map(fn($p) => [
                'name'    => $p->name,
                'nominal' => (string) $p->nominal,
            ])->toArray();
        } else {
            // Fallback: jadikan nominal lama sebagai 1 parameter
            $this->parameters = [['name' => 'Gaji Pokok', 'nominal' => (string) $salary->nominal]];
        }

        $this->openModal();
    }

    public function update()
    {
        $this->validateInputs();

        $totalNominal = collect($this->parameters)->sum(fn($p) => (float) ($p['nominal'] ?? 0));

        $salary = Salary::findOrFail($this->salary_id);
        $salary->update([
            'positions_id' => $this->positions_id,
            'nominal'      => $totalNominal,
        ]);

        $this->syncParameters($salary);

        session()->flash('message', 'Salary berhasil diperbarui.');
        $this->closeModal();
    }

    public function delete($id)
    {
        Salary::find($id)->delete(); // cascade hapus parameters juga
        session()->flash('message', 'Salary berhasil dihapus.');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function validateInputs()
    {
        $rules = [
            'positions_id'       => 'required|exists:positions,id',
            'parameters'         => 'required|array|min:1',
            'parameters.*.name'  => 'required|string|max:100',
            'parameters.*.nominal' => 'required|numeric|min:0',
        ];

        $messages = [
            'parameters.*.name.required'    => 'Nama parameter wajib diisi.',
            'parameters.*.nominal.required' => 'Nominal wajib diisi.',
            'parameters.*.nominal.numeric'  => 'Nominal harus berupa angka.',
            'parameters.*.nominal.min'      => 'Nominal minimal 0.',
        ];

        $this->validate($rules, $messages);
    }

    private function syncParameters(Salary $salary)
    {
        // Hapus semua parameter lama lalu insert ulang
        $salary->parameters()->delete();

        foreach ($this->parameters as $index => $param) {
            SalaryParameter::create([
                'salary_id' => $salary->id,
                'name'      => trim($param['name']),
                'nominal'   => (float) $param['nominal'],
                'urutan'    => $index,
            ]);
        }
    }
}
