<?php

namespace App\Livewire\Pages\Karyawan;

use Livewire\Component;
use App\Models\Employe;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $name, $position_id, $jadwal_id, $alamat, $email, $hp, $tanggal_lahir, $employe_id;
    public $isOpen = false;
    public $search = '';
    public $isEdit = false;

    public function render()
    {
        $employes = Employe::with(['position', 'jadwal'])
            ->where('name', 'like', '%' . $this->search . '%')
            ->orWhere('email', 'like', '%' . $this->search . '%')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $positions = Position::all();
        $jadwals = \App\Models\Jadwal::all();

        return view('livewire.pages.karyawan.index', [
            'employes' => $employes,
            'positions' => $positions,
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
        $this->position_id = '';
        $this->jadwal_id = '';
        $this->alamat = '';
        $this->email = '';
        $this->hp = '';
        $this->tanggal_lahir = '';
        $this->employe_id = null;
        $this->isEdit = false;
        $this->resetErrorBag();
    }

    public function store()
    {
        $this->validate([
            'name' => 'required',
            'position_id' => 'required',
            'jadwal_id' => 'nullable|exists:jadwals,id',
            'email' => 'required|email|unique:users,email',
            'hp' => 'nullable',
            'alamat' => 'nullable',
            'tanggal_lahir' => 'nullable|date',
        ]);

        DB::beginTransaction();

        try {
            // Create user account
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make('hrbKu@2026'),
                'role' => 1,
                'status' => 1,
            ]);

            // Create employe
            Employe::create([
                'user_id' => $user->id,
                'position_id' => $this->position_id,
                'jadwal_id' => $this->jadwal_id ?: null,
                'name' => $this->name,
                'email' => $this->email,
                'hp' => $this->hp,
                'alamat' => $this->alamat,
                'tanggal_lahir' => $this->tanggal_lahir,
            ]);

            DB::commit();
            session()->flash('message', 'Karyawan dan Akun berhasil dibuat.');
            $this->closeModal();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $employe = Employe::findOrFail($id);
        $this->employe_id = $id;
        $this->name = $employe->name;
        $this->position_id = $employe->position_id;
        $this->jadwal_id = $employe->jadwal_id;
        $this->email = $employe->email;
        $this->hp = $employe->hp;
        $this->alamat = $employe->alamat;
        $this->tanggal_lahir = $employe->tanggal_lahir;
        $this->isEdit = true;

        $this->openModal();
    }

    public function update()
    {
        $employe = Employe::findOrFail($this->employe_id);

        $this->validate([
            'name' => 'required',
            'position_id' => 'required',
            'jadwal_id' => 'nullable|exists:jadwals,id',
            'email' => 'required|email|unique:users,email,' . $employe->user_id,
            'hp' => 'nullable',
            'alamat' => 'nullable',
            'tanggal_lahir' => 'nullable|date',
        ]);

        DB::beginTransaction();

        try {
            // Update user account
            $user = User::findOrFail($employe->user_id);
            $user->update([
                'name' => $this->name,
                'email' => $this->email,
            ]);

            // Update employe
            $employe->update([
                'position_id' => $this->position_id,
                'jadwal_id' => $this->jadwal_id ?: null,
                'name' => $this->name,
                'email' => $this->email,
                'hp' => $this->hp,
                'alamat' => $this->alamat,
                'tanggal_lahir' => $this->tanggal_lahir,
            ]);

            DB::commit();
            session()->flash('message', 'Data Karyawan berhasil diperbarui.');
            $this->closeModal();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        DB::beginTransaction();
        try {
            $employe = Employe::findOrFail($id);
            $user = User::find($employe->user_id);

            $employe->delete();
            if ($user) {
                $user->delete();
            }

            DB::commit();
            session()->flash('message', 'Karyawan dan Akun berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal menghapus data.');
        }
    }
}
