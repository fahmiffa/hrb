<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<aside class="w-full h-full bg-white border-r border-gray-200 flex flex-col">
    <!-- Logo -->
    <div class="h-16 flex items-center px-6 border-b border-gray-100">
        <div class="flex items-center gap-2 font-bold text-xl text-gray-800">
            <!-- Icon -->
            <x-application-logo class="w-8 h-8 text-red-600 fill-current" />
            <span>HRB</span>
        </div>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 overflow-y-auto py-4">
        <div class="px-4 mb-2">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
                Home
            </a>
        </div>

        <div class="mt-6 px-6 mb-2">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Menu</p>
        </div>

        <div class="px-4 space-y-1">


            <a href="{{ route('presensi') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('presensi') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Presensi
            </a>
            <a href="{{ route('izin') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('izin') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Izin & Cuti
            </a>
            <a href="{{ route('lembur') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('lembur') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Lembur
            </a>
            @if(auth()->user()->role === 0 || auth()->user()->role === 1)
            <div class="mt-6 px-6 mb-2">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Shift Management</p>
            </div>
            <a href="{{ route('shift') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('shift') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Atur Shift
            </a>
            @endif

            <div class="mt-6 px-6 mb-2">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Master</p>
            </div>
            @if(auth()->user()->role === 0 || auth()->user()->role === 1)
            <a href="{{ route('jadwal') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('jadwal') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Jadwal / Shift
            </a>
            <a href="{{ route('akun') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('akun') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                Accounts
            </a>
            <a href="{{ route('jabatan') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('jabatan') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
                Jabatan
            </a>

            <a href="{{ route('karyawan') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('karyawan') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Karyawan
            </a>
            <a href="{{ route('salary') }}" wire:navigate class="flex items-center gap-3 px-4 py-3 rounded-lg {{ request()->routeIs('salary') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Salary
            </a>
            @endif
        </div>
    </nav>

    <!-- User Profile Section -->
    <div class="p-4 border-t border-gray-100">
        <div x-data="{ open: false }" class="relative">
            <!-- User Card to Toggle -->
            <button @click="open = !open" class="flex items-center gap-3 w-full p-2 rounded-lg hover:bg-gray-50 transition">
                <div class="h-10 w-10 text-white font-bold bg-indigo-600 rounded flex items-center justify-center uppercase">
                    {{ substr(auth()->user()->name, 0, 1) }}
                </div>
                <div class="flex-1 text-left overflow-hidden">
                    <p class="text-sm font-semibold text-gray-900 truncate" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></p>
                    <p class="text-xs text-gray-500 uppercase font-bold">Signed in as</p>
                </div>
            </button>

            <!-- Popover Menu (Upward) -->
            <div x-show="open" @click.away="open = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="absolute bottom-full left-0 w-full mb-2 bg-white rounded-xl shadow-2xl border border-gray-100 p-4 z-50">

                <div class="flex items-center gap-3 mb-4">
                    <div class="h-12 w-12 text-xl text-white font-bold bg-indigo-100 text-indigo-600 rounded-lg flex items-center justify-center uppercase">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-900" x-text="name"></p>
                        <p class="text-xs text-gray-500">{{ auth()->user()->email }}</p>
                        <span class="inline-block mt-1 px-2 py-0.5 text-xs font-bold text-indigo-600 bg-indigo-100 rounded uppercase tracking-wide">
                            {{ auth()->user()->role === 0 ? 'Admin' : 'User' }}
                        </span>
                    </div>
                </div>

                <div class="space-y-1">
                    <a href="{{ route('profile') }}" wire:navigate class="flex items-center gap-3 px-2 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded-lg">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        Profile Settings
                    </a>

                    <button wire:click="logout" class="w-full flex items-center gap-3 px-2 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded-lg text-left">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        Sign Out
                    </button>
                </div>
            </div>
        </div>
    </div>
</aside>