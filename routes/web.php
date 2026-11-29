<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
| URLs are in French because the platform and the club's site are French.
| Route names stay in English, because they are read by developers.
*/

Route::redirect('/', '/tableau-de-bord');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/inscription', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reinitialiser-mot-de-passe/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [NewPasswordController::class, 'store'])->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Signed-in routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

    /* ---- Module 02 : reservation de terrain ---------------------------- */

    Route::get('/disponibilites', AvailabilityController::class)->name('availability');

    Route::get('/mes-reservations', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/reservations/attente', [BookingController::class, 'hold'])->name('bookings.hold');
    Route::get('/reservations/{booking}/confirmer', [BookingController::class, 'confirmForm'])->name('bookings.confirm');
    Route::post('/reservations/{booking}/confirmer', [BookingController::class, 'confirm'])->name('bookings.confirm.store');
    Route::get('/reservations/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::delete('/reservations/{booking}', [BookingController::class, 'cancel'])->name('bookings.cancel');
});

/*
|--------------------------------------------------------------------------
| Behind the desk — receptionist and manager only
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:receptionniste|gerant'])->group(function () {

    /* ---- Module 02 : planning de la réception -------------------------- */
    Route::get('/planning', [PlanningController::class, 'index'])->name('planning');
    Route::post('/planning/comptoir', [PlanningController::class, 'walkIn'])->name('planning.walkin');
    Route::post('/planning/blocage', [PlanningController::class, 'block'])->name('planning.block');
    Route::delete('/planning/blocage/{block}', [PlanningController::class, 'unblock'])->name('planning.unblock');
    Route::post('/planning/reservation/{booking}/etat', [PlanningController::class, 'setState'])->name('planning.state');

    /* ---- Module 06 : paiements ----------------------------------------- */
    Route::get('/caisse', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/caisse/reservation/{booking}', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/caisse/recu/{payment}', [PaymentController::class, 'receipt'])->name('payments.receipt');

    /* ---- Module 04 : fiches clients ------------------------------------ */
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::patch('/clients/{client}/adhesion', [ClientController::class, 'updateMembership'])->name('clients.membership');
});

/*
|--------------------------------------------------------------------------
| Reports and administration — manager only
|--------------------------------------------------------------------------
| The reports are the manager's (use case "Consult the reports": a client or a
| receptionist receives a 403). Reference data belongs to the manager too: a
| receptionist may use the courts and the prices, but may not change them.
*/

Route::middleware(['auth', 'role:gerant'])->group(function () {
    /* ---- Module 07 : rapports ------------------------------------------ */
    Route::get('/rapports', [ReportController::class, 'index'])->name('reports');
    Route::get('/rapports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    /* ---- Administration ------------------------------------------------ */
    Route::get('/administration', [AdminController::class, 'index'])->name('admin');
    Route::patch('/administration/terrains/{court}', [AdminController::class, 'updateCourt'])->name('admin.courts.update');
    Route::post('/administration/tarifs', [AdminController::class, 'storeRate'])->name('admin.rates.store');
    Route::patch('/administration/horaires', [AdminController::class, 'updateHours'])->name('admin.hours.update');
    Route::patch('/administration/personnel/{staff}', [AdminController::class, 'toggleStaff'])->name('admin.staff.toggle');
});
