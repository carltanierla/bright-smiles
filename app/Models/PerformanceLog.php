<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceLog extends Model
{
    use HasFactory;

    protected $table = 'performance_logs';

    protected $fillable = [
        'record_type',
        'ncr_number',
        'review_date',
        'staff_name',
        'staff_code',
        'reviewer_name',
        'reviewer_code',
        'material_guide',
        'topic_title',
        'performance_concerns',
        'actionable_steps',
        'improvement_area',
        'workload_balance',
        'employee_feedback',
        'manager_feedback',
        'follow_up_date',
        'status',
        'severity',
        'attachments',
    ];

    protected $casts = [
        'review_date' => 'date:Y-m-d',
        'follow_up_date' => 'date:Y-m-d',
        'actionable_steps' => 'array',
        'attachments' => 'array',
    ];
}