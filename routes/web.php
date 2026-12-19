<?php

use App\Http\Controllers\TestController;
use App\Http\Controllers\RedsysController;
use Illuminate\Support\Facades\Route;

// Route::view('/', 'welcome')->name('home');

Route::get('/', function () {
    return response()->redirectTo(route('login'));
})->name('home');

// Redsys webhook
Route::post('/redsys-wh', [RedsysController::class, 'paymentWH'])->name('redsys.wh');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/test', [TestController::class, 'test'])->name('test');

    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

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
    Route::livewire('sports/registrations/{events_id}/create', 'pages::sports.registrations.registration')->name('sports.registrations.create');
    Route::livewire('sports/registrations/{id}/edit', 'pages::sports.registrations.registration')->name('sports.registrations.edit');
    Route::livewire('sports/registrations/select-event', 'pages::sports.registrations.select-event')->name('sports.registrations.select-event');

    Route::livewire('sports/registrations-payments', 'pages::sports.payments.index')->name('sports.registrations-payments.index');

    // Sport events
    Route::livewire('sports/installations', 'pages::sports.installations.index')->name('sports.installations.index');
    Route::livewire('sports/installations/create', 'pages::sports.installations.installation')->name('sports.installations.create');
    Route::livewire('sports/installations/{id}/edit', 'pages::sports.installations.installation')->name('sports.installations.edit');
    Route::livewire('sports/reservations', 'pages::sports.reservations.index')->name('sports.reservations.index');
});

require __DIR__.'/settings.php';
