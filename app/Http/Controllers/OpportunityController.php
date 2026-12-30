<?php

namespace App\Http\Controllers;

use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Http\Requests\Candidate\StoreApplicationRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\OpportunitySearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function index(Request $request, OpportunitySearch $search): Response|RedirectResponse
    {
        $filters = $search->filters($request->query());
        $opportunities = $search->paginate($filters);

        // An old link can point past the end after offers have closed.
        if ($opportunities->currentPage() > $opportunities->lastPage()) {
            return redirect()->to($opportunities->url($opportunities->lastPage()));
        }

        return Inertia::render('Opportunities/Index', [
            'opportunities' => OpportunityResource::collection($opportunities),
            'filters' => $filters,
            'options' => fn (): array => [
                'work_modes' => WorkMode::cases(),
                'types' => OpportunityType::cases(),
                'cities' => $search->cities(),
            ],
        ]);
    }

    public function show(Request $request, Opportunity $opportunity, ApplicationService $applications): Response
    {
        Gate::authorize('view', $opportunity);

        return Inertia::render('Opportunities/Show', [
            'opportunity' => OpportunityResource::make($opportunity->load(['company', 'skills']))->resolve(),
            'apply' => $this->applyPanel($request->user(), $opportunity, $applications),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function applyPanel(?User $user, Opportunity $opportunity, ApplicationService $applications): array
    {
        $application = $user?->candidateProfile?->applications()->whereBelongsTo($opportunity)->first();

        return [
            'state' => $applications->applyState($user, $opportunity, $application),
            'can_withdraw' => $application !== null && $user->can('withdraw', $application),
            'application' => $application?->only(['id', 'status', 'applied_at']),
            'cover_letter_max' => StoreApplicationRequest::COVER_LETTER_MAX,
            'resume_max_kb' => StoreApplicationRequest::resumeMaxKb(),
        ];
    }
}
