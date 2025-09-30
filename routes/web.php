<?php

use App\Http\Controllers\Web\AuthController as WebAuthController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\DashboardController as WebDashboardController;
use App\Http\Controllers\Web\FunnelController;
use App\Http\Controllers\Web\StaffJobController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->name('login.perform');
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [WebDashboardController::class, 'home'])->name('home');

    Route::middleware('role:master')->group(function () {
        Route::get('/master', [WebDashboardController::class, 'master'])->name('master.dashboard');
        Route::post('/master/clients', [ClientController::class, 'store'])->name('master.clients.store');
        Route::post('/master/clients/{client}/credentials', [ClientController::class, 'updateCredentials'])->name('master.clients.credentials');
        Route::post('/master/clients/{client}/users', [ClientController::class, 'storeUser'])->name('master.clients.users.store');
        Route::post('/master/clients/{client}/toggle', [ClientController::class, 'toggleCampaign'])->name('master.clients.toggle');
    });

    Route::middleware('role:master,admin')->group(function () {
        Route::get('/admin', [WebDashboardController::class, 'admin'])->name('admin.dashboard');
        Route::post('/admin/clients/{client}/funnel', [FunnelController::class, 'update'])->name('admin.funnel.update');
        Route::post('/admin/clients/{client}/campaign-toggle', [FunnelController::class, 'toggle'])->name('admin.campaign.toggle');
    });

    Route::middleware('role:master,admin,staff')->group(function () {
        Route::get('/staff', [WebDashboardController::class, 'staff'])->name('staff.dashboard');
        Route::post('/staff/jobs/{job}/contact', [StaffJobController::class, 'markContacted'])->name('staff.jobs.contact');
        Route::post('/staff/jobs/{job}/reschedule', [StaffJobController::class, 'reschedule'])->name('staff.jobs.reschedule');
        Route::post('/staff/jobs/{job}/notes', [StaffJobController::class, 'storeNote'])->name('staff.jobs.notes');
    });
});
