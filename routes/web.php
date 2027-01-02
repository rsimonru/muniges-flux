<?php

use App\Http\Controllers\PdfDownloadController;
use App\Http\Controllers\QrScannerController;
use App\Http\Controllers\RedsysController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;

// Route::view('/', 'welcome')->name('home');

// Route::get('/', function () {
//     // return response()->redirectTo(route('login'));
// })->name('home');

// Redsys webhook
Route::post('/redsys-wh', [RedsysController::class, 'paymentWH'])->name('redsys.wh');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(['emt-signed'])->group(function () {
        // PDF download
        Route::get('/general/pdf-download/{model}/{model_id}', [PdfDownloadController::class, 'download'])->name('general.pdf-download');
    });
    Route::get('/test', [TestController::class, 'test'])->name('test');

    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('/', 'pages::dashboard')->name('home');

    // Admin Users
    Route::livewire('admin/users', 'pages::admin.users.index')->name('admin.users.index');
    Route::livewire('admin/users/create', 'pages::admin.users.user')->name('admin.users.create');
    Route::livewire('admin/users/{id}/edit', 'pages::admin.users.user')->name('admin.users.edit');

    // Admin Groups
    Route::livewire('admin/groups', 'pages::admin.groups.index')->name('admin.groups.index');
    Route::livewire('admin/groups/create', 'pages::admin.groups.group')->name('admin.groups.create');
    Route::livewire('admin/groups/{id}/edit', 'pages::admin.groups.group')->name('admin.groups.edit');

    // Admin Schedules
    Route::livewire('admin/schedules', 'pages::admin.schedules.index')->name('admin.schedules.index');
    Route::livewire('admin/schedules/create', 'pages::admin.schedules.schedule')->name('admin.schedules.create');
    Route::livewire('admin/schedules/{id}/edit', 'pages::admin.schedules.schedule')->name('admin.schedules.edit');

    // Admin Permissions
    Route::livewire('admin/permissions', 'pages::admin.permissions.index')->name('admin.permissions.index');
    Route::livewire('admin/permissions/create', 'pages::admin.permissions.permission')->name('admin.permissions.create');
    Route::livewire('admin/permissions/{id}/edit', 'pages::admin.permissions.permission')->name('admin.permissions.edit');

    // Admin Menus
    Route::livewire('admin/menus', 'pages::admin.menus.index')->name('admin.menus.index');
    Route::livewire('admin/menus/create', 'pages::admin.menus.menu')->name('admin.menus.create');
    Route::livewire('admin/menus/{id}/edit', 'pages::admin.menus.menu')->name('admin.menus.edit');

    // Admin Townhalls
    Route::livewire('admin/townhalls', 'pages::admin.townhalls.index')->name('admin.townhalls.index');
    Route::livewire('admin/townhalls/create', 'pages::admin.townhalls.townhall')->name('admin.townhalls.create');
    Route::livewire('admin/townhalls/{id}/edit', 'pages::admin.townhalls.townhall')->name('admin.townhalls.edit');
    Route::livewire('admin/townhall-data', 'pages::admin.townhalls.townhall-data')->name('admin.townhall-data.edit');

    // Sport events
    Route::livewire('sports/events', 'pages::sports.events.index')->name('sports.events.index');
    Route::livewire('sports/events/create', 'pages::sports.events.event')->name('sports.events.create');
    Route::livewire('sports/events/{id}/edit', 'pages::sports.events.event')->name('sports.events.edit');
    Route::livewire('sports/registrations', 'pages::sports.registrations.index')->name('sports.registrations.index');
    Route::livewire('sports/registration-new/{events_id}', 'pages::sports.registrations.registration')->name('sports.registration-new');
    Route::livewire('sports/registrations/{id}/edit', 'pages::sports.registrations.registration')->name('sports.registrations.edit');
    Route::livewire('sports/registration-new', 'pages::sports.registrations.select-event')->name('sports.registration-new.select');

    Route::livewire('sports/registration-payments', 'pages::sports.payments.index')->name('sports.registration-payments.index');

    // Sport installations
    Route::livewire('sports/installations', 'pages::sports.installations.index')->name('sports.installations.index');
    Route::livewire('sports/installations/create', 'pages::sports.installations.installation')->name('sports.installations.create');
    Route::livewire('sports/installations/{id}/edit', 'pages::sports.installations.installation')->name('sports.installations.edit');
    Route::livewire('sports/reservations', 'pages::sports.reservations.index')->name('sports.reservations.index');
    Route::livewire('sports/reservation-new/select-installation', 'pages::sports.reservations.select-installation')->name('sports.reservation-new.select-installation');
    Route::livewire('sports/reservation-new/{installation_id}/{token}', 'pages::sports.reservations.new')->name('sports.reservation-new.create');
    Route::livewire('sports/reservation-new/edit/{reservation_id}/{token}', 'pages::sports.reservations.new')->name('sports.reservation-new.edit');

    // Services - Cementery deaths
    Route::livewire('services/deaths', 'pages::services.deaths.index')->name('services.deaths.index');
    Route::livewire('services/death-new', 'pages::services.deaths.death')->name('services.death-new');
    Route::livewire('services/deaths/{id}/edit', 'pages::services.deaths.death')->name('services.deaths.edit');

    // Services - Events (incidents)
    Route::livewire('services/events', 'pages::services.events.index')->name('services.events.index');
    Route::livewire('services/event-new', 'pages::services.events.event')->name('services.event-new');
    Route::livewire('services/events/{id}/edit', 'pages::services.events.event')->name('services.events.edit');

    // Social Services - Files
    Route::livewire('social-services/files', 'pages::social-services.files.index')->name('social-services.files.index');
    Route::livewire('social-services/file-new', 'pages::social-services.files.file')->name('social-services.file-new');
    Route::livewire('social-services/files/{id}/edit', 'pages::social-services.files.file')->name('social-services.files.edit');

    // Staff - Employees
    Route::livewire('staff/employees', 'pages::staff.employees.index')->name('staff.employees.index');
    Route::livewire('staff/employee-new', 'pages::staff.employees.employee')->name('staff.employee-new');
    Route::livewire('staff/employees/{id}/edit', 'pages::staff.employees.employee')->name('staff.employees.edit');

    // Staff - Areas
    Route::livewire('staff/areas', 'pages::staff.areas.index')->name('staff.areas.index');
    Route::livewire('staff/area-new', 'pages::staff.areas.area')->name('staff.area-new');
    Route::livewire('staff/areas/{id}/edit', 'pages::staff.areas.area')->name('staff.areas.edit');

    // Staff - Signings
    Route::livewire('staff/signings', 'pages::staff.signings.index')->name('staff.signings.index');

    // QR scanner
    Route::livewire('sports/ticket-chop-select', 'pages::qr-scanner.scanner-select')->name('sports.ticket-chop-select');
    Route::livewire('sports/ticket-chop/{type}/{id}', 'pages::qr-scanner.scanner')->name('sports.ticket-chop.scan');
    Route::livewire('tickets/ticket-chop-select', 'pages::qr-scanner.scanner-select')->name('tickets.ticket-chop-select');
    Route::livewire('tickets/ticket-chop/{type}/{id}', 'pages::qr-scanner.scanner')->name('tickets.ticket-chop.scan');
    Route::post('/general/ticket-chop-validate', [QrScannerController::class, 'validateQR'])->name('general.ticket-chop-validate');
});

require __DIR__.'/settings.php';
