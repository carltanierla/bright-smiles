<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'chapter_id',
        'title',
        'description',
        'video_url',
        'video_path',
        'video_mime_type',
        'video_size',
        'pdf_path',
        'sort_order',
    ];

    protected $casts = [
        'video_size' => 'integer',
    ];

    protected $appends = [
        'video_file_url',
    ];

    public function getVideoFileUrlAttribute(): ?string
    {
        if (!$this->video_path) {
            return null;
        }

        $disk = config('filesystems.lesson_video_disk', 'public');

        if ($disk === 'public') {
            return '/storage/' . ltrim($this->video_path, '/');
        }

        return Storage::disk($disk)->url($this->video_path);
    }

    protected static function booted(): void
    {
        static::deleting(function (Lesson $lesson) {
            $disk = config('filesystems.lesson_video_disk', 'public');

            if ($lesson->video_path && Storage::disk($disk)->exists($lesson->video_path)) {
                Storage::disk($disk)->delete($lesson->video_path);
            }

            if ($lesson->pdf_path && Storage::disk('public')->exists($lesson->pdf_path)) {
                Storage::disk('public')->delete($lesson->pdf_path);
            }
        });
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function quiz()
    {
        return $this->hasOne(Quiz::class);
    }

    public function comments()
    {
        return $this->hasMany(LessonComment::class)->latest();
    }
}