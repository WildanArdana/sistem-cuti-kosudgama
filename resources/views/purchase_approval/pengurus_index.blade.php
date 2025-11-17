<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Approval Pembelian Barang (Pengurus)') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    
                    @if(session('success'))
                        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-md">{{ session('success') }}</div>
                    @endif
                    <x-input-error :messages="$errors->get('rejection_reason')" class="mb-4 p-4 bg-red-100 text-red-800 rounded-md" />

                    <h3 class="font-bold text-lg mb-4">Daftar Permohonan Menunggu Approval Final (Pengurus)</h3>
                    
                    <div class="space-y-6">
                        @forelse ($requests as $request)
                            <div class="p-4 border rounded-lg shadow-sm">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-semibold">{{ $request->user->name }} ({{ $request->user->unit?->value }})</h4>
                                        <p class="text-sm text-gray-600">Tgl Ajuan: {{ $request->requisition_date->format('d M Y') }}</p>
                                        <p class="text-sm text-gray-800 font-medium">No. Surat: {{ $request->requisition_number ?? 'N/A' }}</p>
                                        @if($request->signature_path)
                                            <a href="{{ Storage::url($request->signature_path) }}" target="_blank" class="text-xs text-blue-500 hover:underline">(Lihat TTD Pemohon)</a>
                                        @endif
                                    </div>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        {{ $request->status }}
                                    </span>
                                </div>
                                
                                <table class="min-w-full divide-y divide-gray-200 mt-4 text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Barang</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Perkiraan Harga</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @foreach($request->items as $item)
                                        <tr>
                                            <td class="px-4 py-2">{{ $item->nama_barang }}</td>
                                            <td class="px-4 py-2">{{ $item->jumlah_barang }}</td>
                                            <td class="px-4 py-2">Rp {{ number_format($item->perkiraan_harga, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2">{{ $item->keterangan ?? '-' }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                <div class="mt-4 flex flex-col md:flex-row justify-end items-center gap-4">
                                    <form method="POST" action="{{ route('purchase.approval.pengurus.reject', $request->id) }}" 
                                          onsubmit="return getRejectionReason(event, 'reason-{{ $request->id }}')">
                                        @csrf
                                        <input type="hidden" name="rejection_reason" id="reason-{{ $request->id }}" value="">
                                        <button type="submit" class="w-full text-red-600 hover:text-red-900 font-semibold text-sm">Tolak</button>
                                    </form>

                                    <form method="POST" action="{{ route('purchase.approval.pengurus.approve', $request->id) }}" 
                                          onsubmit="return confirm('Anda yakin ingin MENYETUJUI permohonan ini? Ini adalah persetujuan final.');">
                                        @csrf
                                        <x-primary-button>
                                            Setujui (Final)
                                        </x-primary-button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-500">Tidak ada permohonan pembelian untuk diproses.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function getRejectionReason(event, inputId) {
            const reason = prompt('Harap masukkan alasan penolakan (wajib diisi):');
            if (reason === null) {
                event.preventDefault(); return false;
            }
            if (reason.trim() === '') {
                alert('Alasan penolakan tidak boleh kosong.');
                event.preventDefault(); return false;
            }
            document.getElementById(inputId).value = reason;
            return true;
        }
    </script>
    @endpush
</x-app-layout>