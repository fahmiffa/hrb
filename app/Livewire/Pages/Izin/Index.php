<?php

namespace App\Livewire\Pages\Izin;

use Livewire\Component;
use App\Models\Izin;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $type, $start_date, $end_date, $keterangan, $izin_id;
    public $isOpen = false;
    public $isEdit = false;
    public $search = '';

    public function render()
    {
        $query = Izin::with('user');

        if (auth()->user()->role !== 0 && auth()->user()->role !== 1) {
            $query->where('user_id', auth()->id());
        }

        $izins = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('livewire.pages.izin.index', [
            'izins' => $izins,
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
    }

    private function resetInputFields()
    {
        $this->type = '';
        $this->start_date = '';
        $this->end_date = '';
        $this->keterangan = '';
        $this->izin_id = null;
        $this->isEdit = false;
    }

    public function store()
    {
        $this->validate([
            'type' => 'required|in:izin,cuti,sakit',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'keterangan' => 'nullable',
        ]);

        Izin::create([
            'user_id' => auth()->id(),
            'type' => $this->type,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'keterangan' => $this->keterangan,
            'status' => 'pending',
        ]);

        session()->flash('message', 'Pengajuan berhasil dikirim.');
        $this->closeModal();
    }

    public function approve($id)
    {
        Izin::findOrFail($id)->update(['status' => 'approved']);
        session()->flash('message', 'Pengajuan disetujui.');
    }

    public function reject($id)
    {
        Izin::findOrFail($id)->update(['status' => 'rejected']);
        session()->flash('message', 'Pengajuan ditolak.');
    }

    public function delete($id)
    {
        $izin = Izin::findOrFail($id);
        if ($izin->status === 'pending' || auth()->user()->role === 0) {
            $izin->delete();
            session()->flash('message', 'Data berhasil dihapus.');
        }
    }
}
