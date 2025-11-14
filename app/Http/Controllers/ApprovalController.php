<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Enums\LeaveStatus;
use Illuminate\Support\Facades\Auth; // <-- Pastikan Auth di-import

class ApprovalController extends Controller
{
    // Menampilkan daftar approval untuk Kepala Unit
    public function indexUnit()
    {
        // 1. Dapatkan Kepala Unit yang sedang login
        $kepalaUnit = Auth::user();
        
        // 2. Dapatkan unit dari Kepala Unit tersebut
        $unitUser = $kepalaUnit->unit;

        // 3. Jika Kepala Unit tidak punya unit, jangan tampilkan apa-apa
        if (!$unitUser) {
            $requests = collect(); // Kirim collection kosong
        } else {
            // 4. Jika punya unit, cari pengajuan yang:
            $requests = LeaveRequest::where('status', LeaveStatus::PENDING) // Statusnya 'pending'
                                    
                                      // DAN relasi 'user' (si pengaju) punya...
                                      ->whereHas('user', function ($query) use ($unitUser) {
                                          
                                          // ...'unit' yang SAMA dengan 'unit' Kepala Unit
                                          $query->where('unit', $unitUser);
                                      })
                                      ->with('user') // Ambil data user-nya
                                      ->get();
        }

        return view('approvals.unit_index', compact('requests'));
    }

    // Menampilkan daftar approval untuk SDM
    public function indexSdm()
    {
        $currentYear = now()->year;

        // Tampilkan pengajuan yang sudah disetujui Kepala Unit
        // Kita juga Eager Load data 'user' dan 'leaveQuotas' milik user tersebut
        // yang spesifik untuk tahun ini ($currentYear).
        $requests = LeaveRequest::where('status', LeaveStatus::APPROVED_HEAD)
                                ->with(['user' => function($query) use ($currentYear) {
                                    $query->with(['leaveQuotas' => function($q) use ($currentYear) {
                                        $q->where('year', $currentYear);
                                    }]);
                                }])
                                ->orderBy('created_at', 'asc')
                                ->get();
                                
        return view('approvals.sdm_index', compact('requests'));
    }

    // Aksi Kepala Unit: Setujui
    public function approveUnit($id)
    {
        $request = LeaveRequest::findOrFail($id);
        $request->update([
            'status' => LeaveStatus::APPROVED_HEAD,
            'approved_by_head_id' => Auth::id(),
        ]);
        return back()->with('success', 'Pengajuan disetujui, menunggu approval SDM.');
    }

    // Aksi Kepala Unit: Tolak
    public function rejectUnit(Request $req, $id)
    {
        $request = LeaveRequest::findOrFail($id);
        $request->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_head_id' => Auth::id(),
            'rejection_reason' => $req->input('rejection_reason', 'Ditolak oleh Kepala Unit'),
        ]);
        return back()->with('success', 'Pengajuan ditolak.');
    }

    // Aksi SDM: Setujui (Final)
    public function approveSdm($id)
    {
        $request = LeaveRequest::findOrFail($id);
        
        // Logika Bisnis Penting: Potong Jatah Cuti
        if ($request->leave_type == 'cuti') {
            $quota = $request->user->getCurrentQuota();
            if ($quota) {
                $quota->increment('used_quota', $request->total_days);
            }
        }

        $request->update([
            'status' => LeaveStatus::APPROVED_HR,
            'approved_by_hr_id' => Auth::id(),
        ]);
        
        // (Di sini Anda bisa kirim email notifikasi ke karyawan)
        return back()->with('success', 'Pengajuan disetujui (Final). Jatah cuti telah dipotong.');
    }

    // Aksi SDM: Tolak
    public function rejectSdm(Request $req, $id)
    {
        $request = LeaveRequest::findOrFail($id);
        $request->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_hr_id' => Auth::id(),
            'rejection_reason' => $req->input('rejection_reason', 'Ditolak oleh SDM'),
        ]);
        return back()->with('success', 'Pengajuan ditolak.');
    }
}