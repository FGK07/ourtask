<?php

declare(strict_types=1);

use App\Http\Controllers\AiController;
use App\Http\Controllers\AiDraftController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/locale', LocaleController::class)->name('locale.switch');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/settings', [ProfileController::class, 'edit'])->name('settings.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/preferences', [ProfileController::class, 'updatePreferences'])->name('profile.preferences.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
    Route::patch('/tasks/{task}/reopen', [TaskController::class, 'reopen'])->name('tasks.reopen');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/archived', [ProjectController::class, 'archived'])->name('projects.archived');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::patch('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::patch('/projects/{project}/unarchive', [ProjectController::class, 'unarchive'])->name('projects.unarchive');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    // Habits
    Route::get('/habits', [HabitController::class, 'index'])->name('habits.index');
    Route::get('/habits/archived', [HabitController::class, 'archived'])->name('habits.archived');
    Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
    Route::get('/habits/{habit}', [HabitController::class, 'show'])->name('habits.show');
    Route::patch('/habits/{habit}', [HabitController::class, 'update'])->name('habits.update');
    Route::post('/habits/{habit}/check-in', [HabitController::class, 'checkIn'])->name('habits.check-in');
    Route::patch('/habits/{habit}/archive', [HabitController::class, 'archive'])->name('habits.archive');
    Route::patch('/habits/{habit}/unarchive', [HabitController::class, 'unarchive'])->name('habits.unarchive');
    Route::delete('/habits/{habit}', [HabitController::class, 'destroy'])->name('habits.destroy');

    // Calendar
    Route::view('/calendar', 'calendar.index')->name('calendar.index');

    // Reports & Analytics
    Route::view('/reports', 'reports.index')->name('reports.index');

    // OurTask AI
    Route::get('/ai', [AiController::class, 'index'])->name('ai.index');
    Route::post('/ai/generate', [AiController::class, 'generate'])->name('ai.generate');
    Route::get('/ai/drafts/{draft}', [AiDraftController::class, 'show'])->name('ai.drafts.show');
    Route::patch('/ai/drafts/{draft}', [AiDraftController::class, 'update'])->name('ai.drafts.update');
    Route::post('/ai/drafts/{draft}/confirm', [AiDraftController::class, 'confirm'])->name('ai.drafts.confirm');
    Route::post('/ai/drafts/{draft}/discard', [AiDraftController::class, 'discard'])->name('ai.drafts.discard');
});

require __DIR__.'/auth.php';
