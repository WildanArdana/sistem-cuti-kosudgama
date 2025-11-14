<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\LeaveRequest;
use App\Models\LeaveQuota;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Enums\UserRole; // <-- 1. IMPORT DITAMBAHKAN

class LeaveRequestController extends Controller
{
    /**
     * Menampilkan Dashboard berdasarkan Role.
     */
    public function index()
    {
        $user = Auth::user();
        $myRequests = collect(); // 2. Default-kan data jadi collection kosong
        $myQuota = null;         // 3. Default-kan jadi null

        // 4. HANYA jalankan logika cuti jika user adalah KARYAWAN
        if ($user->role == UserRole::KARYAWAN) {
            
            $myRequests = $user->leaveRequests()->orderBy('created_at', 'desc')->get();
            $myQuota = $user->getCurrentQuota();

            // Jika user KARYAWAN belum punya jatah cuti tahun ini, buatkan.
            if (!$myQuota) {
                // Logika untuk libur bersama (misal ambil dari DB atau config)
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
        
        // 5. Kirim data ke view (data akan null/kosong jika bukan karyawan)
        return view('dashboard', compact('myRequests', 'myQuota'));
    }

    // Menampilkan form pengajuan cuti
    public function create()
    {
        return view('cuti.create');
    }

    // Menyimpan pengajuan cuti baru
    public function store(Request $request)
    {
        $request->validate([
            'leave_type' => 'required|string',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|min:10',
        ]);

        $user = Auth::user();
        $myQuota = $user->getCurrentQuota();

        // Hitung total hari (abaikan Sabtu-Minggu jika perlu)
        $period = CarbonPeriod::create($request->start_date, $request->end_date);
        $totalDays = 0;
        foreach ($period as $date) {
            if (!$date->isSaturday() && !$date->isSunday()) {
                $totalDays++;
            }
        }
        
        // Cek jika ini 'cuti' (bukan 'ijin')
        if ($request->leave_type == 'cuti') {
            // Cek sisa jatah cuti
            $sisaCuti = $myQuota->total_quota - $myQuota->used_quota;
            if ($totalDays > $sisaCuti) {
                return back()->withErrors(['error' => 'Jatah cuti Anda tidak mencukupi. Sisa cuti: ' . $sisaCuti . ' hari.']);
            }
        }
        
        // Jika lolos, simpan data
        LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_days' => $totalDays,
            'reason' => $request->reason,
            'status' => 'pending', // Status awal
        ]);

        return redirect()->route('dashboard')->with('success', 'Pengajuan cuti berhasil dikirim.');
    }
}