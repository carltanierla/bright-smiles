<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'privacy',
        'task_type',
        'assigned_to',
        'due_date',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];
}