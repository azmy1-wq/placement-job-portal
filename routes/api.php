<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ModerationController;
use App\Http\Controllers\Api\V1\OpportunityController;
use App\Http\Controllers\ResumeController;
use Illuminate\Support\Facades\Route;

// Every URL here starts with /api/v1. See bootstrap/app.php.
Route::name('api.v1.')->group(function () {
    Route::middleware('throttle:api-auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->name('login');
    });

    Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
    Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::middleware('verified')->group(function () {
            Route::post('/opportunities/{opportunity}/apply', [ApplicationController::class, 'store'])->middleware('role:candidate')->name('opportunities.apply');
            Route::get('/applications/{application}/resume', ResumeController::class)->name('applications.resume');

            Route::middleware('role:employer')->group(function () {
                Route::post('/opportunities', [OpportunityController::class, 'store'])->name('opportunities.store');
                Route::put('/opportunities/{opportunity}', [OpportunityController::class, 'update'])->name('opportunities.update');
                Route::patch('/opportunities/{opportunity}/submit', [OpportunityController::class, 'submit'])->name('opportunities.submit');
                Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])->name('applications.status');
            });

            Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
                Route::patch('/opportunities/{opportunity}/approve', [ModerationController::class, 'approve'])->name('opportunities.approve');
                Route::patch('/opportunities/{opportunity}/reject', [ModerationController::class, 'reject'])->name('opportunities.reject');
            });
        });
    });
});
