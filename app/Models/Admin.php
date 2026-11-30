<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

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
