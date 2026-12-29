<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CulturalEventController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventApprovalController;
use App\Http\Controllers\EventAttendeeController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

$roles = implode('|', Role::values());

Route::redirect('/', '/browse/events');
// Old public links keep working.
Route::redirect('/events', '/browse/events');
Route::get('/events/{event}', fn (string $event) => redirect("/browse/events/{$event}"))->whereNumber('event');

/* ---------------------------------------------------------------- Authentication (one guard per role) */
foreach (Role::values() as $role) {
    Route::middleware("guest:{$role}")->group(function () use ($role) {
        Route::get("/{$role}/login", [LoginController::class, 'create'])
            ->defaults('role', $role)->name("{$role}.login");
        Route::post("/{$role}/login", [LoginController::class, 'store'])
            ->defaults('role', $role)->middleware('throttle:20,1')->name("{$role}.login.store");
    });

    Route::get("/{$role}/dashboard", DashboardController::class)
        ->defaults('portal', $role)->middleware(["auth:{$role}", 'portal'])->name("{$role}.dashboard");
}

Route::middleware('guest:student')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

/* ---------------------------------------------------------------- Signed-in pages: /{student|organizer|admin}/... */
Route::prefix('{portal}')->where(['portal' => $roles])->middleware('portal')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Event management. Per-record rules live in CulturalEventPolicy.
    Route::resource('events', CulturalEventController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy']);

    /* ---- Student: registration + tickets ---- */
    Route::middleware('role:student')->group(function () {
        Route::get('/my-registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::post('/events/{event}/register', [RegistrationController::class, 'store'])
            ->middleware('throttle:20,1')->name('events.register');
    });

    // Ticket pages & cancellation: owner, event organizer or admin (checked by RegistrationPolicy).
    Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
    Route::get('/registrations/{registration}/qr', [RegistrationController::class, 'qr'])->name('registrations.qr');
    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.cancel');

    /* ---- Organizer + Admin ---- */
    Route::middleware('role:admin,organizer')->group(function () {
        Route::get('/events/{event}/attendees', [EventAttendeeController::class, 'index'])->name('events.attendees');
        Route::get('/events/{event}/attendees/export', [EventAttendeeController::class, 'export'])->name('events.attendees.export');
        Route::patch('/events/{event}/attendees/{registration}', [EventAttendeeController::class, 'attendance'])->name('events.attendees.attendance');

        Route::get('/attendance/scan', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/scan', [AttendanceController::class, 'scan'])->middleware('throttle:120,1')->name('attendance.scan');

        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/data', [AnalyticsController::class, 'data'])->name('analytics.data');
    });

    /* ---- Admin only ---- */
    Route::middleware('role:admin')->group(function () {
        Route::get('/approvals', [EventApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/events/{event}/approve', [EventApprovalController::class, 'approve'])->name('events.approve');
        Route::post('/events/{event}/reject', [EventApprovalController::class, 'reject'])->name('events.reject');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
});

/* ---------------------------------------------------------------- Catalogue: public (/browse) or inside a role area */
Route::prefix('{portal}')->where(['portal' => "browse|{$roles}"])->middleware('portal')->group(function () {
    Route::get('/events', [CulturalEventController::class, 'index'])->name('events.index');
    Route::get('/events/{event}', [CulturalEventController::class, 'show'])->name('events.show')->whereNumber('event');
});
