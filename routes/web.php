<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VenueController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CounsellingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisciplinaryCaseController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScholarshipController;
use App\Http\Controllers\WelfareController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:registration')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.store');
});

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('profile.password.update');

    Route::get('/organisations', [OrganisationController::class, 'index'])->name('organisations.index');
    Route::get('/organisations/create', [OrganisationController::class, 'create'])->name('organisations.create');
    Route::post('/organisations', [OrganisationController::class, 'store'])->name('organisations.store')
        ->middleware('throttle:10,1');
    Route::get('/organisations/{organisation}', [OrganisationController::class, 'show'])->name('organisations.show');
    Route::put('/organisations/{organisation}', [OrganisationController::class, 'update'])->name('organisations.update');
    Route::post('/organisations/{organisation}/review', [OrganisationController::class, 'review'])->name('organisations.review');
    Route::post('/organisations/{organisation}/decision', [OrganisationController::class, 'decide'])->name('organisations.decision');
    Route::put('/organisations/{organisation}/status', [OrganisationController::class, 'updateStatus'])->name('organisations.status');
    Route::post('/organisations/{organisation}/renewals', [OrganisationController::class, 'submitRenewal'])->name('organisations.renewals.store');
    Route::put('/organisations/{organisation}/renewals/{renewal}', [OrganisationController::class, 'decideRenewal'])->name('organisations.renewals.decision');
    Route::post('/organisations/{organisation}/executives', [OrganisationController::class, 'assignExecutive'])->name('organisations.executives.store');
    Route::post('/organisations/{organisation}/memberships', [OrganisationController::class, 'requestMembership'])
        ->middleware('throttle:10,1')
        ->name('organisations.memberships.store');
    Route::put('/organisations/{organisation}/memberships/{membership}', [OrganisationController::class, 'decideMembership'])->name('organisations.memberships.decision');

    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store')
        ->middleware('throttle:10,1');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::post('/events/{event}/review', [EventController::class, 'review'])->name('events.review');
    Route::post('/events/{event}/decision', [EventController::class, 'decide'])->name('events.decision');
    Route::post('/events/{event}/completion-report', [EventController::class, 'complete'])->name('events.completion');
    Route::post('/events/{event}/cancel', [EventController::class, 'cancel'])->name('events.cancel');

    Route::get('/disciplinary', [DisciplinaryCaseController::class, 'index'])->name('disciplinary.index');
    Route::get('/disciplinary/create', [DisciplinaryCaseController::class, 'create'])->name('disciplinary.create');
    Route::post('/disciplinary', [DisciplinaryCaseController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('disciplinary.store');
    Route::get('/disciplinary/{case}', [DisciplinaryCaseController::class, 'show'])->name('disciplinary.show');
    Route::post('/disciplinary/{case}/review', [DisciplinaryCaseController::class, 'review'])->name('disciplinary.review');
    Route::post('/disciplinary/{case}/assign', [DisciplinaryCaseController::class, 'assign'])->name('disciplinary.assign');
    Route::post('/disciplinary/{case}/assign-security', [DisciplinaryCaseController::class, 'assignSecurity'])
        ->name('disciplinary.assign-security');
    Route::post('/disciplinary/{case}/investigation', [DisciplinaryCaseController::class, 'investigate'])
        ->name('disciplinary.investigation');
    Route::post('/disciplinary/{case}/response', [DisciplinaryCaseController::class, 'respond'])
        ->name('disciplinary.response');
    Route::post('/disciplinary/{case}/hearings', [DisciplinaryCaseController::class, 'scheduleHearing'])
        ->name('disciplinary.hearings.store');
    Route::put('/disciplinary/{case}/hearings', [DisciplinaryCaseController::class, 'recordHearing'])
        ->name('disciplinary.hearings.update');
    Route::post('/disciplinary/{case}/decisions', [DisciplinaryCaseController::class, 'recommendDecision'])
        ->name('disciplinary.decisions.store');
    Route::put('/disciplinary/decisions/{decision}', [DisciplinaryCaseController::class, 'finalizeDecision'])
        ->name('disciplinary.decisions.finalize');
    Route::post('/disciplinary/{case}/appeals', [DisciplinaryCaseController::class, 'appeal'])
        ->name('disciplinary.appeals.store');
    Route::put('/disciplinary/{case}/appeals', [DisciplinaryCaseController::class, 'decideAppeal'])
        ->name('disciplinary.appeals.update');

    Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
    Route::get('/scholarships/create', [ScholarshipController::class, 'create'])->name('scholarships.create');
    Route::post('/scholarships', [ScholarshipController::class, 'store'])->name('scholarships.store');
    Route::get('/scholarships/{opportunity}', [ScholarshipController::class, 'show'])->name('scholarships.show');
    Route::post('/scholarships/{opportunity}/publish', [ScholarshipController::class, 'publish'])
        ->name('scholarships.publish');
    Route::post('/scholarships/{opportunity}/applications', [ScholarshipController::class, 'apply'])
        ->middleware('throttle:5,1')
        ->name('scholarships.applications.store');
    Route::get('/scholarship-applications/{application}', [ScholarshipController::class, 'showApplication'])
        ->name('scholarships.applications.show');
    Route::post('/scholarship-applications/{application}/review', [ScholarshipController::class, 'review'])
        ->name('scholarships.applications.review');
    Route::post('/scholarship-applications/{application}/decision', [ScholarshipController::class, 'decide'])
        ->name('scholarships.applications.decision');

    Route::get('/welfare', [WelfareController::class, 'index'])->name('welfare.index');
    Route::get('/welfare/create', [WelfareController::class, 'create'])->name('welfare.create');
    Route::post('/welfare', [WelfareController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('welfare.store');
    Route::get('/welfare/{welfareRequest}', [WelfareController::class, 'show'])->name('welfare.show');
    Route::post('/welfare/{welfareRequest}/assign', [WelfareController::class, 'assign'])->name('welfare.assign');
    Route::post('/welfare/{welfareRequest}/assessment', [WelfareController::class, 'assess'])->name('welfare.assessment');
    Route::post('/welfare/{welfareRequest}/decision', [WelfareController::class, 'decide'])->name('welfare.decision');
    Route::post('/welfare/{welfareRequest}/assistance', [WelfareController::class, 'addAssistance'])
        ->name('welfare.assistance.store');
    Route::put('/welfare/{welfareRequest}/assistance/{assistance}/delivery', [WelfareController::class, 'markDelivered'])
        ->name('welfare.assistance.delivery');
    Route::put('/welfare/{welfareRequest}/assistance/{assistance}/receipt', [WelfareController::class, 'confirmAssistance'])
        ->name('welfare.assistance.receipt');
    Route::post('/welfare/{welfareRequest}/notes', [WelfareController::class, 'addNote'])
        ->name('welfare.notes.store');

    Route::get('/counselling', [CounsellingController::class, 'index'])->name('counselling.index');
    Route::post('/counselling/availability', [CounsellingController::class, 'storeAvailability'])
        ->name('counselling.availability.store');
    Route::post('/counselling/availability/{slot}/booking', [CounsellingController::class, 'book'])
        ->middleware('throttle:10,1')
        ->name('counselling.booking.store');
    Route::get('/counselling/appointments/{appointment}', [CounsellingController::class, 'show'])
        ->name('counselling.appointments.show');
    Route::post('/counselling/appointments/{appointment}/reschedules', [CounsellingController::class, 'requestReschedule'])
        ->name('counselling.reschedules.store');
    Route::put('/counselling/appointments/{appointment}/reschedules/{reschedule}', [CounsellingController::class, 'decideReschedule'])
        ->name('counselling.reschedules.decision');
    Route::put('/counselling/appointments/{appointment}/cancel', [CounsellingController::class, 'cancel'])
        ->name('counselling.appointments.cancel');
    Route::put('/counselling/appointments/{appointment}/outcome', [CounsellingController::class, 'recordOutcome'])
        ->name('counselling.appointments.outcome');
    Route::put('/counselling/appointments/{appointment}/notes', [CounsellingController::class, 'saveNotes'])
        ->name('counselling.notes.update');

    Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
    Route::get('/feedback/create', [FeedbackController::class, 'create'])->name('feedback.create');
    Route::post('/feedback', [FeedbackController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('feedback.store');
    Route::get('/feedback/{submission}', [FeedbackController::class, 'show'])->name('feedback.show');
    Route::put('/feedback/{submission}', [FeedbackController::class, 'update'])->name('feedback.update');

    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');
    Route::get('/reports/{report}/export', [ReportController::class, 'export'])
        ->middleware('permission:reports.view')
        ->name('reports.export');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])
            ->middleware('permission:users.create')
            ->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::put('/users/{user}/status', [AdminUserController::class, 'updateStatus'])
            ->middleware('permission:users.manage')
            ->name('users.status');
        Route::put('/users/{user}/roles', [AdminUserController::class, 'updateRoles'])
            ->middleware('permission:users.assign_standard_roles')
            ->name('users.roles');
        Route::get('/venues', [VenueController::class, 'index'])
            ->middleware('permission:settings.manage')
            ->name('venues.index');
        Route::post('/venues', [VenueController::class, 'store'])
            ->middleware('permission:settings.manage')
            ->name('venues.store');
        Route::put('/venues/{venue}', [VenueController::class, 'update'])
            ->middleware('permission:settings.manage')
            ->name('venues.update');
    });
});
