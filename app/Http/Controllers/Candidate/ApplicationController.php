<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    /**
     * Reached from "Apply Now" while signed out: the auth middleware asks for a login first, then comes back here.
     */
    public function create(Opportunity $opportunity): RedirectResponse
    {
        return to_route('opportunities.show', ['opportunity' => $opportunity, 'apply' => 1]);
    }

    public function store(StoreApplicationRequest $request, Opportunity $opportunity, ApplicationService $applications): RedirectResponse
    {
        $applications->apply(
            $request->user()->candidateProfile,
            $opportunity,
            $request->validated('cover_letter'),
            $request->file('resume'),
        );

        return to_route('opportunities.show', $opportunity)
            ->with('toast', "Application sent to {$opportunity->company->name}.");
    }

    public function withdraw(Request $request, Application $application, ApplicationService $applications): RedirectResponse
    {
        Gate::authorize('withdraw', $application);

        $applications->withdraw($application, $request->user());

        return back()->with('toast', 'Application withdrawn.');
    }
}
