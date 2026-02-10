<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Presensi Karyawan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <!-- Attendance Action Card -->
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-center gap-6">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800">Status Presensi Hari Ini</h3>
                        <p class="text-sm text-gray-500">{{ \Carbon\Carbon::now()->format('l, d F Y') }}</p>
                        @php
                        $userJadwal = auth()->user()->employe->jadwal ?? $defaultJadwal;
                        @endphp
                        <div class="mt-2 flex gap-4 text-xs font-semibold uppercase tracking-wider">
                            <span class="px-2 py-1 bg-blue-50 text-blue-600 rounded">Jadwal Masuk: {{ \Carbon\Carbon::parse($userJadwal->jam_masuk)->format('H:i') }} WIB</span>
                            <span class="px-2 py-1 bg-orange-50 text-orange-600 rounded">Jadwal Keluar: {{ \Carbon\Carbon::parse($userJadwal->jam_keluar)->format('H:i') }} WIB</span>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <!-- <button wire:click="checkIn" class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-green-200 transition duration-150 ease-in-out flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Absen Masuk
                        </button>
                        <button wire:click="checkOut" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-red-200 transition duration-150 ease-in-out flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Absen Keluar
                        </button> -->

                        <a href="{{ route('presensi.qrcode') }}" target="_blank" class="bg-indigo-900 hover:bg-black text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-indigo-200 transition duration-150 ease-in-out flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m0 11v1m4-12h-1m-4 0H8m12 0a2 2 0 012 2v4a2 2 0 01-2 2h-1m-4 0H8m12 0v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h2m4 0h4"></path>
                            </svg>
                            Buka QR Code
                        </a>
                    </div>
                </div>

                <!-- Flash Messages -->
                @if (session()->has('message'))
                <div class="mt-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4" role="alert">
                    <p>{{ session('message') }}</p>
                </div>
                @endif
                @if (session()->has('error'))
                <div class="mt-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4" role="alert">
                    <p>{{ session('error') }}</p>
                </div>
                @endif
            </div>

            <!-- Log Table Card -->
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                    <div class="flex items-center gap-4 w-full md:w-auto">
                        <input type="date" wire:model.live="date_filter" class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        @if(auth()->user()->role === 0)
                        <input wire:model.live="search" type="text" placeholder="Cari karyawan..." class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm w-full md:w-64">
                        @endif
                    </div>
                    <div class="text-sm font-medium text-gray-500">
                        History Presensi
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Karyawan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jadwal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jam</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($presensis as $presensi)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="h-8 w-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-xs uppercase">
                                            {{ substr($presensi->user->name, 0, 1) }}
                                        </div>
                                        <div class="ml-3 text-sm font-medium text-gray-900">{{ $presensi->user->name }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-medium">
                                    {{ $presensi->jadwal?->name ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $presensi->status === 'masuk' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ ucfirst($presensi->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-mono">
                                    {{ \Carbon\Carbon::parse($presensi->jam)->format('H:i') }} WIB
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @php
                                    $empJadwal = $presensi->jadwal ?? ($presensi->user->employe->jadwal ?? $defaultJadwal);
                                    $labelStatus = '';
                                    $labelColor = '';

                                    if ($presensi->status === 'masuk') {
                                    $startTime = \Carbon\Carbon::parse($empJadwal->jam_masuk);
                                    // Add tolerance
                                    $startTimeWithTolerance = $startTime->copy()->addMinutes($empJadwal->toleransi ?? 0);
                                    $checkTime = \Carbon\Carbon::parse($presensi->jam);

                                    if ($checkTime->greaterThan($startTimeWithTolerance)) {
                                    $labelStatus = 'Terlambat';
                                    $labelColor = 'text-red-500';
                                    } else {
                                    $labelStatus = 'Tepat Waktu';
                                    $labelColor = 'text-green-500';
                                    }
                                    } else {
                                    $endTime = \Carbon\Carbon::parse($empJadwal->jam_keluar);
                                    $checkTime = \Carbon\Carbon::parse($presensi->jam);

                                    if ($checkTime->lessThan($endTime)) {
                                    $labelStatus = 'Pulang Cepat';
                                    $labelColor = 'text-orange-500';
                                    } else {
                                    $labelStatus = 'Selesai';
                                    $labelColor = 'text-green-500';
                                    }
                                    }
                                    @endphp
                                    <span class="{{ $labelColor }} font-bold">{{ $labelStatus }}</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">Belum ada data presensi untuk tanggal ini.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $presensis->links() }}
                </div>
            </div>
        </div>
    </div>
</div>