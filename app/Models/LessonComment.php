<?php

namespace App\Models;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonComment extends Model
{
    use HasFactory;

    protected $fillable = ['lesson_id', 'user_id', 'comment'];

    public function user()
    {
        return $this->belongsTo(Admin::class, 'user_id');
    }
}