<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\SyncSkillsRequest;
use App\Services\CandidateProfileService;
use Illuminate\Http\RedirectResponse;

class SkillController extends Controller
{
    public function update(SyncSkillsRequest $request, CandidateProfileService $profiles): RedirectResponse
    {
        $profiles->syncSkills($request->user()->candidateProfile, $request->validated('skills'));

        return to_route('candidate.profile.show')->with('success', 'Skills updated.');
    }
}
