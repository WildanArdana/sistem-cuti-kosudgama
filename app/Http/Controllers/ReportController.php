<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Enums\LeaveStatus;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Ambil semua data yang sudah final (Disetujui / Ditolak)
        $query = LeaveRequest::whereIn('status', [LeaveStatus::APPROVED_HR, LeaveStatus::REJECTED])
                            ->with('user');

        // (Tambahkan filter berdasarkan tanggal jika perlu)
        // if ($request->has('start_date')) { ... }

        $reports = $query->orderBy('start_date', 'desc')->get();

        return view('reports.index', compact('reports'));
    }
}