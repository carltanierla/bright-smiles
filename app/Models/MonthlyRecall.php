<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyRecall extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'month',
        'patient_num',
        'name',
        'contact',
        'details',
        'notes',
        'status',
        'location',
        'doctor',
        'first_week',
        'second_week',
        'third_week',
        'fourth_week',
    ];
}