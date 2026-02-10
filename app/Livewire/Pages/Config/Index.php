<?php

namespace App\Livewire\Pages\Config;

use Livewire\Component;
use App\Models\Config;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Index extends Component
{
    public $jadwal_masuk;
    public $jadwal_keluar;

    public function mount()
    {
        $this->jadwal_masuk = Config::where('key', 'jadwal_masuk')->first()?->value ?? '08:00';
        $this->jadwal_keluar = Config::where('key', 'jadwal_keluar')->first()?->value ?? '17:00';
    }

    public function save()
    {
        $this->validate([
            'jadwal_masuk' => 'required|date_format:H:i',
            'jadwal_keluar' => 'required|date_format:H:i|after:jadwal_masuk',
        ], [
            'jadwal_keluar.after' => 'Jadwal keluar harus setelah jadwal masuk.',
        ]);

        Config::updateOrCreate(['key' => 'jadwal_masuk'], ['value' => $this->jadwal_masuk]);
        Config::updateOrCreate(['key' => 'jadwal_keluar'], ['value' => $this->jadwal_keluar]);

        session()->flash('message', 'Pengaturan berhasil disimpan.');
    }

    public function render()
    {
        return view('livewire.pages.config.index');
    }
}
