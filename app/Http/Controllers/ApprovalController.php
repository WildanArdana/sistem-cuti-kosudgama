<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Models\PartialLeaveRequest;
use App\Enums\LeaveStatus;
use Illuminate\Support\Facades\Auth;
use App\Notifications\PengajuanStatusNotification;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log; // Ditambahkan untuk error handling

class ApprovalController extends Controller
{
    /**
     * [DIPULIHKAN] Menampilkan daftar approval untuk Kepala Unit
     */
    public function indexUnit()
    {
        $kepalaUnit = Auth::user();
        $unitUser = $kepalaUnit->unit;

        if (!$unitUser) {
            $requests = collect();
            $partialRequests = collect();
        } else {
            // Ambil Cuti Harian
            $requests = LeaveRequest::where('status', LeaveStatus::PENDING)
                                      ->whereHas('user', function ($query) use ($unitUser) {
                                          $query->where('unit', $unitUser);
                                      })
                                      ->with('user.absenteeRecord') // Muat data absensi
                                      ->get();
            
            // Ambil Izin Meninggalkan Tempat
            $partialRequests = PartialLeaveRequest::where('status', LeaveStatus::PENDING)
                                      ->whereHas('user', function ($query) use ($unitUser) {
                                          $query->where('unit', $unitUser);
                                      })
                                      ->with('user')
                                      ->get();
        }

        return view('approvals.unit_index', compact('requests', 'partialRequests'));
    }

    /**
     * [DIPULIHKAN] Menampilkan daftar approval untuk SDM
     */
    public function indexSdm()
    {
        $currentYear = now()->year;

        // Ambil Cuti Harian
        $requests = LeaveRequest::where('status', LeaveStatus::APPROVED_HEAD)
                                ->with(['user' => function($query) use ($currentYear) {
                                    $query->with(['leaveQuotas' => function($q) use ($currentYear) {
                                        $q->where('year', $currentYear);
                                    }, 'absenteeRecord']);
                                }])
                                ->orderBy('created_at', 'asc')
                                ->get();
        
        // Ambil Izin Meninggalkan Tempat
        $partialRequests = PartialLeaveRequest::where('status', LeaveStatus::APPROVED_HEAD)
                                ->with('user')
                                ->orderBy('created_at', 'asc')
                                ->get();
                                
        return view('approvals.sdm_index', compact('requests', 'partialRequests'));
    }

    /**
     * Halaman Approval Pengurus
     */
    public function indexPengurus()
    {
        $requests = LeaveRequest::where('status', LeaveStatus::APPROVED_SDM)
                                ->with('user', 'approverUnit', 'approverSdm')
                                ->orderBy('created_at', 'asc')
                                ->get();
        
        $partialRequests = PartialLeaveRequest::where('status', LeaveStatus::APPROVED_SDM)
                                ->with('user', 'approverUnit', 'approverSdm')
                                ->orderBy('created_at', 'asc')
                                ->get();
                                
        return view('approvals.pengurus_index', compact('requests', 'partialRequests'));
    }

    // --- Fungsi simpan TTD (Helper) ---
    private function saveSignature($signatureData, $prefix)
    {
        $signaturePath = null;
        if ($signatureData && !empty($signatureData)) {
            $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $signatureData));
            $fileName = 'signatures/' . $prefix . '_' . Auth::id() . '_' . time() . '.png';
            Storage::disk('public')->put($fileName, $imageData);
            $signaturePath = $fileName;
        }
        return $signaturePath;
    }


    // === CUTI HARIAN ===

    public function approveUnit(Request $request, $id)
    {
        $request->validate(['signature_data' => 'required|string']);
        $signaturePath = $this->saveSignature($request->signature_data, 'unit_leave');

        $leaveRequest = LeaveRequest::findOrFail($id);
        $leaveRequest->update([
            'status' => LeaveStatus::APPROVED_HEAD,
            'approved_by_head_id' => Auth::id(),
            'signature_path_unit' => $signaturePath,
        ]);

        try {
            $leaveRequest->user->notify(new PengajuanStatusNotification('Pengajuan Cuti Harian Anda disetujui Kepala Unit (menunggu SDM).', route('dashboard'), 'info'));
            $sdmUsers = User::where('role', UserRole::SDM)->get();
            Notification::send($sdmUsers, new PengajuanStatusNotification('Cuti dari ' . $leaveRequest->user->name . ' butuh approval final Anda.', route('approval.sdm.index')));
        } catch (\Exception $e) { Log::error('Notif error approveUnit: ' . $e->getMessage()); }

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
            $leaveRequest->user->notify(new PengajuanStatusNotification('Pengajuan Cuti Harian Anda DITOLAK oleh Kepala Unit.', route('dashboard'), 'danger'));
        } catch (\Exception $e) { Log::error('Notif error rejectUnit: ' . $e->getMessage()); }

        return back()->with('success', 'Pengajuan ditolak dengan catatan.');
    }

    public function approveSdm(Request $request, $id)
    {
        $request->validate(['signature_data' => 'required|string']);
        $signaturePath = $this->saveSignature($request->signature_data, 'sdm_leave');

        $leaveRequest = LeaveRequest::findOrFail($id);
        
        $leaveRequest->update([
            'status' => LeaveStatus::APPROVED_SDM,
            'approved_by_hr_id' => Auth::id(),
            'signature_path_sdm' => $signaturePath,
        ]);
        
        try {
            $leaveRequest->user->notify(new PengajuanStatusNotification('Pengajuan Cuti Harian Anda disetujui SDM (menunggu Pengurus).', route('dashboard'), 'info'));
            $pengurusUsers = User::where('role', UserRole::PENGURUS)->get();
            Notification::send($pengurusUsers, new PengajuanStatusNotification('Cuti dari ' . $leaveRequest->user->name . ' butuh approval final Anda.', route('approval.pengurus.index')));
        } catch (\Exception $e) { Log::error('Notif error approveSdm: ' . $e->getMessage()); }

        return back()->with('success', 'Pengajuan disetujui, diteruskan ke Pengurus.');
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
            $leaveRequest->user->notify(new PengajuanStatusNotification('Pengajuan Cuti Harian Anda DITOLAK oleh SDM.', route('dashboard'), 'danger'));
        } catch (\Exception $e) { Log::error('Notif error rejectSdm: ' . $e->getMessage()); }

        return back()->with('success', 'Pengajuan ditolak dengan catatan.');
    }

    public function approvePengurus(Request $request, $id)
    {
        $request->validate(['signature_data' => 'required|string']);
        $signaturePath = $this->saveSignature($request->signature_data, 'pengurus_leave');

        $leaveRequest = LeaveRequest::findOrFail($id);
        
        if ($leaveRequest->leave_type == 'cuti') {
            $quota = $leaveRequest->user->getCurrentQuota();
            if ($quota) {
                $quota->increment('used_quota', $leaveRequest->total_days);
            }
        }
        
        $leaveRequest->update([
            'status' => LeaveStatus::APPROVED_HR,
            'approved_by_pengurus_id' => Auth::id(),
            'signature_path_pengurus' => $signaturePath,
        ]);
        
        try {
            $leaveRequest->user->notify(new PengajuanStatusNotification('Pengajuan Cuti Harian Anda telah DISETUJUI (Final).', route('dashboard'), 'success'));
        } catch (\Exception $e) { Log::error('Notif error approvePengurus: ' . $e->getMessage()); }

        return back()->with('success', 'Pengajuan disetujui (Final). Jatah cuti telah dipotong.');
    }

    public function rejectPengurus(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $leaveRequest = LeaveRequest::findOrFail($id);
        $leaveRequest->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_pengurus_id' => Auth::id(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        try {
            $leaveRequest->user->notify(new PengajuanStatusNotification('Pengajuan Cuti Harian Anda DITOLAK oleh Pengurus.', route('dashboard'), 'danger'));
        } catch (\Exception $e) { Log::error('Notif error rejectPengurus: ' . $e->getMessage()); }

        return back()->with('success', 'Pengajuan ditolak dengan catatan.');
    }


    // === IZIN MENINGGALKAN TEMPAT ===

    public function approveUnitPartial(Request $request, $id)
    {
        $request->validate(['signature_data' => 'required|string']);
        $signaturePath = $this->saveSignature($request->signature_data, 'unit_partial');
        
        $partialRequest = PartialLeaveRequest::findOrFail($id);
        $partialRequest->update([
            'status' => LeaveStatus::APPROVED_HEAD,
            'approved_by_head_id' => Auth::id(),
            'signature_path_unit' => $signaturePath,
        ]);

        try {
            $partialRequest->user->notify(new PengajuanStatusNotification('Izin Tempat Anda disetujui Kepala Unit (menunggu SDM).', route('dashboard'), 'info'));
            $sdmUsers = User::where('role', UserRole::SDM)->get();
            Notification::send($sdmUsers, new PengajuanStatusNotification('Izin Tempat dari ' . $partialRequest->user->name . ' butuh approval final Anda.', route('approval.sdm.index')));
        } catch (\Exception $e) { Log::error('Notif error approveUnitPartial: ' . $e->getMessage()); }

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
            $partialRequest->user->notify(new PengajuanStatusNotification('Izin Tempat Anda DITOLAK oleh Kepala Unit.', route('dashboard'), 'danger'));
        } catch (\Exception $e) { Log::error('Notif error rejectUnitPartial: ' . $e->getMessage()); }

        return back()->with('success', 'Izin ditolak dengan catatan.');
    }

    public function approveSdmPartial(Request $request, $id)
    {
        $request->validate(['signature_data' => 'required|string']);
        $signaturePath = $this->saveSignature($request->signature_data, 'sdm_partial');

        $partialRequest = PartialLeaveRequest::findOrFail($id);
        $partialRequest->update([
            'status' => LeaveStatus::APPROVED_SDM,
            'approved_by_hr_id' => Auth::id(),
            'signature_path_sdm' => $signaturePath,
        ]);
        
        try {
            $partialRequest->user->notify(new PengajuanStatusNotification('Izin Tempat Anda disetujui SDM (menunggu Pengurus).', route('dashboard'), 'info'));
            $pengurusUsers = User::where('role', UserRole::PENGURUS)->get();
            Notification::send($pengurusUsers, new PengajuanStatusNotification('Izin Tempat dari ' . $partialRequest->user->name . ' butuh approval final Anda.', route('approval.pengurus.index')));
        } catch (\Exception $e) { Log::error('Notif error approveSdmPartial: ' . $e->getMessage()); }

        return back()->with('success', 'Izin disetujui, diteruskan ke Pengurus.');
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
            $partialRequest->user->notify(new PengajuanStatusNotification('Izin Tempat Anda DITOLAK oleh SDM.', route('dashboard'), 'danger'));
        } catch (\Exception $e) { Log::error('Notif error rejectSdmPartial: ' . $e->getMessage()); }

        return back()->with('success', 'Izin ditolak dengan catatan.');
    }

    public function approvePengurusPartial(Request $request, $id)
    {
        $request->validate(['signature_data' => 'required|string']);
        $signaturePath = $this->saveSignature($request->signature_data, 'pengurus_partial');

        $partialRequest = PartialLeaveRequest::findOrFail($id);
        $partialRequest->update([
            'status' => LeaveStatus::APPROVED_HR,
            'approved_by_pengurus_id' => Auth::id(),
            'signature_path_pengurus' => $signaturePath,
        ]);
        
        try {
            $partialRequest->user->notify(new PengajuanStatusNotification('Izin Tempat Anda telah DISETUJUI (Final).', route('dashboard'), 'success'));
        } catch (\Exception $e) { Log::error('Notif error approvePengurusPartial: ' . $e->getMessage()); }

        return back()->with('success', 'Izin disetujui (Final).');
    }

    public function rejectPengurusPartial(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);
        $partialRequest = PartialLeaveRequest::findOrFail($id);
        $partialRequest->update([
            'status' => LeaveStatus::REJECTED,
            'approved_by_pengurus_id' => Auth::id(),
            'rejection_reason' => $request->input('rejection_reason'),
        ]);

        try {
            $partialRequest->user->notify(new PengajuanStatusNotification('Izin Tempat Anda DITOLAK oleh Pengurus.', route('dashboard'), 'danger'));
        } catch (\Exception $e) { Log::error('Notif error rejectPengurusPartial: ' . $e->getMessage()); }

        return back()->with('success', 'Izin ditolak dengan catatan.');
    }
}