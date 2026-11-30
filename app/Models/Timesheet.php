<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timesheet extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'employee_name',
        'payroll_start',
        'payroll_end',
        'payroll_date',
        'bank_name',
        'account_number',
        'hourly_rate',
        'position',
        'overtime_hours',
        'bonus',
        'deductions',
        'prepared_by',
        'approved_by',
    ];

    protected $casts = [
        'payroll_start' => 'date:Y-m-d',
        'payroll_end' => 'date:Y-m-d',
        'payroll_date' => 'date:Y-m-d',
        'hourly_rate' => 'float',
        'overtime_hours' => 'float',
        'bonus' => 'float',
        'deductions' => 'float',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}