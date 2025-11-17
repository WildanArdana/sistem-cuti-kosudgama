<?php

namespace App\Models;

use App\Enums\LeaveStatus; // <-- Import Enum
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon; // Pastikan Carbon diimport

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'status',
        'approved_by_head_id', // <-- Dikembalikan agar konsisten dengan relasi baru
        'approved_by_hr_id',   // <-- Dikembalikan agar konsisten dengan relasi baru
        'rejection_reason',
        'signature_path', // <-- TAMBAHKAN INI
    ];

    // Diubah dari metode casts() menjadi properti $casts
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => LeaveStatus::class,
    ];

    // Relasi: Pengajuan ini milik satu User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mendapatkan user (Kepala Unit) yang menyetujui.
     */
    public function approverUnit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_head_id');
    }

    /**
     * Mendapatkan user (SDM) yang menyetujui.
     */
    public function approverSdm(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_hr_id');
    }
}