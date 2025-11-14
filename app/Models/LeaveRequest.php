<?php

namespace App\Models;

use App\Enums\LeaveStatus; // <-- Import Enum
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'rejection_reason',
        'approved_by_head_id',
        'approved_by_hr_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => LeaveStatus::class, // <-- Cast ke Enum
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    // Relasi: Pengajuan ini milik satu User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}