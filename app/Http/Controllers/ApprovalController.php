<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Models\PartialLeaveRequest;
use App\Enums\LeaveStatus;
use Illuminate\Support\Facades\Auth;
use App\Notifications\PengajuanStatusNotification; // <-- Import Notifikasi
use App\Models\User; // <-- Import User
use App\Enums\UserRole; // <-- Import Role
use Illuminate\Support\Facades\Notification; // <-- Import Fassad Notifikasi

class ApprovalController extends Controller
{
    // ... (metode indexUnit() dan indexSdm() Anda biarkan apa adanya) ...
    public function indexUnit()
    {
        $kepalaUnit = Auth::user();
        $unitUser = $kepalaUnit->unit;
        if (!$unitUser) {
            $requests = collect();
            $partialRequests = collect();
        } else {
            $requests = LeaveRequest::where('status', LeaveStatus::PENDING)
                                      ->whereHas('user', function ($query) use ($unitUser) { $query->where('unit', $unitUser); })
                                      ->with('user.absenteeRecord') // Ambil juga rekap absensi
                                      ->get();
            $partialRequests = PartialLeaveRequest::where('status', LeaveStatus::PENDING)
                                      ->whereHas('user', function ($query) use ($unitUser) { $query->where('unit', $unitUser); })
                                      ->with('user')
                                      ->get();
        }
        return view('approvals.unit_index', compact('requests', 'partialRequests'));
    }
    public function indexSdm()
    {
        $currentYear = now()->year;
        $requests = LeaveRequest::where('status', LeaveStatus::APPROVED_HEAD)
                                ->with(['user' => function($query) use ($currentYear) {
                                    $query->with(['leaveQuotas' => function($q) use ($currentYear) {
                                        $q->where('year', $currentYear);
                                    }, 'absenteeRecord']);
                                }])
                                ->orderBy('created_at', 'asc')
                                ->get();
        $partialRequests = PartialLeaveRequest::where('status', LeaveStatus::APPROVED_HEAD)
                                ->with('user')
                                ->orderBy('created_at', 'asc')
                                ->get();
        return view('approvals.sdm_index', compact('requests', 'partialRequests'));
    }


    // === CUTI HARIAN ===

    public function approveUnit($id)
    {
        $request = LeaveRequest::findOrFail($id);
        $request->update([
            'status' => LeaveStatus::APPROVED_HEAD,
            'approved_by_head_id' => Auth::id(),
        ]);

        try {
            // Notif ke Karyawan
            $request->user->notify(new PengajuanStatusNotification(
                'Pengajuan Cuti Harian Anda disetujui Kepala Unit (menunggu SDM).',
                route('dashboard'), 'info'
            ));
            
            // Notif ke SEMUA SDM
            $sdmUsers = User::where('role', UserRole::SDM)->get();
            Notification::send($sdmUsers, new PengajuanStatusNotification(
                'Cuti dari ' . $request->user->name . ' butuh approval final Anda.',
                route('approval.sdm.index')
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Pengajuan disetujui, menunggu approval SDM.');
    }

    public function rejectUnit(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $leaveRequest = LeaveRequest::findOrFail($id);
        $leaveRequest->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_head_id' => Auth::id(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        try {
            // Notif ke Karyawan
            $leaveRequest->user->notify(new PengajuanStatusNotification(
                'Pengajuan Cuti Harian Anda DITOLAK oleh Kepala Unit.',
                route('dashboard'), 'danger'
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Pengajuan ditolak dengan catatan.');
    }

    public function approveSdm($id)
    {
        $request = LeaveRequest::findOrFail($id);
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
        
        try {
            // Notif ke Karyawan
            $request->user->notify(new PengajuanStatusNotification(
                'Pengajuan Cuti Harian Anda telah DISETUJUI (Final).',
                route('dashboard'), 'success'
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Pengajuan disetujui (Final). Jatah cuti telah dipotong.');
    }

    public function rejectSdm(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $leaveRequest = LeaveRequest::findOrFail($id);
        $leaveRequest->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_hr_id' => Auth::id(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        try {
            // Notif ke Karyawan
            $leaveRequest->user->notify(new PengajuanStatusNotification(
                'Pengajuan Cuti Harian Anda DITOLAK oleh SDM.',
                route('dashboard'), 'danger'
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Pengajuan ditolak dengan catatan.');
    }

    // === IZIN MENINGGALKAN TEMPAT ===

    public function approveUnitPartial($id)
    {
        $request = PartialLeaveRequest::findOrFail($id);
        $request->update([
            'status' => LeaveStatus::APPROVED_HEAD,
            'approved_by_head_id' => Auth::id(),
        ]);

        try {
            // Notif ke Karyawan
            $request->user->notify(new PengajuanStatusNotification(
                'Izin Tempat Anda disetujui Kepala Unit (menunggu SDM).',
                route('dashboard'), 'info'
            ));
            
            // Notif ke SEMUA SDM
            $sdmUsers = User::where('role', UserRole::SDM)->get();
            Notification::send($sdmUsers, new PengajuanStatusNotification(
                'Izin Tempat dari ' . $request->user->name . ' butuh approval final Anda.',
                route('approval.sdm.index')
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Izin disetujui, menunggu approval SDM.');
    }

    public function rejectUnitPartial(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $partialRequest = PartialLeaveRequest::findOrFail($id);
        $partialRequest->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_head_id' => Auth::id(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        try {
            // Notif ke Karyawan
            $partialRequest->user->notify(new PengajuanStatusNotification(
                'Izin Tempat Anda DITOLAK oleh Kepala Unit.',
                route('dashboard'), 'danger'
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Izin ditolak dengan catatan.');
    }

    public function approveSdmPartial($id)
    {
        $request = PartialLeaveRequest::findOrFail($id);
        $request->update([
            'status' => LeaveStatus::APPROVED_HR,
            'approved_by_hr_id' => Auth::id(),
        ]);
        
        try {
            // Notif ke Karyawan
            $request->user->notify(new PengajuanStatusNotification(
                'Izin Tempat Anda telah DISETUJUI (Final).',
                route('dashboard'), 'success'
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Izin disetujui (Final).');
    }

    public function rejectSdmPartial(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $partialRequest = PartialLeaveRequest::findOrFail($id);
        $partialRequest->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_hr_id' => Auth::id(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        try {
            // Notif ke Karyawan
            $partialRequest->user->notify(new PengajuanStatusNotification(
                'Izin Tempat Anda DITOLAK oleh SDM.',
                route('dashboard'), 'danger'
            ));
        } catch (\Exception $e) {}

        return back()->with('success', 'Izin ditolak dengan catatan.');
    }
}