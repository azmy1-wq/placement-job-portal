<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\UpdateApplicationStatusRequest;
use App\Http\Resources\ApplicantResource;
use App\Models\Application;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function index(Opportunity $opportunity): Response
    {
        Gate::authorize('viewApplications', $opportunity);

        return Inertia::render('Employer/Opportunities/Applicants', [
            'opportunity' => $opportunity->only(['id', 'title', 'status']),
            'applicants' => ApplicantResource::collection(
                $opportunity->applications()
                    ->with(['candidateProfile.user', 'candidateProfile.skills'])
                    ->latest('applied_at')
                    ->latest('id')
                    ->paginate(20)
            ),
        ]);
    }

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application, ApplicationService $applications): RedirectResponse
    {
        $applications->changeStatus($application, $request->status(), $request->user(), $request->validated('note'));

        return back()->with('toast', "Moved to {$request->status()->label()}.");
    }
}
