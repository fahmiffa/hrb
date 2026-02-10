<?php

namespace App\Livewire\Pages\Presensi;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Str;

#[Layout('layouts.simple')]
class Qrcode extends Component
{
    public $token;
    public $refreshTime;

    public function mount()
    {
        $this->refreshTime = config('app.qr_refresh_time');
        $this->generateToken();
    }

    public function generateToken()
    {
        $this->token = now()->format('YmdHi') . '|' . Str::random(32);
        // Store in cache for 10 seconds so API can validate it
        cache()->put('qr_token_' . $this->token, true, now()->addSeconds(10));
    }

    public function render()
    {
        return view('livewire.pages.presensi.qrcode');
    }
}
