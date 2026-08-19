<?php

namespace App\Livewire\Pages\Lembur;

use Livewire\Component;
use App\Models\Lembur;
use App\Models\Employe;
use App\Models\Position;
use App\Models\LemburEmployee;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $tanggal, $jam_mulai, $jam_selesai, $keterangan, $lembur_id;
    public $isOpen = false;
    public $isEdit = false;

    // Filter & Pilihan Karyawan Lembur
    public $filter_position_id = '';
    public $search_employee = '';
    public array $selected_employees = []; // array of employe_id
    public bool $selectAll = false;

    public function render()
    {
        $query = Lembur::with(['user', 'lemburEmployees.employe.position']);

        if (auth()->user()->role !== 0 && auth()->user()->role !== 1) {
            $currentUserId = auth()->id();
            // User biasa melihat lembur yang dia ajukan atau dia ditugaskan lembur
            $query->where(function ($q) use ($currentUserId) {
                $q->where('user_id', $currentUserId)
                  ->orWhereHas('lemburEmployees', function ($sub) use ($currentUserId) {
                      $sub->where('user_id', $currentUserId);
                  });
            });
        }

        $lemburs = $query->orderBy('tanggal', 'desc')->paginate(10);

        // Ambil daftar karyawan untuk modal form
        $employeeQuery = Employe::with('position');
        if (!empty($this->filter_position_id)) {
            $employeeQuery->where('position_id', $this->filter_position_id);
        }
        if (!empty($this->search_employee)) {
            $employeeQuery->where('name', 'like', '%' . $this->search_employee . '%');
        }
        $availableEmployees = $employeeQuery->orderBy('name', 'asc')->get();

        return view('livewire.pages.lembur.index', [
            'lemburs'            => $lemburs,
            'positions'          => Position::orderBy('name')->get(),
            'availableEmployees' => $availableEmployees,
        ]);
    }

    public function updatedFilterPositionId()
    {
        $this->updateSelectAllState();
    }

    public function updatedSearchEmployee()
    {
        $this->updateSelectAllState();
    }

    public function toggleSelectAll()
    {
        $employeeQuery = Employe::query();
        if (!empty($this->filter_position_id)) {
            $employeeQuery->where('position_id', $this->filter_position_id);
        }
        if (!empty($this->search_employee)) {
            $employeeQuery->where('name', 'like', '%' . $this->search_employee . '%');
        }
        $filteredIds = $employeeQuery->pluck('id')->map(fn($id) => (string) $id)->toArray();

        if ($this->selectAll) {
            // Gabungkan yang sudah ada dengan semua yang terfilter
            $this->selected_employees = array_values(array_unique(array_merge($this->selected_employees, $filteredIds)));
        } else {
            // Hapus yang terfilter dari selected
            $this->selected_employees = array_values(array_diff($this->selected_employees, $filteredIds));
        }
    }

    private function updateSelectAllState()
    {
        $employeeQuery = Employe::query();
        if (!empty($this->filter_position_id)) {
            $employeeQuery->where('position_id', $this->filter_position_id);
        }
        if (!empty($this->search_employee)) {
            $employeeQuery->where('name', 'like', '%' . $this->search_employee . '%');
        }
        $filteredIds = $employeeQuery->pluck('id')->map(fn($id) => (string) $id)->toArray();

        if (count($filteredIds) > 0 && count(array_intersect($filteredIds, $this->selected_employees)) === count($filteredIds)) {
            $this->selectAll = true;
        } else {
            $this->selectAll = false;
        }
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
        $this->tanggal            = date('Y-m-d');
        $this->jam_mulai          = '';
        $this->jam_selesai        = '';
        $this->keterangan         = '';
        $this->lembur_id          = null;
        $this->isEdit             = false;
        $this->filter_position_id = '';
        $this->search_employee    = '';
        $this->selected_employees = [];
        $this->selectAll          = false;
        $this->resetErrorBag();
    }

    public function store()
    {
        $this->validate([
            'tanggal'            => 'required|date',
            'jam_mulai'          => 'required',
            'jam_selesai'        => 'required',
            'keterangan'         => 'required|string',
            'selected_employees' => 'required|array|min:1',
        ], [
            'selected_employees.required' => 'Pilih minimal satu karyawan yang bertugas lembur.',
            'selected_employees.min'      => 'Pilih minimal satu karyawan yang bertugas lembur.',
        ]);

        $lembur = Lembur::create([
            'user_id'     => auth()->id(),
            'tanggal'     => $this->tanggal,
            'jam_mulai'   => $this->jam_mulai,
            'jam_selesai' => $this->jam_selesai,
            'keterangan'  => $this->keterangan,
            'status'      => 'pending',
        ]);

        // Simpan data karyawan lembur
        $this->syncLemburEmployees($lembur);

        session()->flash('message', 'Pengajuan lembur berhasil dibuat untuk ' . count($this->selected_employees) . ' karyawan.');
        $this->closeModal();
    }

    public function edit($id)
    {
        $lembur = Lembur::with('lemburEmployees')->findOrFail($id);

        $this->lembur_id          = $id;
        $this->tanggal            = $lembur->tanggal;
        $this->jam_mulai          = $lembur->jam_mulai;
        $this->jam_selesai        = $lembur->jam_selesai;
        $this->keterangan         = $lembur->keterangan;
        $this->selected_employees = $lembur->lemburEmployees->pluck('employe_id')->map(fn($val) => (string) $val)->toArray();
        $this->isEdit             = true;

        $this->openModal();
    }

    public function update()
    {
        $this->validate([
            'tanggal'            => 'required|date',
            'jam_mulai'          => 'required',
            'jam_selesai'        => 'required',
            'keterangan'         => 'required|string',
            'selected_employees' => 'required|array|min:1',
        ], [
            'selected_employees.required' => 'Pilih minimal satu karyawan yang bertugas lembur.',
            'selected_employees.min'      => 'Pilih minimal satu karyawan yang bertugas lembur.',
        ]);

        $lembur = Lembur::findOrFail($this->lembur_id);
        $lembur->update([
            'tanggal'     => $this->tanggal,
            'jam_mulai'   => $this->jam_mulai,
            'jam_selesai' => $this->jam_selesai,
            'keterangan'  => $this->keterangan,
        ]);

        $this->syncLemburEmployees($lembur);

        session()->flash('message', 'Data lembur berhasil diperbarui.');
        $this->closeModal();
    }

    private function syncLemburEmployees(Lembur $lembur)
    {
        $lembur->lemburEmployees()->delete();

        foreach ($this->selected_employees as $empId) {
            $employee = Employe::find($empId);
            LemburEmployee::create([
                'lembur_id'   => $lembur->id,
                'employe_id'  => $empId,
                'user_id'     => $employee ? $employee->user_id : null,
            ]);
        }
    }

    public function approve($id)
    {
        Lembur::findOrFail($id)->update(['status' => 'approved']);
        session()->flash('message', 'Lembur disetujui.');
    }

    public function reject($id)
    {
        Lembur::findOrFail($id)->update(['status' => 'rejected']);
        session()->flash('message', 'Lembur ditolak.');
    }

    public function delete($id)
    {
        Lembur::find($id)->delete();
        session()->flash('message', 'Data berhasil dihapus.');
    }
}

