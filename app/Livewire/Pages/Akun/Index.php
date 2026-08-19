<?php

namespace App\Livewire\Pages\Akun;

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $name, $email, $password, $role = 1, $status = 1, $is_lock = false, $device_id, $user_id;
    public $isOpen = false;
    public $isEdit = false;
    public $search = '';

    public function render()
    {

        $users = User::where('role', 1)
        ->when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        })
        ->orderBy('created_at', 'desc')
        ->paginate(10);
        

        return view('livewire.pages.akun.index', [
            'users' => $users,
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
        $this->email = '';
        $this->password = '';
        $this->role = 1;
        $this->status = 1;
        $this->is_lock = false;
        $this->device_id = null;
        $this->user_id = null;
        $this->isEdit = false;
        $this->resetErrorBag();
    }

    public function store()
    {
        $this->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:1',
            'status' => 'required|in:0,1',
        ]);

        User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role' => 1,
            'status' => $this->status,
            'is_lock' => (bool) $this->is_lock,
        ]);

        session()->flash('message', 'Akun berhasil dibuat.');
        $this->closeModal();
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $this->user_id = $id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->status = $user->status;
        $this->is_lock = (bool) $user->is_lock;
        $this->device_id = $user->device_id;
        $this->isEdit = true;

        $this->openModal();
    }

    public function toggleLock($id)
    {
        $user = User::findOrFail($id);
        $newStatus = !$user->is_lock;
        $user->update(['is_lock' => $newStatus]);
        if ($newStatus) {
            session()->flash('message', 'Akses reset & ganti perangkat untuk akun ' . $user->name . ' berhasil diaktifkan.');
        } else {
            session()->flash('message', 'Akun ' . $user->name . ' dikunci ke perangkat saat ini.');
        }
    }

    public function resetDevice($id)
    {
        $user = User::findOrFail($id);
        $user->update([
            'device_id' => null,
            'is_lock' => true,
        ]);
        session()->flash('message', 'Device ID akun ' . $user->name . ' berhasil direset.');
    }

    public function update()
    {
        $rules = [
            'name' => 'required',
            'email' => 'required|email|unique:users,email,' . $this->user_id,
            'role' => 'required|in:0,1',
            'status' => 'required|in:0,1',
        ];

        if ($this->password) {
            // $rules['password'] = 'min:6';
        }

        $this->validate($rules);

        $user = User::findOrFail($this->user_id);

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'status' => $this->status,
            'is_lock' => (bool) $this->is_lock,
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        $user->update($data);

        session()->flash('message', 'Akun berhasil diperbarui.');
        $this->closeModal();
    }

    public function delete($id)
    {
        User::find($id)->delete();
        session()->flash('message', 'Akun berhasil dihapus.');
    }
}
