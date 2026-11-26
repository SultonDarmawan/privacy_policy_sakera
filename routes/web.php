<?php

declare(strict_types=1);

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\Master\WorkCategoryController;
use App\Http\Controllers\Master\WorkPeriodController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\VarianceController;
use App\Http\Controllers\WorkLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Targets
    Route::resource('targets', TargetController::class);

    // Tasks & Submit Review
    Route::resource('tasks', TaskController::class);
    Route::post('/tasks/{task}/submit-review', [TaskController::class, 'submitReview'])->name('tasks.submit-review');

    // Work Logs
    Route::resource('work-logs', WorkLogController::class)->only(['index', 'create', 'store', 'destroy']);

    // Attachments
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Verification / Review Queue (Admin & Supervisor)
    Route::middleware('role:admin,supervisor')->group(function (): void {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{task}', [ReviewController::class, 'show'])->name('reviews.show');
        Route::post('/reviews/{task}', [ReviewController::class, 'store'])->name('reviews.store');
    });

    // Variance Analysis
    Route::get('/variance', [VarianceController::class, 'index'])->name('variance.index');

    // Reports & Exports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');
    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Admin-only Master Data & Audit Logs
    Route::middleware('role:admin')->group(function (): void {
        Route::prefix('master')->name('master.')->group(function (): void {
            Route::resource('units', UnitController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('categories', WorkCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('periods', WorkPeriodController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        });

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // Breeze Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
