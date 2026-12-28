<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Letters (Submission, Verification, Approval, Revision, PDF)
    Route::get('/letters', [LetterController::class, 'index'])->name('letters.index');
    Route::get('/letters/create', [LetterController::class, 'create'])->middleware('role:ormawa,admin')->name('letters.create');
    Route::post('/letters', [LetterController::class, 'store'])->middleware('role:ormawa,admin')->name('letters.store');
    Route::get('/letters/{letter}', [LetterController::class, 'show'])->name('letters.show');
    Route::get('/letters/{letter}/edit', [LetterController::class, 'edit'])->middleware('role:ormawa,admin')->name('letters.edit');
    Route::put('/letters/{letter}', [LetterController::class, 'update'])->middleware('role:ormawa,admin')->name('letters.update');
    Route::delete('/letters/{letter}', [LetterController::class, 'destroy'])->middleware('role:ormawa,admin')->name('letters.destroy');
    Route::post('/letters/{letter}/act', [LetterController::class, 'act'])->middleware('role:admin,kaprodi,pembina,direktur')->name('letters.act');
    Route::get('/letters/{letter}/pdf', [LetterController::class, 'exportPdf'])->name('letters.pdf');
    Route::get('/attachments/{attachment}/download', [LetterController::class, 'downloadAttachment'])->name('attachments.download');

    // Facilities & Rooms Availability
    Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
    Route::post('/facilities', [FacilityController::class, 'store'])->middleware('role:admin')->name('facilities.store');
    Route::put('/facilities/{facility}', [FacilityController::class, 'update'])->middleware('role:admin')->name('facilities.update');
    Route::delete('/facilities/{facility}', [FacilityController::class, 'destroy'])->middleware('role:admin')->name('facilities.destroy');

    // Digital Archives
    Route::get('/archives', [ArchiveController::class, 'index'])->name('archives.index');
    Route::post('/archives/{letter}/toggle', [ArchiveController::class, 'toggle'])->name('archives.toggle');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Reports (Admin & Pimpinan)
    Route::middleware('role:admin,pembina,kaprodi,direktur')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/reports/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
    });

    // Admin Management (Categories, Users & ORMAWA)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/organizations', [UserController::class, 'storeOrganization'])->name('organizations.store');
    });
});
