<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Candidate;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employer;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResumeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:password-check')->name('profile.destroy');
});

Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
Route::get('/opportunities/{opportunity:slug}', [OpportunityController::class, 'show'])->name('opportunities.show');

Route::get('/companies/{company:slug}', [CompanyController::class, 'show'])->name('companies.show');

Route::get('/opportunities/{opportunity:slug}/apply', [Candidate\ApplicationController::class, 'create'])
    ->middleware(['auth', 'verified'])->name('opportunities.apply');
Route::post('/opportunities/{opportunity:slug}/applications', [Candidate\ApplicationController::class, 'store'])
    ->middleware(['auth', 'verified', 'role:candidate', 'throttle:20,1'])->name('opportunities.applications.store');

Route::middleware(['auth', 'verified'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::patch('/read', [NotificationController::class, 'readAll'])->name('read-all');
    Route::patch('/{notification}/open', [NotificationController::class, 'open'])->name('open');
});

Route::get('/applications', [Candidate\ApplicationController::class, 'index'])
    ->middleware(['auth', 'verified', 'role:candidate'])->name('applications.index');

Route::middleware(['auth', 'verified'])->prefix('applications/{application}')->name('applications.')->group(function () {
    Route::get('/resume', ResumeController::class)->name('resume');
    Route::post('/withdraw', [Candidate\ApplicationController::class, 'withdraw'])->middleware('role:candidate')->name('withdraw');
});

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
    Route::patch('/opportunities/{opportunity}/submit', [Employer\OpportunityController::class, 'submit'])->name('opportunities.submit');
    Route::patch('/opportunities/{opportunity}/close', [Employer\OpportunityController::class, 'close'])->name('opportunities.close');
    Route::get('/opportunities/{opportunity}/applications', [Employer\ApplicationController::class, 'index'])->name('opportunities.applications.index');
    Route::patch('/applications/{application}/status', [Employer\ApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::get('/candidates', [Employer\CandidateController::class, 'index'])->middleware('throttle:60,1')->name('candidates.index');
});

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/companies', [Admin\CompanyController::class, 'index'])->name('companies.index');
    Route::patch('/companies/{company}/verify', [Admin\CompanyController::class, 'verify'])->name('companies.verify');
    Route::patch('/companies/{company}/reject', [Admin\CompanyController::class, 'reject'])->name('companies.reject');
    Route::patch('/companies/{company}/unverify', [Admin\CompanyController::class, 'unverify'])->name('companies.unverify');
    Route::get('/opportunities', [Admin\OpportunityController::class, 'index'])->name('opportunities.index');
    Route::patch('/opportunities/{opportunity}/approve', [Admin\OpportunityController::class, 'approve'])->name('opportunities.approve');
    Route::patch('/opportunities/{opportunity}/reject', [Admin\OpportunityController::class, 'reject'])->name('opportunities.reject');
    Route::patch('/opportunities/{opportunity}/remove', [Admin\OpportunityController::class, 'remove'])->name('opportunities.remove');
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
    Route::patch('/users/{user}/reactivate', [Admin\UserController::class, 'reactivate'])->name('users.reactivate');
    Route::resource('skills', Admin\SkillController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/analytics', AnalyticsController::class)->name('analytics.index');
    Route::get('/activity', ActivityLogController::class)->name('activity.index');
});

require __DIR__.'/auth.php';
