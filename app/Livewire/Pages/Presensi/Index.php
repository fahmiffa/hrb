<?php

namespace App\Livewire\Pages\Presensi;

use Livewire\Component;
use App\Models\Presensi;
use App\Models\Jadwal;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Carbon\Carbon;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $search = '';
    public $date_filter;

    public function mount()
    {
        $this->date_filter = date('Y-m-d');
    }

    public function checkIn()
    {
        $user = auth()->user();
        $today = Carbon::now('Asia/Jakarta');
        $tanggal = $today->toDateString();

        $jadwal = $user->employe->jadwal ?? Jadwal::first();

        if (!$jadwal) {
            session()->flash('error', 'Jadwal kerja tidak ditemukan. Hubungi admin.');
            return;
        }

        // Check if already checked in
        $exists = Presensi::where('user_id', $user->id)
            ->where('tanggal', $tanggal)
            ->where('status', 'masuk')
            ->exists();

        if ($exists) {
            session()->flash('error', 'Anda sudah melakukan presensi masuk hari ini.');
            return;
        }

        Presensi::create([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
            'status' => 'masuk',
            'jam' => $today->toTimeString(),
            'tanggal' => $tanggal,
        ]);

        session()->flash('message', 'Presensi masuk berhasil.');
    }

    public function checkOut()
    {
        $user = auth()->user();
        $now = Carbon::now('Asia/Jakarta');
        $jadwal = $user->employe->jadwal ?? Jadwal::first();

        if (!$jadwal) {
            session()->flash('error', 'Jadwal tidak ditemukan.');
            return;
        }

        $isNightShift = $jadwal->jam_keluar < $jadwal->jam_masuk;
        $tanggalCek = $now->toDateString();

        // If night shift and currently before noon, might be checking out for yesterday's shift
        if ($isNightShift && $now->hour < 12) {
            $tanggalCek = $now->copy()->subDay()->toDateString();
        }

        $checkInRecord = Presensi::where('user_id', $user->id)
            ->where('tanggal', $tanggalCek)
            ->where('status', 'masuk')
            ->first();

        if (!$checkInRecord) {
            session()->flash('error', 'Anda belum melakukan presensi masuk.');
            return;
        }

        $exists = Presensi::where('user_id', $user->id)
            ->where('tanggal', $tanggalCek)
            ->where('status', 'keluar')
            ->exists();

        if ($exists) {
            session()->flash('error', 'Anda sudah melakukan presensi keluar hari ini.');
            return;
        }

        Presensi::create([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
            'status' => 'keluar',
            'jam' => $now->toTimeString(),
            'tanggal' => $tanggalCek,
        ]);

        session()->flash('message', 'Presensi keluar berhasil.');
    }

    public function render()
    {
        $query = Presensi::with(['user.employe.jadwal', 'jadwal'])
            ->where('tanggal', $this->date_filter);

        if (auth()->user()->role !== 0 && auth()->user()->role !== 1) {
            $query->where('user_id', auth()->id());
        } else {
            if ($this->search) {
                $query->whereHas('user', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%');
                });
            }
        }

        $presensis = $query->orderBy('jam', 'desc')->paginate(10);
        $defaultJadwal = Jadwal::first() ?? (object)['jam_masuk' => '08:00', 'jam_keluar' => '17:00', 'toleransi' => 0];

        return view('livewire.pages.presensi.index', [
            'presensis' => $presensis,
            'defaultJadwal' => $defaultJadwal
        ]);
    }
}
