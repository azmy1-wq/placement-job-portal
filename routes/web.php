<?php

use App\Http\Controllers\Candidate;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employer;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
Route::get('/opportunities/{opportunity:slug}', [OpportunityController::class, 'show'])->name('opportunities.show');

Route::get('/opportunities/{opportunity:slug}/apply', [Candidate\ApplicationController::class, 'create'])
    ->middleware(['auth', 'verified'])->name('opportunities.apply');
Route::post('/opportunities/{opportunity:slug}/applications', [Candidate\ApplicationController::class, 'store'])
    ->middleware(['auth', 'verified', 'role:candidate', 'throttle:20,1'])->name('opportunities.applications.store');

Route::middleware(['auth', 'verified', 'role:candidate'])->prefix('candidate')->name('candidate.')->group(function () {
    Route::get('/profile', [Candidate\ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [Candidate\ProfileController::class, 'store'])->name('profile.store');
    Route::put('/profile', [Candidate\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [Candidate\ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/skills', [Candidate\SkillController::class, 'update'])->name('skills.update');
    Route::resource('educations', Candidate\EducationController::class)->only(['store', 'update', 'destroy']);
    Route::resource('experiences', Candidate\ExperienceController::class)->only(['store', 'update', 'destroy']);
});

Route::middleware(['auth', 'verified', 'role:employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::get('/company', [Employer\CompanyController::class, 'show'])->name('company.show');
    Route::resource('companies', Employer\CompanyController::class)->only(['store', 'update', 'destroy']);
    Route::resource('opportunities', Employer\OpportunityController::class)->except('show');
    Route::patch('/opportunities/{opportunity}/publish', [Employer\OpportunityController::class, 'publish'])->name('opportunities.publish');
    Route::patch('/opportunities/{opportunity}/close', [Employer\OpportunityController::class, 'close'])->name('opportunities.close');
});

require __DIR__.'/auth.php';
