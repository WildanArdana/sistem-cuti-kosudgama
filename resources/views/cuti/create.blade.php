<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Formulir Pengajuan Cuti / Ijin Karyawan') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 md:p-8 text-gray-900">
                    
                    <x-auth-session-status class="mb-4" :status="session('status')" />
                    <x-input-error :messages="$errors->get('error')" class="mb-4 p-4 bg-red-100 text-red-800 rounded-md" />
                    
                    <form method="POST" action="{{ route('cuti.store') }}">
                        @csrf

                        <div>
                            <x-input-label for="name" :value="__('Nama Karyawan')" />
                            <x-text-input id="name" class="block mt-1 w-full bg-gray-100" 
                                          type="text" 
                                          :value="Auth::user()->name" 
                                          readonly disabled />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="unit_kerja" :value="__('Unit Kerja')" />
                            <x-text-input id="unit_kerja" class="block mt-1 w-full bg-gray-100" 
                                          type="text" 
                                          :value="ucwords(str_replace('_', ' ', Auth::user()->unit?->value ?? 'N/A'))" 
                                          readonly disabled />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="tgl_pengajuan" :value="__('Tgl Pengajuan Cuti atau Ijin')" />
                            <x-text-input id="tgl_pengajuan" class="block mt-1 w-full bg-gray-100" 
                                          type="text" 
                                          :value="now()->format('d F Y')" 
                                          readonly disabled />
                        </div>

                        <div class="mt-4">
                            <x-input-label :value="__('Mengajukan (centang salah satu)')" class="font-medium" />
                            <div class="mt-2 space-y-2 sm:space-y-0 sm:flex sm:space-x-6">
                                <label for="type_cuti" class="flex items-center cursor-pointer">
                                    <input id="type_cuti" type="radio" name="leave_type" value="cuti" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" {{ old('leave_type') == 'cuti' ? 'checked' : '' }} required>
                                    <span class="ms-2 text-sm text-gray-700">Cuti</span>
                                </label>
                                <label for="type_ijin" class="flex items-center cursor-pointer">
                                    <input id="type_ijin" type="radio" name="leave_type" value="ijin" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" {{ old('leave_type') == 'ijin' ? 'checked' : '' }} required>
                                    <span class="ms-2 text-sm text-gray-700">Ijin tidak masuk kerja</span>
                                </label>
                            </div>
                            <x-input-error :messages="$errors->get('leave_type')" class="mt-2" />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="start_date" :value="__('Hari & Tanggal Cuti (Mulai)')" />
                            <x-text-input id="start_date" class="block mt-1 w-full" type="date" name="start_date" :value="old('start_date')" required />
                            <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="end_date" :value="__('Hari & Tanggal Cuti (Selesai)')" />
                            <x-text-input id="end_date" class="block mt-1 w-full" type="date" name="end_date" :value="old('end_date')" required />
                            <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                        </div>
                        
                        <div class="mt-4">
                            <x-input-label for="reason" :value="__('Untuk Kepentingan')" />
                            <textarea id="reason" name="reason" rows="4" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>{{ old('reason') }}</textarea>
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        </div>

                        <div class="mt-6 border-t pt-6">
                            <x-input-label :value="__('Yang Mengajukan Cuti (Nama Terang)')" />
                            <x-text-input class="block mt-1 w-full bg-gray-100" 
                                          type="text" 
                                          :value="Auth::user()->name" 
                                          readonly disabled />
                            <p class="mt-2 text-xs text-gray-500">
                                *Dengan menekan tombol "Kirim Pengajuan", Anda dianggap telah menandatangani formulir ini secara digital.
                            </p>
                        </div>
                        <div class="flex items-center justify-end mt-6">
                            <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">
                                Batal
                            </a>

                            <x-primary-button>
                                {{ __('Kirim Pengajuan') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>