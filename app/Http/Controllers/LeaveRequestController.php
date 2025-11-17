<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\LeaveRequest;
use App\Models\PartialLeaveRequest; // <-- Pastikan ini ada
use App\Models\PurchaseRequisition; // <-- Pastikan ini ada
use App\Models\LeaveQuota;
use App\Models\Setting;
use App\Enums\UserRole;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class LeaveRequestController extends Controller
{
    /**
     * Menampilkan Dashboard berdasarkan Role.
     */
    public function index()
    {
        $user = Auth::user();
        $myRequests = collect();
        $myPartialRequests = collect();
        $myPurchaseRequests = collect(); // <-- 1. Inisialisasi variabel di sini
        $myQuota = null;

        // Ambil data catatan penting untuk SEMUA role
        $catatanPenting = Setting::where('key', 'catatan_penting_karyawan')->value('value');

        if ($user->role == UserRole::KARYAWAN) {
            
            $myRequests = $user->leaveRequests()->orderBy('created_at', 'desc')->get();
            $myPartialRequests = $user->partialLeaveRequests()->orderBy('created_at', 'desc')->get();
            
            // <-- 2. INI ADALAH BARIS YANG HILANG DARI KODE ANDA -->
            $myPurchaseRequests = $user->purchaseRequisitions()->with('items')->orderBy('created_at', 'desc')->get();
            
            $myQuota = $user->getCurrentQuota();
            if (!$myQuota) {
                // Logika untuk libur bersama
                $liburBersama = 5; // Asumsi ada 5 hari libur bersama
                $jatahAwal = 12 - $liburBersama;

                $myQuota = LeaveQuota::create([
                    'user_id' => $user->id,
                    'year' => now()->year,
                    'total_quota' => $jatahAwal,
                    'used_quota' => 0,
                ]);
            }
        }
        
        // <-- 3. Kirim variabel baru ke view -->
        return view('dashboard', compact(
            'myRequests', 
            'myQuota', 
            'catatanPenting', 
            'myPartialRequests', 
            'myPurchaseRequests' // Pastikan ada di sini
        ));
    }

    /**
     * Menampilkan form pengajuan cuti
     */
    public function create()
    {
        return view('cuti.create');
    }

    /**
     * Menyimpan pengajuan cuti baru
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'leave_type' => ['required', 'string', 'in:cuti,ijin'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10'],
            'signature_mode' => ['required', 'string', 'in:draw,upload'],
            'signature_data' => ['required_if:signature_mode,draw', 'nullable', 'string'],
            'signature_file' => ['required_if:signature_mode,upload', 'nullable', 'image', 'mimes:png', 'max:2048'],
        ]);

        $myQuota = $user->getCurrentQuota();

        // Hitung total hari (abaikan Sabtu-Minggu jika perlu)
        $period = CarbonPeriod::create($request->start_date, $request->end_date);
        $totalDays = 0;
        foreach ($period as $date) {
            if (!$date->isSaturday() && !$date->isSunday()) {
                $totalDays++;
            }
        }
        
        if ($request->leave_type == 'cuti') {
            $sisaCuti = $myQuota->total_quota - $myQuota->used_quota;
            if ($totalDays > $sisaCuti) {
                return back()->withErrors(['error' => 'Jatah cuti Anda tidak mencukupi. Sisa cuti: ' . $sisaCuti . ' hari.']);
            }
        }
        
        // --- Proses Tanda Tangan ---
        $signaturePath = null;
        if ($request->signature_mode == 'draw' && $request->has('signature_data') && !empty($request->signature_data)) {
            $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $request->signature_data));
            $fileName = 'signatures/leave_' . $user->id . '_' . time() . '.png';
            Storage::disk('public')->put($fileName, $imageData);
            $signaturePath = $fileName;
        } elseif ($request->signature_mode == 'upload' && $request->hasFile('signature_file')) {
            $path = $request->file('signature_file')->store('public/signatures');
            $signaturePath = str_replace('public/', '', $path);
        }

        // Jika lolos, simpan data
        $leaveRequest = LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_days' => $totalDays,
            'reason' => $request->reason,
            'status' => 'pending', // Status awal
            'signature_path' => $signaturePath,
        ]);

        // Kirim Notifikasi ke Kepala Unit
        try {
            $kepalaUnit = User::where('role', UserRole::KEPALA_UNIT)
                              ->where('unit', $user->unit)
                              ->first();
            
            if ($kepalaUnit) {
                $kepalaUnit->notify(new PengajuanStatusNotification(
                    'Pengajuan Cuti Harian baru dari ' . $user->name,
                    route('approval.unit.index')
                ));
            }
        } catch (\Exception $e) {
            // Tangani error jika notifikasi gagal (opsional)
        }

        return redirect()->route('dashboard')->with('success', 'Pengajuan cuti berhasil dikirim.');
    }
}