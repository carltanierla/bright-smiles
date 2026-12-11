<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\LessonComment;
use App\Models\UserQuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CourseController extends Controller
{
    private const ALLOWED_VIDEO_EXTENSIONS = [
        'mp4', 'mov', 'm4v', 'webm', 'ogg', 'ogv', 'avi', 'mkv', 'wmv', 'flv', '3gp',
    ];

    // Max size in bytes (2 GB)
    private const MAX_VIDEO_SIZE_BYTES = 2147483648;

    private function videoDisk(): string
    {
        return config('filesystems.lesson_video_disk', 'public');
    }

    private function authorizeAdmin()
    {
        $user = auth('admin')->user();
        if (!$user || !in_array($user->role, ['admin', 'superadmin'])) {
            abort(403, 'Unauthorized action. Only administrators can manage courses.');
        }
    }

    public function index()
    {
        $courses = Course::with(['chapters.lessons.quiz.questions', 'chapters.lessons.comments.user'])->get();
        return Inertia::render('Admin/SkillsCourses', [
            'courses' => $courses,
            'auth' => [
                'user' => auth('admin')->user(),
            ],
        ]);
    }

    /**
     * Generate a short-lived presigned PUT URL so the browser uploads directly to R2.
     */
    public function presignLessonVideo(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'chapter_id' => 'required|integer|exists:chapters,id',
            'filename' => 'required|string|max:255',
            'content_type' => 'nullable|string|max:120',
            'size' => 'required|integer|min:1|max:' . self::MAX_VIDEO_SIZE_BYTES,
        ]);

        $extension = strtolower(pathinfo($validated['filename'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_VIDEO_EXTENSIONS, true)) {
            return response()->json([
                'message' => 'Unsupported video extension. Allowed: ' . implode(', ', self::ALLOWED_VIDEO_EXTENSIONS),
            ], 422);
        }

        $disk = $this->videoDisk();
        $contentType = $validated['content_type'] ?: 'application/octet-stream';
        $path = sprintf(
            'lessons/videos/chapter-%d/%s.%s',
            $validated['chapter_id'],
            Str::uuid(),
            $extension
        );

        // Local fallback if LESSON_VIDEO_DISK=public
        if ($disk === 'public') {
            return response()->json([
                'direct_upload' => false,
                'path' => $path,
            ]);
        }

        $signed = Storage::disk($disk)->temporaryUploadUrl(
            $path,
            now()->addMinutes(30),
            ['ContentType' => $contentType]
        );

        return response()->json([
            'direct_upload' => true,
            'upload_url' => $signed['url'],
            'headers' => $signed['headers'] ?? ['Content-Type' => $contentType],
            'path' => $path,
        ]);
    }

    public function storeCourse(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|string',
        ]);

        Course::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . time(),
            'description' => $validated['description'] ?? null,
            'cover_image' => $validated['cover_image'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Course created successfully.');
    }

    public function destroyCourse(Course $course)
    {
        $this->authorizeAdmin();

        $course->load('chapters.lessons');
        foreach ($course->chapters as $chapter) {
            foreach ($chapter->lessons as $lesson) {
                $lesson->delete();
            }
        }
        $course->delete();

        return redirect()->back()->with('success', 'Course and all its contents deleted successfully.');
    }

    public function storeChapter(Request $request, Course $course)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $course->chapters()->create([
            'title' => $validated['title'],
            'sort_order' => $course->chapters()->count() + 1,
        ]);

        return redirect()->back()->with('success', 'Chapter added.');
    }

    public function updateChapter(Request $request, Chapter $chapter)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $chapter->update($validated);

        return redirect()->back()->with('success', 'Chapter updated.');
    }

    public function deleteChapter(Chapter $chapter)
    {
        $this->authorizeAdmin();

        $chapter->load('lessons');
        foreach ($chapter->lessons as $lesson) {
            $lesson->delete();
        }
        $chapter->delete();

        return redirect()->back()->with('success', 'Chapter deleted.');
    }

    public function storeLesson(Request $request, Chapter $chapter)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'video_path' => 'nullable|string|max:500|starts_with:lessons/videos/',
            'video_mime_type' => 'nullable|string|max:120',
            'video_size' => 'nullable|integer|min:1|max:' . self::MAX_VIDEO_SIZE_BYTES,
            'description' => 'nullable|string',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $pdfPath = null;
        if ($request->hasFile('pdf_file')) {
            $pdfPath = $request->file('pdf_file')->store('lessons/pdfs', 'public');
        }

        $chapter->lessons()->create([
            'title' => $validated['title'],
            'video_url' => null,
            'video_path' => $validated['video_path'] ?? null,
            'video_mime_type' => $validated['video_mime_type'] ?? null,
            'video_size' => $validated['video_size'] ?? null,
            'pdf_path' => $pdfPath,
            'description' => $validated['description'] ?? null,
            'sort_order' => $chapter->lessons()->count() + 1,
        ]);

        return redirect()->back()->with('success', 'Lesson created successfully.');
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'video_path' => 'nullable|string|max:500|starts_with:lessons/videos/',
            'video_mime_type' => 'nullable|string|max:120',
            'video_size' => 'nullable|integer|min:1|max:' . self::MAX_VIDEO_SIZE_BYTES,
            'remove_video' => 'nullable|boolean',
            'description' => 'nullable|string',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $disk = $this->videoDisk();

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
        ];

        if (!empty($validated['video_path']) && $validated['video_path'] !== $lesson->video_path) {
            if ($lesson->video_path && Storage::disk($disk)->exists($lesson->video_path)) {
                Storage::disk($disk)->delete($lesson->video_path);
            }
            $data['video_url'] = null;
            $data['video_path'] = $validated['video_path'];
            $data['video_mime_type'] = $validated['video_mime_type'] ?? null;
            $data['video_size'] = $validated['video_size'] ?? null;
        } elseif (!empty($validated['remove_video'])) {
            if ($lesson->video_path && Storage::disk($disk)->exists($lesson->video_path)) {
                Storage::disk($disk)->delete($lesson->video_path);
            }
            $data['video_url'] = null;
            $data['video_path'] = null;
            $data['video_mime_type'] = null;
            $data['video_size'] = null;
        }

        if ($request->hasFile('pdf_file')) {
            if ($lesson->pdf_path && Storage::disk('public')->exists($lesson->pdf_path)) {
                Storage::disk('public')->delete($lesson->pdf_path);
            }
            $data['pdf_path'] = $request->file('pdf_file')->store('lessons/pdfs', 'public');
        }

        $lesson->update($data);

        return redirect()->back()->with('success', 'Lesson updated successfully.');
    }

    public function deleteLesson(Lesson $lesson)
    {
        $this->authorizeAdmin();

        $lesson->delete();

        return redirect()->back()->with('success', 'Lesson deleted.');
    }

    public function storeQuiz(Request $request, Lesson $lesson)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'title' => 'required|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'questions' => 'required|array|min:1',
            'questions.*.question' => 'required|string',
            'questions.*.options' => 'required|array|min:2',
            'questions.*.correct_option_index' => 'required|integer',
        ]);

        $quiz = $lesson->quiz()->create([
            'title' => $validated['title'],
            'passing_score' => $validated['passing_score'],
        ]);

        foreach ($validated['questions'] as $q) {
            $quiz->questions()->create([
                'question' => $q['question'],
                'options' => $q['options'],
                'correct_option_index' => $q['correct_option_index'],
            ]);
        }

        return redirect()->back()->with('success', 'Quiz added.');
    }

    public function storeComment(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'comment' => 'required|string|max:1000',
        ]);

        $user = auth('admin')->user();
        if (!$user) {
            abort(401);
        }

        $lesson->comments()->create([
            'user_id' => $user->id,
            'comment' => $validated['comment'],
        ]);

        return redirect()->back();
    }

    public function deleteComment(LessonComment $comment)
    {
        $user = auth('admin')->user();
        if (!$user || (!$user->isAdminOrSuperAdmin() && $comment->user_id !== $user->id)) {
            abort(403, 'Unauthorized action.');
        }

        $comment->delete();

        return redirect()->back()->with('success', 'Comment deleted.');
    }

    public function submitQuiz(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
            'answers' => 'required|array',
        ]);

        $questions = $quiz->questions;
        $total = $questions->count();
        $correct = 0;

        foreach ($questions as $q) {
            if (isset($validated['answers'][$q->id]) && $validated['answers'][$q->id] == $q->correct_option_index) {
                $correct++;
            }
        }

        $scorePercentage = $total > 0 ? round(($correct / $total) * 100) : 0;
        $passed = $scorePercentage >= $quiz->passing_score;

        $user = auth('admin')->user();
        if (!$user) {
            abort(401);
        }

        UserQuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'score' => $scorePercentage,
            'passed' => $passed,
        ]);

        return redirect()->back()->with('quizResult', [
            'score' => $scorePercentage,
            'passed' => $passed,
        ]);
    }
}