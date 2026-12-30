<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\StoreProfileRequest;
use App\Http\Requests\Candidate\UpdateProfileRequest;
use App\Models\Skill;
use App\Services\CandidateProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly CandidateProfileService $profiles) {}

    public function show(Request $request): Response
    {
        return Inertia::render('Candidate/Profile', [
            'profile' => $request->user()->candidateProfile()->with([
                'skills:id,name',
                'educations' => fn ($query) => $query->orderByDesc('start_year'),
                'experiences' => fn ($query) => $query->orderByDesc('start_date'),
            ])->first(),
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreProfileRequest $request): RedirectResponse
    {
        $this->profiles->create($request->user(), $request->validated());

        return to_route('candidate.profile.show')->with('success', 'Profile created.');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profiles->update($request->user()->candidateProfile, $request->validated());

        return to_route('candidate.profile.show')->with('success', 'Profile updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $profile = $request->user()->candidateProfile()->firstOrFail();
        Gate::authorize('delete', $profile);

        $this->profiles->delete($profile);

        return to_route('candidate.profile.show')->with('success', 'Profile deleted.');
    }
}
