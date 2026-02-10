<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/akun', App\Livewire\Pages\Akun\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('akun');

Route::get('/jabatan', App\Livewire\Pages\Jabatan\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('jabatan');

Route::get('/karyawan', App\Livewire\Pages\Karyawan\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('karyawan');

Route::get('/salary', App\Livewire\Pages\Salary\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('salary');

Route::get('/presensi', App\Livewire\Pages\Presensi\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('presensi');

Route::get('/jadwal', App\Livewire\Pages\Jadwal\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('jadwal');

Route::get('/izin', App\Livewire\Pages\Izin\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('izin');

Route::get('/lembur', App\Livewire\Pages\Lembur\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('lembur');

Route::get('/shift', App\Livewire\Pages\Shift\Index::class)
    ->middleware(['auth', 'verified'])
    ->name('shift');

Route::get('/presensi/qrcode', App\Livewire\Pages\Presensi\Qrcode::class)
    ->middleware(['auth', 'verified'])
    ->name('presensi.qrcode');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__ . '/auth.php';
