<?php

namespace App\Models;

use App\Enums\UserRole; // <-- Import Enum
use App\Enums\UserUnit; // <-- 1. IMPORT UserUnit
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne; // <-- IMPORT HasOne DITAMBAHKAN

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // <-- Tambahkan role
        'unit', // <-- 2. TAMBAHKAN 'unit'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class, // <-- Cast ke Enum
            'unit' => UserUnit::class, // <-- 3. TAMBAHKAN CAST 'unit'
        ];
    }

    // Relasi: User punya banyak pengajuan cuti
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    // Relasi: User punya banyak jatah cuti (per tahun)
    public function leaveQuotas(): HasMany
    {
        return $this->hasMany(LeaveQuota::class);
    }
    
    // Helper untuk cek jatah cuti tahun ini
    public function getCurrentQuota()
    {
        // Menggunakan firstOrNew agar jika belum ada, 
        // kita bisa Crate datanya di controller
        return $this->leaveQuotas()->where('year', now()->year)->first();
    }

    // --- RELASI BARU DITAMBAHKAN DI SINI ---
    public function absenteeRecord(): HasOne
    {
        // Asumsi kita hanya peduli data tahun ini
        return $this->hasOne(AbsenteeRecord::class)->where('year', now()->year);
    }
}