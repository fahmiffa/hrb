<?php

namespace App\Livewire\Pages\Lembur;

use Livewire\Component;
use App\Models\Lembur;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $tanggal, $jam_mulai, $jam_selesai, $keterangan, $lembur_id;
    public $isOpen = false;
    public $isEdit = false;

    public function render()
    {
        $query = Lembur::with('user');

        if (auth()->user()->role !== 0 && auth()->user()->role !== 1) {
            $query->where('user_id', auth()->id());
        }

        $lemburs = $query->orderBy('tanggal', 'desc')->paginate(10);

        return view('livewire.pages.lembur.index', [
            'lemburs' => $lemburs,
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
        $this->tanggal = date('Y-m-d');
        $this->jam_mulai = '';
        $this->jam_selesai = '';
        $this->keterangan = '';
        $this->lembur_id = null;
        $this->isEdit = false;
    }

    public function store()
    {
        $this->validate([
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'keterangan' => 'required',
        ]);

        Lembur::create([
            'user_id' => auth()->id(),
            'tanggal' => $this->tanggal,
            'jam_mulai' => $this->jam_mulai,
            'jam_selesai' => $this->jam_selesai,
            'keterangan' => $this->keterangan,
            'status' => 'pending',
        ]);

        session()->flash('message', 'Pengajuan lembur berhasil dikirim.');
        $this->closeModal();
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
