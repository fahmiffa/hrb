<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Pengajuan & Penugasan Lembur') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">

                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-800">Daftar Jadwal Lembur</h3>
                    <button wire:click="create" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded flex items-center transition">
                        <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Buat / Ajukan Lembur
                    </button>
                </div>

                @if (session()->has('message'))
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                    <p>{{ session('message') }}</p>
                </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pembuat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Karyawan Bertugas Lembur</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jam</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($lemburs as $lembur)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $lembur->user->name ?? '-' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    @if($lembur->lemburEmployees && $lembur->lemburEmployees->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($lembur->lemburEmployees as $lemburEmp)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    {{ $lemburEmp->employe->name ?? '-' }}
                                                    @if(isset($lemburEmp->employe->position))
                                                        <span class="text-gray-500 ml-1">({{ $lemburEmp->employe->position->name }})</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 italic">User Pembuat: {{ $lembur->user->name ?? '-' }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $lembur->tanggal }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $lembur->jam_mulai }} - {{ $lembur->jam_selesai }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full font-bold 
                                        {{ $lembur->status === 'approved' ? 'bg-green-100 text-green-800' : ($lembur->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                        {{ ucfirst($lembur->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    @if(auth()->user()->role === 0 || auth()->user()->role === 1)
                                        @if($lembur->status === 'pending')
                                        <button wire:click="approve({{ $lembur->id }})" class="text-green-600 hover:text-green-900 mr-2 text-xs uppercase font-bold">Approve</button>
                                        <button wire:click="reject({{ $lembur->id }})" class="text-red-600 hover:text-red-900 mr-2 text-xs uppercase font-bold">Reject</button>
                                        @endif
                                        <button wire:click="edit({{ $lembur->id }})" class="text-indigo-600 hover:text-indigo-900 mr-2 text-xs uppercase font-bold">Edit</button>
                                    @endif
                                    <button
                                        x-on:click="
                                            Swal.fire({
                                                title: 'Hapus Data?',
                                                text: 'Data lembur ini akan dihapus permanen!',
                                                icon: 'warning',
                                                showCancelButton: true,
                                                confirmButtonColor: '#4f46e5',
                                                cancelButtonColor: '#ef4444',
                                                confirmButtonText: 'Ya, Hapus!',
                                                cancelButtonText: 'Batal'
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    $wire.delete({{ $lembur->id }})
                                                }
                                            })
                                        "
                                        class="text-gray-400 hover:text-gray-600 text-xs uppercase font-bold">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">Belum ada data lembur.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $lemburs->links() }}</div>
            </div>
        </div>
    </div>

    <!-- Modal Form -->
    @if($isOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="fixed inset-0 bg-gray-500 opacity-75" wire:click="closeModal"></div>
            <div class="bg-white rounded-lg overflow-hidden shadow-xl transform transition-all sm:max-w-2xl sm:w-full z-50">
                <form wire:submit.prevent="{{ $isEdit ? 'update' : 'store' }}">
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">
                            {{ $isEdit ? 'Edit Form Lembur' : 'Form Pengajuan & Setting Lembur' }}
                        </h3>

                        <div class="space-y-4">
                            <!-- Tanggal & Jam -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Tanggal Lembur</label>
                                    <input type="date" wire:model="tanggal" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500">
                                    @error('tanggal') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Jam Mulai</label>
                                    <input type="time" wire:model="jam_mulai" class="mt-1 block w-full rounded-md border-gray-300">
                                    @error('jam_mulai') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Jam Selesai</label>
                                    <input type="time" wire:model="jam_selesai" class="mt-1 block w-full rounded-md border-gray-300">
                                    @error('jam_selesai') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <!-- Keterangan -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Keterangan / Alasan Lembur</label>
                                <textarea wire:model="keterangan" rows="2" placeholder="Tuliskan pekerjaan atau keperluan lembur..." class="mt-1 block w-full rounded-md border-gray-300"></textarea>
                                @error('keterangan') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <!-- Pilihan Karyawan Lembur -->
                            <div class="border-t border-gray-200 pt-4">
                                <div class="flex justify-between items-center mb-2">
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-800">Pilih Karyawan yang Lembur</label>
                                        <p class="text-xs text-gray-500">Pilih karyawan secara individual atau gunakan filter jabatan & Select All.</p>
                                    </div>
                                    <span class="text-xs font-semibold px-2.5 py-1 bg-indigo-100 text-indigo-800 rounded-full">
                                        {{ count($selected_employees) }} Terpilih
                                    </span>
                                </div>

                                @error('selected_employees') 
                                    <span class="text-red-500 text-xs block mb-2 font-medium">{{ $message }}</span> 
                                @enderror

                                <!-- Filter Jabatan & Search Box -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3 bg-gray-50 p-3 rounded-md border border-gray-200">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Filter Berdasarkan Jabatan:</label>
                                        <select wire:model.live="filter_position_id" class="block w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="">Semua Jabatan</option>
                                            @foreach($positions as $position)
                                                <option value="{{ $position->id }}">{{ $position->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Cari Nama Karyawan:</label>
                                        <input type="text" wire:model.live.debounce.250ms="search_employee" placeholder="Ketik nama..." class="block w-full text-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>

                                <!-- Select All Checkbox -->
                                <div class="flex items-center justify-between px-2 py-1.5 bg-gray-100 rounded mb-2">
                                    <label class="inline-flex items-center text-xs font-bold text-gray-700 cursor-pointer">
                                        <input type="checkbox" wire:model.live="selectAll" wire:click="toggleSelectAll" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 h-4 w-4 mr-2">
                                        Pilih Semua Karyawan (Hasil Filter)
                                    </label>
                                    <span class="text-xs text-gray-500">{{ $availableEmployees->count() }} karyawan ditemukan</span>
                                </div>

                                <!-- List Checkbox Karyawan (Scrollable Container) -->
                                <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-md p-2 divide-y divide-gray-100 bg-white">
                                    @forelse($availableEmployees as $emp)
                                        <label class="flex items-center justify-between p-2 hover:bg-indigo-50/50 rounded cursor-pointer transition">
                                            <div class="flex items-center space-x-2">
                                                <input type="checkbox" 
                                                    wire:model.live="selected_employees" 
                                                    value="{{ (string) $emp->id }}" 
                                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 h-4 w-4">
                                                <div>
                                                    <div class="text-sm font-medium text-gray-800">{{ $emp->name }}</div>
                                                    <div class="text-xs text-gray-500">{{ $emp->email }}</div>
                                                </div>
                                            </div>
                                            <span class="text-xs font-medium px-2 py-0.5 rounded bg-gray-100 text-gray-600">
                                                {{ $emp->position->name ?? '-' }}
                                            </span>
                                        </label>
                                    @empty
                                        <div class="p-4 text-center text-xs text-gray-400">
                                            Tidak ada karyawan yang sesuai filter.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 px-6 py-4 flex flex-row-reverse gap-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-md font-bold text-sm transition">
                            {{ $isEdit ? 'Simpan Perubahan' : 'Kirim Pengajuan Lembur' }}
                        </button>
                        <button type="button" wire:click="closeModal" class="bg-white border border-gray-300 hover:bg-gray-50 px-4 py-2 rounded-md font-bold text-sm text-gray-700 transition">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>