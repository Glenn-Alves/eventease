
<?php

use App\Http\Controllers\SlotController;
use App\Http\Controllers\Organizer\DashboardController;
use App\Http\Controllers\Organizer\RegistrationController;
use App\Http\Controllers\Organizer\EventController;
use App\Http\Controllers\Organizer\FormDesignerController;
use App\Http\Controllers\Participant\EventController as ParticipantEventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicEventController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Organizer\CheckInController;
use App\Http\Controllers\Organizer\GalleryController;
use App\Http\Controllers\Organizer\ReportController;
use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\RequestController as AdminRequestController;

Route::get('/', [PublicEventController::class, 'index'])->name('home');

Route::get('/events/{event}', [PublicEventController::class, 'show'])->name('events.show');

// Slots route
Route::get('/slots', [SlotController::class, 'index'])
    ->middleware('throttle:600,1')
    ->name('slots');

// Legal pages (public access)
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/faq', 'faq')->name('faq');

Route::get('/dashboard', function () {
    return redirect()->route(auth()->user()->homeRoute());
})->middleware('auth')->name('dashboard');

// Organizer routes
Route::middleware(['auth', 'role:organizer'])
    ->prefix('organizer')->name('organizer.')->group(function () {

        // Pending approval page
        Route::get('/pending', function () {
            return auth()->user()->isApproved()
                ? redirect()->route('organizer.dashboard')
                : view('organizer.pending');
        })->name('pending');

        // Organizer dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/dashboard/live', [DashboardController::class, 'live'])
    ->middleware('throttle:300,1')
    ->name('dashboard.live');

        Route::resource('events', EventController::class);

        Route::get('events/{event}/form', [FormDesignerController::class, 'edit'])->name('events.form.edit');
        Route::put('events/{event}/form', [FormDesignerController::class, 'update'])->name('events.form.update');
        Route::get('events/{event}/preview', [FormDesignerController::class, 'preview'])->name('events.preview');
        Route::put('events/{event}/preview', [FormDesignerController::class, 'previewDraft'])->name('events.preview.draft');

        Route::get('events/{event}/registrations/export', [RegistrationController::class, 'export'])->name('events.registrations.export');
        Route::get('events/{event}/registrations/{registration}', [RegistrationController::class, 'show'])->name('events.registrations.show');

        Route::get('events/{event}/check-in', [CheckInController::class, 'show'])->name('events.checkin.show');
        Route::post('events/{event}/check-in', [CheckInController::class, 'store'])->name('events.checkin.store');
        Route::post('events/{event}/check-in/undo', [CheckInController::class, 'undo'])->name('events.checkin.undo');

        Route::get('events/{event}/gallery', [GalleryController::class, 'edit'])->name('events.gallery.edit');
        Route::post('events/{event}/gallery', [GalleryController::class, 'store'])->name('events.gallery.store');
        Route::post('events/{event}/gallery/reorder', [GalleryController::class, 'reorder'])->name('events.gallery.reorder');
        Route::patch('events/{event}/gallery/{item}', [GalleryController::class, 'update'])->name('events.gallery.update');
        Route::delete('events/{event}/gallery/{item}', [GalleryController::class, 'destroy'])->name('events.gallery.destroy');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });


// Admin routes
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')->name('admin.')->group(function () {

        // Admin dashboard - all admins
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Events - all admins
        Route::get('/events', [AdminEventController::class, 'index'])
            ->name('events.index');

        Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])
            ->name('events.destroy');

        // Users - all admins
        Route::get('/users', [AdminUserController::class, 'index'])
            ->name('users.index');

        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
            ->name('users.destroy');

        // Requests - ALL ADMINS CAN ACCESS
        Route::get('/requests', [AdminRequestController::class, 'index'])
            ->name('requests.index');

        Route::post('/requests/accounts/{user}/approve', [AdminRequestController::class, 'approveAccount'])
            ->name('requests.accounts.approve');

        Route::post('/requests/accounts/{user}/decline', [AdminRequestController::class, 'declineAccount'])
            ->name('requests.accounts.decline');

        Route::post('/requests/events/{event}/approve', [AdminRequestController::class, 'approveEvent'])
            ->name('requests.events.approve');

        Route::post('/requests/events/{event}/decline', [AdminRequestController::class, 'declineEvent'])
            ->name('requests.events.decline');

        // ONLY OWNER ADMIN CAN MANAGE ADMIN ACCOUNTS
        Route::middleware('can:manage-admins')->group(function () {

            Route::get('/admins', [AdminAccountController::class, 'index'])
                ->name('admins.index');

            Route::post('/admins', [AdminAccountController::class, 'store'])
                ->name('admins.store');

            Route::delete('/admins/{user}', [AdminAccountController::class, 'destroy'])
                ->name('admins.destroy');

        });
    });


// Participant routes
Route::middleware(['auth', 'role:participant'])
    ->prefix('participant')->name('participant.')->group(function () {

        Route::get('/dashboard', [ParticipantEventController::class, 'index'])->name('dashboard');

        Route::get('/events', fn () => redirect()->route('participant.dashboard', request()->query()))
            ->name('events.index');

        Route::get('/events/{event}', [ParticipantEventController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/register', [ParticipantEventController::class, 'registerForm'])->name('events.register.form');
        Route::post('/events/{event}/register', [ParticipantEventController::class, 'register'])->name('events.register');

        Route::get('/registrations', [ParticipantEventController::class, 'myRegistrations'])
            ->name('registrations.index');

        // Registration confirmation and calendar download
        Route::get('/registrations/{registration}/thanks', [ParticipantEventController::class, 'thanks'])
            ->name('registrations.thanks');

        Route::get('/registrations/{registration}/calendar', [ParticipantEventController::class, 'calendar'])
            ->name('registrations.calendar');

        // Registration ticket
        Route::get('/registrations/{registration}', [ParticipantEventController::class, 'ticket'])
            ->name('registrations.show');
    });

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Unknown addresses: show the friendly 404 page, with the session started
Route::fallback(fn () => abort(404));

require __DIR__.'/auth.php';
