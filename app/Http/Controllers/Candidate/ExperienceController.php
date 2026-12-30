<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\ExperienceRequest;
use App\Models\CandidateExperience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ExperienceController extends Controller
{
    public function store(ExperienceRequest $request): RedirectResponse
    {
        $request->user()->candidateProfile->experiences()->create($request->validated());

        return to_route('candidate.profile.show')->with('success', 'Experience added.');
    }

    public function update(ExperienceRequest $request, CandidateExperience $experience): RedirectResponse
    {
        $experience->update($request->validated());

        return to_route('candidate.profile.show')->with('success', 'Experience updated.');
    }

    public function destroy(CandidateExperience $experience): RedirectResponse
    {
        Gate::authorize('update', $experience->candidateProfile);

        $experience->delete();

        return to_route('candidate.profile.show')->with('success', 'Experience removed.');
    }
}
