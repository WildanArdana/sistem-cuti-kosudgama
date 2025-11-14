<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Approval SDM') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="font-bold text-lg mb-4">Daftar Pengajuan Menunggu Approval Final</h3>
                    
                    @if(session('success'))
                        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-md">{{ session('success') }}</div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                             <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Karyawan</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Detail Ajuan</th>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Alasan</th>
                                    
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Info Jatah Cuti</th> 
                                    
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($requests as $request)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $request->user->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">Tipe: {{ $request->leave_type }}</div>
                                            <div class="text-sm text-gray-500">{{ $request->start_date->format('d M') }} - {{ $request->end_date->format('d M Y') }}</div>
                                            <div class="text-sm text-gray-500">Total: <strong>{{$request->total_days}} hari</strong></div>
                                        </td>
                                        <td class="px-6 py-4 max-w-xs truncate">{{ Str::limit($request->reason, 40) }}</td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @php
                                                // Ambil data kuota yg sudah kita load dari controller
                                                $quota = $request->user->leaveQuotas->first();
                                                $isCuti = $request->leave_type == 'cuti';
                                            @endphp

                                            @if ($isCuti && $quota)
                                                @php
                                                    $sisa = $quota->total_quota - $quota->used_quota;
                                                @endphp
                                                Sisa: <strong>{{ $sisa }} hari</strong>
                                                
                                                @if ($sisa < $request->total_days)
                                                    <div class="mt-1 px-2 py-0.5 inline-flex text-xs font-bold text-white bg-red-500 rounded-full">
                                                        JATAH TIDAK CUKUP
                                                    </div>
                                                @endif

                                            @elseif ($isCuti && !$quota)
                                                <span class="text-red-500">Data jatah tidak ada.</span>
                                            @else
                                                <span class="text-gray-500">(Tipe: Ijin)</span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <form action="{{ route('approval.sdm.approve', $request->id) }}" method="POST" class="inline" onsubmit="return confirm('Anda yakin ingin MENYETUJUI pengajuan ini?');">
                                                @csrf
                                                <button type="submit" class="text-green-600 hover:text-green-900 font-semibold">Setujui</button>
                                            </form>
                                            |
                                            <form action="{{ route('approval.sdm.reject', $request->id) }}" method="POST" class="inline" onsubmit="return confirm('Anda yakin ingin MENOLAK pengajuan ini?');">
                                                @csrf
                                                <input type="hidden" name="rejection_reason" value="Ditolak oleh SDM">
                                                <button type="submit" class="text-red-600 hover:text-red-900 font-semibold">Tolak</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">Tidak ada pengajuan untuk diproses.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>