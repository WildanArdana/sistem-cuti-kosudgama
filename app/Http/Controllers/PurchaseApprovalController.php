<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Enums\UserRole;
use App\Notifications\PengajuanStatusNotification;

class PurchaseApprovalController extends Controller
{
    // --- LANGKAH 1: KEPALA UNIT ---
    public function indexUnit()
    {
        $unit = Auth::user()->unit;
        $requests = PurchaseRequisition::where('status', 'pending_unit')
            ->whereHas('user', function ($query) use ($unit) {
                $query->where('unit', $unit);
            })
            ->with('user', 'items')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('purchase_approval.unit_index', compact('requests'));
    }

    public function approveUnit($id)
    {
        $requisition = PurchaseRequisition::findOrFail($id);
        $requisition->update([
            'status' => 'pending_sdm',
            'approved_by_unit_id' => Auth::id(),
        ]);

        // Notif ke Karyawan
        $requisition->user->notify(new PengajuanStatusNotification(
            'Permohonan Pembelian Anda disetujui Kepala Unit (menunggu SDM).',
            route('dashboard'), 'info'
        ));
        
        // Notif ke SEMUA SDM
        $sdmUsers = User::where('role', UserRole::SDM)->get();
        Notification::send($sdmUsers, new PengajuanStatusNotification(
            'Permohonan Pembelian dari ' . $requisition->user->name . ' butuh approval Anda.',
            route('purchase.approval.sdm.index')
        ));
        
        return back()->with('success', 'Permohonan disetujui, diteruskan ke SDM.');
    }

    // --- LANGKAH 2: SDM (Mengisi Nomor) ---
    public function indexSdm()
    {
        $requests = PurchaseRequisition::where('status', 'pending_sdm')
            ->with('user', 'items')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('purchase_approval.sdm_index', compact('requests'));
    }

    public function approveSdm(Request $request, $id)
    {
        // Fitur khusus SDM: Validasi Nomor
        $request->validate(['requisition_number' => 'required|string|max:100']);

        $requisition = PurchaseRequisition::findOrFail($id);
        $requisition->update([
            'status' => 'pending_pengurus',
            'requisition_number' => $request->requisition_number, // Simpan Nomor
            'approved_by_sdm_id' => Auth::id(),
        ]);

        // Notif ke Karyawan
        $requisition->user->notify(new PengajuanStatusNotification(
            'Permohonan Pembelian Anda disetujui SDM (menunggu Pengurus).',
            route('dashboard'), 'info'
        ));

        // Notif ke SEMUA Pengurus
        $pengurusUsers = User::where('role', UserRole::PENGURUS)->get();
        Notification::send($pengurusUsers, new PengajuanStatusNotification(
            'Permohonan Pembelian dari ' . $requisition->user->name . ' butuh approval final Anda.',
            route('purchase.approval.pengurus.index')
        ));

        return back()->with('success', 'Permohonan disetujui dan diberi nomor, diteruskan ke Pengurus.');
    }

    // --- LANGKAH 3: PENGURUS (Approval Final) ---
    public function indexPengurus()
    {
        $requests = PurchaseRequisition::where('status', 'pending_pengurus')
            ->with('user', 'items')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('purchase_approval.pengurus_index', compact('requests'));
    }

    public function approvePengurus($id)
    {
        $requisition = PurchaseRequisition::findOrFail($id);
        $requisition->update([
            'status' => 'approved',
            'approved_by_pengurus_id' => Auth::id(),
        ]);

        // Notif ke Karyawan
        $requisition->user->notify(new PengajuanStatusNotification(
            'Permohonan Pembelian Anda telah DISETUJUI (Final).',
            route('dashboard'), 'success'
        ));

        return back()->with('success', 'Permohonan disetujui (Final).');
    }

    // --- FUNGSI REJECT (Berlaku untuk semua) ---
    public function reject(Request $request, $id)
    {
        $request->validate(['rejection_reason' => 'required|string|min:5']);

        $requisition = PurchaseRequisition::findOrFail($id);
        $role = Auth::user()->role->value; // 'kepala_unit', 'sdm', 'pengurus'

        $requisition->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        // Notif ke Karyawan
        $requisition->user->notify(new PengajuanStatusNotification(
            'Permohonan Pembelian Anda DITOLAK oleh ' . $role,
            route('dashboard'), 'danger'
        ));
        
        return back()->with('success', 'Permohonan ditolak dengan catatan.');
    }
}