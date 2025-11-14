<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\LeaveRequest;
use App\Models\LeaveQuota;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Enums\UserRole; // <-- Import dari kode asli Anda
use App\Enums\LeaveStatus; // Import LeaveStatus
use Intervention\Image\Facades\Image; // Import Intervention Image
use Illuminate\Support\Facades\Storage; // Import Storage
use App\Models\Setting; // <-- 1. IMPORT MODEL SETTING (DARI PERBAIKAN)

class LeaveRequestController extends Controller
{
    /**
     * Menampilkan Dashboard berdasarkan Role.
     */
    public function index()
    {
        $user = Auth::user();
        $myRequests = collect(); // Default-kan data jadi collection kosong
        $myQuota = null;         // Default-kan jadi null
        $catatanPenting = null; // <-- 2. BUAT VARIABEL BARU (DARI PERBAIKAN)

        // HANYA jalankan logika cuti jika user adalah KARYAWAN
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

            // <-- 3. AMBIL DATA CATATAN DARI DB (DARI PERBAIKAN) -->
            $catatanPenting = Setting::where('key', 'catatan_penting_karyawan')->value('value');
        }
        
        // <-- 4. KIRIM CATATAN KE VIEW (DARI PERBAIKAN) -->
        return view('dashboard', compact('myRequests', 'myQuota', 'catatanPenting'));
    }

    /**
     * Menampilkan formulir pengajuan cuti.
     * (Metode ini dari kode asli Anda)
     */
    public function create()
    {
        return view('cuti.create');
    }

    /**
     * Menyimpan pengajuan cuti baru.
     * (Metode ini dari kode asli Anda)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $currentYear = now()->year;
        $leaveQuota = $user->leaveQuotas()->where('year', $currentYear)->first();

        // --- BLOK VALIDASI ---
        $request->validate([
            'leave_type' => 'required|string',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|min:10',
            'signature_mode' => ['required', 'string', 'in:draw,upload'],
            'signature_data' => ['required_if:signature_mode,draw', 'nullable', 'string'],
            'signature_file' => ['required_if:signature_mode,upload', 'nullable', 'image', 'mimes:png', 'max:2048'],
        ]);
        // --- AKHIR BLOK VALIDASI ---

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        // Hitung total hari, kecuali weekend (Sabtu & Minggu)
        $period = CarbonPeriod::create($startDate, $endDate);
        $totalDays = 0;
        foreach ($period as $date) {
            if ($date->isWeekday()) { // Hanya hitung hari kerja
                $totalDays++;
            }
        }

        // --- Logika Cek Jatah Cuti ---
        if ($request->leave_type == 'cuti') {
            if (!$leaveQuota) {
                return back()->withErrors(['error' => 'Anda tidak memiliki jatah cuti. Silakan hubungi SDM.']);
            }
            if (($leaveQuota->total_quota - $leaveQuota->used_quota) < $totalDays) {
                return back()->withErrors(['error' => 'Jatah cuti Anda tidak cukup. Sisa jatah: ' . ($leaveQuota->total_quota - $leaveQuota->used_quota) . ' hari.']);
            }
        }

        // --- Proses Tanda Tangan ---
        $signaturePath = null;
        if ($request->has('signature_data') && !empty($request->signature_data)) {
            // Tanda tangan dari signature pad (base64)
            $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $request->signature_data));
            $fileName = 'signatures/' . $user->id . '_' . time() . '.png';
            Storage::disk('public')->put($fileName, $imageData);
            $signaturePath = $fileName;
        } elseif ($request->hasFile('signature_file')) {
            // Tanda tangan dari upload file
            $file = $request->file('signature_file');
            $fileName = 'signatures/' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            // Simpan file asli ke 'public/signatures'
            $file->storeAs('signatures', $fileName, 'public');
            $signaturePath = 'signatures/' . $fileName;
        }

        $leaveRequest = LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type' => $request->leave_type,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'reason' => $request->reason,
            'status' => LeaveStatus::PENDING, // Default status
            'signature_path' => $signaturePath, // Simpan path tanda tangan
        ]);

        return redirect()->route('dashboard')->with('status', 'Pengajuan cuti/ijin berhasil dikirim dan sedang menunggu persetujuan Kepala Unit.');
    }
}