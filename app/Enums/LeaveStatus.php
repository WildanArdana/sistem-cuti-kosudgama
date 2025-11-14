<?php

namespace App\Enums;

enum LeaveStatus: string
{
    case PENDING = 'pending';
    case APPROVED_HEAD = 'approved_head'; // Disetujui Kepala Unit
    case APPROVED_HR = 'approved_hr';     // Disetujui SDM (Final)
    case REJECTED = 'rejected';
}