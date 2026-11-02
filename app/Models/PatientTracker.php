<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientTracker extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'agent',
        'client_name',
        'quotes_given',
        'date_of_appointment',
        'deposit',
        'product_service',
        'client_status',
        'priority',
        'source',
        'referral',
        'payment',
        'notes_in_ot',
        'labworks_supplier',
        'comment',
    ];

    protected $casts = [
        'date_of_appointment' => 'date',
        'deposit' => 'decimal:2',
    ];
}