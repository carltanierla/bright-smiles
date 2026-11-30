<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'description', 'cover_image', 'is_published'];

    public function chapters()
    {
        return $this->hasMany(Chapter::class)->orderBy('sort_order');
    }
}