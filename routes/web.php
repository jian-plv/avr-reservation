<?php

use App\Http\Controllers\Api\SlotCheckController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\BlackoutController;
use App\Http\Controllers\CheckoutDeskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('auth')->group(function () {
    // ── Everyone ────────────────────────────────────────────────
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Faculty / Club Adviser ──────────────────────────────────
    Route::middleware('role:faculty')->group(function () {
        Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
        // Live availability check used by Alpine.js (JSON).
        Route::get('/api/reservations/check-slot', SlotCheckController::class)->name('slots.check');
    });

    // ── Lab / AVR In-Charge ─────────────────────────────────────
    Route::middleware('role:lab_incharge')->group(function () {
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::patch('/reservations/{reservation}/approve', [ApprovalController::class, 'approve'])->name('reservations.approve');
        Route::patch('/reservations/{reservation}/reject', [ApprovalController::class, 'reject'])->name('reservations.reject');

        Route::get('/checkout-desk', [CheckoutDeskController::class, 'index'])->name('checkout.index');
        Route::patch('/reservations/{reservation}/check-out', [CheckoutDeskController::class, 'checkOut'])->name('reservations.checkout');
        Route::patch('/reservations/{reservation}/return', [CheckoutDeskController::class, 'returnItem'])->name('reservations.return');
    });

    // ── Admin ───────────────────────────────────────────────────
    Route::middleware('role:admin')->group(function () {
        Route::resource('facilities', FacilityController::class)->except('show')
            ->parameters(['facilities' => 'facility']);
        Route::resource('users', UserController::class)->except('show');

        Route::get('/blackouts', [BlackoutController::class, 'index'])->name('blackouts.index');
        Route::post('/blackouts', [BlackoutController::class, 'store'])->name('blackouts.store');
        Route::delete('/blackouts/{blackout}', [BlackoutController::class, 'destroy'])->name('blackouts.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});

require __DIR__.'/auth.php';
