<?php

use App\Http\Controllers\TaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MonthlyRecallController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\LeaveApplicationController;
use App\Http\Controllers\TimeClockController;
use App\Http\Controllers\ClinicScheduleEventController;
use App\Http\Controllers\PerformanceLogController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Home')->name('home');
Route::inertia('/onlineform', 'OnlineForm')->name('online-form');
Route::inertia('/onlinepayment', 'OnlinePaymentForm')->name('online-payment-form');
Route::post('/ai-form/voice-map', [AiFormBotController::class, 'voiceMap']);

Route::prefix('admin')->name('admin.')->group(function () {

    // Guest Admin Routes
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminController::class, 'login']);
        Route::get('/signup', [AdminController::class, 'showSignUp'])->name('signup');
        Route::post('/signup', [AdminController::class, 'signUp']);
    });

    // Authenticated Admin Routes
    Route::middleware('auth:admin')->group(function () {
        Route::get('/dashboard', function () {
            return Inertia::render('Admin/Dashboard');
        })->name('dashboard');
        Route::get('/payments', function () {
            return Inertia::render('Admin/OnlinePayment');
        })->name('payments');
        Route::get('/patient-tracker', function () {
            return Inertia::render('Admin/PatientTracker');
        })->name('payments');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');



        Route::get('/profile', [AdminController::class, 'showProfile'])->name('profile');
        Route::post('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
        Route::delete('/profile/avatar', [AdminController::class, 'removeAvatar'])->name('profile.avatar.remove');
        Route::delete('/profile/document/{type}', [AdminController::class, 'removeDocument'])->name('profile.document.remove');
        Route::put('/profile/password', [AdminController::class, 'updatePassword'])->name('profile.password');

        Route::get('/tasks', [TaskController::class, 'index'])->name('admin.tasks');
        Route::post('/tasks', [TaskController::class, 'store'])->name('admin.tasks.store');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('admin.tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('admin.tasks.destroy');
        
        Route::get('/monthly-recall', function () {
            return Inertia::render('Admin/MonthlyRecallList');
        })->name('monthly-recall');

        Route::get('/monthly-recall', [MonthlyRecallController::class, 'index'])->name('monthly-recall');
        Route::get('/monthly-recalls', [MonthlyRecallController::class, 'index'])->name('monthly-recalls.index');
        Route::post('/monthly-recalls', [MonthlyRecallController::class, 'store'])->name('monthly-recalls.store');
        Route::put('/monthly-recalls/{monthlyRecall}', [MonthlyRecallController::class, 'update'])->name('monthly-recalls.update');
        Route::post('/monthly-recalls/bulk', [MonthlyRecallController::class, 'bulkStore'])->name('monthly-recalls.bulk');


        // Skills & Courses Routes
        Route::get('/skills-courses', [CourseController::class, 'index'])->name('admin.skills-courses');
        Route::post('/courses', [CourseController::class, 'storeCourse']);
        Route::delete('/courses/{course}', [CourseController::class, 'destroyCourse']);
        
        Route::post('/courses/{course}/chapters', [CourseController::class, 'storeChapter']);
        Route::put('/chapters/{chapter}', [CourseController::class, 'updateChapter']);       // Added route for updating chapters
        Route::delete('/chapters/{chapter}', [CourseController::class, 'deleteChapter']);   // Added route for deleting chapters

        Route::post('/lessons/presign-video', [CourseController::class, 'presignLessonVideo']);
        Route::post('/chapters/{chapter}/lessons', [CourseController::class, 'storeLesson']);
        Route::post('/lessons/{lesson}', [CourseController::class, 'updateLesson']);
        Route::put('/lessons/{lesson}', [CourseController::class, 'updateLesson']);
        Route::delete('/lessons/{lesson}', [CourseController::class, 'deleteLesson']);

        Route::post('/lessons/{lesson}/quiz', [CourseController::class, 'storeQuiz']);
        Route::post('/lessons/{lesson}/comments', [CourseController::class, 'storeComment']);
        Route::delete('/lesson-comments/{comment}', [CourseController::class, 'deleteComment']); // Added route for deleting comments
        Route::post('/quizzes/{quiz}/submit', [CourseController::class, 'submitQuiz']);

        Route::get('/time-clock', function () {
            return Inertia::render('Admin/TimeClock');
        })->name('admin.time-clock');

        Route::get('/calendar', [ClinicScheduleEventController::class, 'index'])->name('calendar.index');
        Route::post('/calendar', [ClinicScheduleEventController::class, 'store'])->name('calendar.store');
        Route::put('/calendar/{calendarEvent}', [ClinicScheduleEventController::class, 'update'])->name('calendar.update');
        Route::delete('/calendar/{calendarEvent}', [ClinicScheduleEventController::class, 'destroy'])->name('calendar.destroy');

        Route::get('/time-clock', [LeaveApplicationController::class, 'index'])->name('admin.time-clock');


        Route::get('/kpi-monitoring', function () {
            return Inertia::render('Admin/KpiMonitoring');
        })->name('admin.kpi-monitoring');

        Route::get('/kpi-monitoring', [PerformanceLogController::class, 'index'])
        ->name('kpi-monitoring.index');
        Route::post('/kpi-monitoring', [PerformanceLogController::class, 'store'])
        ->name('kpi-monitoring.store');
        Route::put('/kpi-monitoring/{performanceLog}', [PerformanceLogController::class, 'update'])
        ->name('kpi-monitoring.update');
        Route::delete('/kpi-monitoring/{performanceLog}', [PerformanceLogController::class, 'destroy'])
        ->name('kpi-monitoring.destroy');
 
        // Leave Applications
        Route::post('/leave-applications', [LeaveApplicationController::class, 'store'])->name('leave.store');
        Route::patch('/leave-applications/{leaveApplication}/status', [LeaveApplicationController::class, 'updateStatus'])->name('leave.status');
        Route::delete('/leave-applications/{leaveApplication}', [LeaveApplicationController::class, 'destroy'])->name('leave.destroy');

        // Inside auth:admin group:
        Route::get('/time-clock', [TimeClockController::class, 'index'])->name('admin.time-clock');
        Route::post('/time-clock/punch', [TimeClockController::class, 'punch'])->name('time-clock.punch');
        Route::post('/timesheets', [TimeClockController::class, 'storeTimesheet'])->name('timesheets.store');

    });
});

require __DIR__.'/auth.php';
