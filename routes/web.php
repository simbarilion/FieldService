<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Field\CalendarController as FieldCalendarController;
use App\Http\Controllers\Field\PushSubscriptionController;
use App\Http\Controllers\Field\TicketController as FieldTicketController;
use App\Http\Controllers\Field\TicketTransitionController as FieldTicketTransitionController;
use App\Http\Controllers\Field\TodayController;
use App\Http\Controllers\Office\CalendarController;
use App\Http\Controllers\Office\ClientController;
use App\Http\Controllers\Office\DashboardController;
use App\Http\Controllers\Office\SiteController;
use App\Http\Controllers\Office\TicketAssignmentController;
use App\Http\Controllers\Office\TicketController;
use App\Http\Controllers\Office\TicketTransitionController;
use App\Http\Controllers\Office\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shared\TicketActController;
use App\Http\Controllers\Shared\TicketActScanController;
use App\Http\Controllers\Shared\TicketCloseController;
use App\Http\Controllers\Shared\TicketMaterialController;
use App\Http\Controllers\Shared\TicketPhotoController;
use App\Http\Controllers\Shared\TicketReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::view('/offline', 'offline')->name('offline');

Route::get('/manifest.webmanifest', function () {
    return response()->json(
        json_decode(file_get_contents(public_path('manifest.webmanifest')), true)
    );
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'active', 'role:manager,dispatcher'])
    ->name('dashboard');

Route::middleware(['auth', 'active', 'role:specialist'])->group(function () {
    Route::get('/field/today', TodayController::class)->name('field.today');
    Route::get('/field/calendar', FieldCalendarController::class)->name('field.calendar');
    Route::get('/field/tickets/{ticket}', [FieldTicketController::class, 'show'])->name('field.tickets.show');
    Route::post('/field/tickets/{ticket}/transition', [FieldTicketTransitionController::class, 'store'])
        ->name('field.tickets.transition');
    Route::post('/field/push-subscriptions', [PushSubscriptionController::class, 'store'])
        ->name('field.push-subscriptions.store');
});

Route::middleware(['auth', 'active', 'role:manager,dispatcher'])->group(function () {
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::post('/clients/{client}/sites', [SiteController::class, 'store'])->name('clients.sites.store');
    Route::get('/sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit');
    Route::put('/sites/{site}', [SiteController::class, 'update'])->name('sites.update');

    Route::get('/calendar', CalendarController::class)->name('calendar');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::post('/tickets/{ticket}/assign', [TicketAssignmentController::class, 'store'])->name('tickets.assign');
    Route::post('/tickets/{ticket}/cancel', [TicketTransitionController::class, 'cancel'])->name('tickets.cancel');
    Route::post('/tickets/{ticket}/transition', [TicketTransitionController::class, 'store'])->name('tickets.transition');
});

Route::get('/tickets/{ticket}', [TicketController::class, 'show'])
    ->middleware(['auth', 'active'])
    ->name('tickets.show');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/tickets/{ticket}/photos', [TicketPhotoController::class, 'store'])->name('tickets.photos.store');
    Route::get('/tickets/{ticket}/photos/{photo}', [TicketPhotoController::class, 'show'])->name('tickets.photos.show');
    Route::put('/tickets/{ticket}/report', [TicketReportController::class, 'update'])->name('tickets.report.update');
    Route::post('/tickets/{ticket}/materials', [TicketMaterialController::class, 'store'])->name('tickets.materials.store');
    Route::delete('/tickets/{ticket}/materials/{material}', [TicketMaterialController::class, 'destroy'])
        ->name('tickets.materials.destroy');
    Route::post('/tickets/{ticket}/close', [TicketCloseController::class, 'store'])->name('tickets.close');
    Route::get('/tickets/{ticket}/act.pdf', [TicketActController::class, 'show'])->name('tickets.act');
    Route::get('/tickets/{ticket}/act-scan.pdf', [TicketActScanController::class, 'show'])->name('tickets.act-scan');
    Route::post('/tickets/{ticket}/act-scan', [TicketActScanController::class, 'store'])->name('tickets.act-scan.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
