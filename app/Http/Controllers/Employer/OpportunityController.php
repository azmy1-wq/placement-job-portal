<?php

namespace App\Http\Controllers\Employer;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\StoreOpportunityRequest;
use App\Http\Requests\Employer\UpdateOpportunityRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Services\OpportunityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function __construct(private readonly OpportunityService $opportunities) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $company = $request->user()->company;

        if ($company === null) {
            return $this->redirectToCompany();
        }

        $status = $request->query('status');
        $status = is_string($status) ? OpportunityStatus::tryFrom($status) : null;

        return Inertia::render('Employer/Opportunities/Index', [
            'opportunities' => OpportunityResource::collection(
                Opportunity::query()
                    ->forCompany($company)
                    ->when($status, fn (Builder $query, OpportunityStatus $status) => $query->where('status', $status))
                    ->latest()
                    ->latest('id')
                    ->paginate(20)
                    ->withQueryString()
            ),
            'status' => $status,
            'statuses' => OpportunityStatus::cases(),
            'companyIsVerified' => $company->isVerified(),
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->company === null) {
            return $this->redirectToCompany();
        }

        return Inertia::render('Employer/Opportunities/Form', ['opportunity' => null, ...$this->formOptions()]);
    }

    public function store(StoreOpportunityRequest $request): RedirectResponse
    {
        $this->opportunities->create($request->user(), $request->validated());

        return to_route('employer.opportunities.index')->with('success', 'Draft saved.');
    }

    public function edit(Opportunity $opportunity): Response
    {
        Gate::authorize('update', $opportunity);

        return Inertia::render('Employer/Opportunities/Form', [
            'opportunity' => OpportunityResource::make($opportunity->load('skills'))->resolve(),
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateOpportunityRequest $request, Opportunity $opportunity): RedirectResponse
    {
        $this->opportunities->update($opportunity, $request->validated(), $request->user());

        return to_route('employer.opportunities.index')->with('success', $opportunity->refresh()->status === OpportunityStatus::PendingReview
            ? 'Opportunity saved. It is online only after an admin approves this version.'
            : 'Opportunity updated.');
    }

    public function destroy(Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('delete', $opportunity);

        $this->opportunities->delete($opportunity);

        return to_route('employer.opportunities.index')->with('success', 'Opportunity deleted.');
    }

    public function submit(Request $request, Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('submit', $opportunity);

        $this->opportunities->submit($opportunity, $request->user());

        return to_route('employer.opportunities.index')->with('success', 'Sent for review. It goes online once an admin approves it.');
    }

    public function close(Request $request, Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('close', $opportunity);

        $this->opportunities->close($opportunity, $request->user());

        return to_route('employer.opportunities.index')->with('success', 'Opportunity closed.');
    }

    private function redirectToCompany(): RedirectResponse
    {
        return to_route('employer.company.show')->with('error', 'Create your company first.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'types' => array_column(OpportunityType::cases(), 'value'),
            'workModes' => array_column(WorkMode::cases(), 'value'),
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
