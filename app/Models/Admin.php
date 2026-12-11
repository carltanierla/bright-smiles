<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'account_id',
        'name',
        'email',
        'password',
        'role',
        'status',
        'avatar',
        'phone',
        'emergency_contact_number',
        'address',
        'birthday',
        'hourly_rate',
        'job_title',
        'bio',
        'contract_path',
        'id_document_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'birthday' => 'date:Y-m-d',
        'hourly_rate' => 'decimal:2',
    ];

    protected $appends = [
        'avatar_url',
        'contract_url',
        'id_document_url',
    ];

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? Storage::url($this->avatar) : null;
    }

    public function getContractUrlAttribute(): ?string
    {
        return $this->contract_path ? Storage::url($this->contract_path) : null;
    }

    public function getIdDocumentUrlAttribute(): ?string
    {
        return $this->id_document_path ? Storage::url($this->id_document_path) : null;
    }

    public function timeLogs()
    {
        return $this->hasMany(TimeLog::class, 'admin_id');
    }

    public function timesheets()
    {
        return $this->hasMany(Timesheet::class, 'admin_id');
    }

    public function leaveApplications()
    {
        return $this->hasMany(LeaveApplication::class, 'admin_id');
    }
}