<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if(Auth::user()->role == \App\Enums\UserRole::KARYAWAN)

                        @if($myQuota)
                        <div class="mb-6 p-4 bg-blue-100 border border-blue-300 rounded-md">
                            <h3 class="font-bold text-lg">Jatah Cuti Tahun {{ $myQuota->year }}</h3>
                            <p>Total Jatah: <strong>{{ $myQuota->total_quota }} hari</strong></p>
                            <p>Terpakai: <strong>{{ $myQuota->used_quota }} hari</strong></p>
                            <p class="text-xl font-bold">Sisa Cuti: <strong>{{ $myQuota->total_quota - $myQuota->used_quota }} hari</strong></p>
                            
                            <a href="{{ route('cuti.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-500">
                                Ajukan Cuti / Ijin Baru
                            </a>
                        </div>
                        @endif

                        @if($catatanPenting)
                        <div class="mb-6 p-6 bg-white border border-gray-200 rounded-lg shadow-sm">
                            <h3 class="font-bold text-lg mb-3 text-gray-800">Catatan Penting</h3>
                            <div class="prose prose-sm text-gray-600 max-w-none">
                                {!! nl2br(e($catatanPenting)) !!}
                            </div>
                        </div>
                        @endif

                        <h3 class="font-bold text-lg mb-4">Riwayat Pengajuan Saya</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">TIPE</th>
                                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">TANGGAL</th>
                                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">TOTAL HARI</th>
                                        <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">STATUS</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    
                                    @forelse ($myRequests as $request)
                                        <tr>
                                            <td class="px-6 py-4">{{ $request->leave_type }}</td>
                                            <td class="px-6 py-4">{{ $request->start_date->format('d M Y') }} - {{ $request->end_date->format('d M Y') }}</td>
                                            <td class="px-6 py-4">{{ $request->total_days }} hari</td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    @if($request->status == \App\Enums\LeaveStatus::APPROVED_HR) bg-green-100 text-green-800 
                                                    @elseif($request->status == \App\Enums\LeaveStatus::REJECTED) bg-red-100 text-red-800
                                                    @else bg-yellow-100 text-yellow-800 @endif">
                                                    {{ $request->status->value }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">Belum ada data pengajuan.</td>
                                        </tr>
                                    @endforelse </tbody>
                            </table>
                        </div>

                    @else
                        <h3 class="font-bold text-lg">Selamat Datang, {{ Auth::user()->name }}</h3>
                        <p class="mt-2">Anda login sebagai <strong>{{ Auth::user()->role->value }}</strong>. Silakan gunakan menu navigasi di atas untuk mengakses fitur Anda.</p>
                        
                        <div class="mt-6">
                            @if(Auth::user()->role == \App\Enums\UserRole::KEPALA_UNIT)
                                <a href="{{ route('approval.unit.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                                    Buka Halaman Approval Unit
                                </a>
                            @endif
                            @if(Auth::user()->role == \App\Enums\UserRole::SDM)
                                <a href="{{ route('approval.sdm.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                                    Buka Halaman Approval SDM
                                </a>
                            @endif
                             @if(Auth::user()->role == \App\Enums\UserRole::PENGURUS)
                                <a href="{{ route('report.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                                    Buka Halaman Laporan
                                </a>
                            @endif
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>