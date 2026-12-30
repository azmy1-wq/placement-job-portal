<?php

namespace App\Http\Controllers\Candidate;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    /**
     * Every application with its timeline. The employer's note is left out: it may have been written for colleagues only.
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = is_string($status) ? ApplicationStatus::tryFrom($status) : null;

        return Inertia::render('Candidate/Applications', [
            'applications' => JsonResource::collection(
                Application::query()
                    ->where('candidate_profile_id', $request->user()->candidateProfile?->id)
                    ->when($status, fn (Builder $query, ApplicationStatus $status) => $query->where('status', $status))
                    ->with(['opportunity.company', 'statusHistories' => fn ($query) => $query->oldest()->oldest('id')])
                    ->latest('applied_at')
                    ->latest('id')
                    ->paginate(10)
                    ->withQueryString()
                    ->through(fn (Application $application): array => [
                        ...$application->only(['id', 'status', 'applied_at']),
                        'opportunity' => $application->opportunity->title,
                        // Removed offers answer 403, so they get no link.
                        'slug' => $application->opportunity->isPublic() ? $application->opportunity->slug : null,
                        'company' => $application->opportunity->company->name,
                        'has_resume' => $application->resume_path !== null,
                        'can_withdraw' => $application->status->canBeWithdrawn(),
                        'history' => $application->statusHistories->map->only(['id', 'to_status', 'created_at']),
                    ])
            ),
            'status' => $status,
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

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
