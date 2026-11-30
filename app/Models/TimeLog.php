<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'log_date',
        'clock_in',
        'break_out',
        'break_in',
        'clock_out',
        'total_hours',
        'punctuality_status',
        'notes',
    ];

    protected $casts = [
        'log_date' => 'date:Y-m-d',
        'total_hours' => 'float',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}