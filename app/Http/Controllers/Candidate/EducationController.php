<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\EducationRequest;
use App\Models\CandidateEducation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EducationController extends Controller
{
    public function store(EducationRequest $request): RedirectResponse
    {
        $request->user()->candidateProfile->educations()->create($request->validated());

        return to_route('candidate.profile.show')->with('success', 'Education added.');
    }

    public function update(EducationRequest $request, CandidateEducation $education): RedirectResponse
    {
        $education->update($request->validated());

        return to_route('candidate.profile.show')->with('success', 'Education updated.');
    }

    public function destroy(CandidateEducation $education): RedirectResponse
    {
        Gate::authorize('update', $education->candidateProfile);

        $education->delete();

        return to_route('candidate.profile.show')->with('success', 'Education removed.');
    }
}
