<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * One URL for every role. The server picks the page, so no one can open the dashboard of another role.
     */
    public function __invoke(Request $request, DashboardService $dashboards): Response
    {
        $user = $request->user();

        return match ($user->role) {
            UserRole::Candidate => Inertia::render('Candidate/Dashboard', $dashboards->forCandidate($user)),
            UserRole::Employer => Inertia::render('Employer/Dashboard', $dashboards->forEmployer($user)),
            UserRole::Admin => Inertia::render('Admin/Dashboard', [
                'pendingCompanies' => Company::query()->where('verification_status', VerificationStatus::Pending)->count(),
            ]),
        };
    }
}
