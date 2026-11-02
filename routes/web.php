<?php

use App\Http\Controllers\TaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MonthlyRecallController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Home')->name('home');
Route::inertia('/onlineform', 'OnlineForm')->name('online-form');
Route::inertia('/onlinepayment', 'OnlinePaymentForm')->name('online-payment-form');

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

    });
});

require __DIR__.'/auth.php';
