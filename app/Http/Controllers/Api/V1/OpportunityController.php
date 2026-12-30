<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\StoreOpportunityRequest;
use App\Http\Requests\Employer\UpdateOpportunityRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Opportunity;
use App\Services\OpportunitySearch;
use App\Services\OpportunityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OpportunityController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(private readonly OpportunityService $opportunities) {}

    public function index(Request $request, OpportunitySearch $search): AnonymousResourceCollection
    {
        return OpportunityResource::collection($search->paginate($search->filters($request->query()), self::PER_PAGE));
    }

    /**
     * Public, but a token lets the owner and admins read an offer that is not online.
     */
    public function show(Request $request, Opportunity $opportunity): OpportunityResource
    {
        $user = $request->user('sanctum');

        // This route is public, so the "active" middleware does not run. A suspended account counts as a guest.
        Gate::forUser($user?->isActive() ? $user : null)->authorize('view', $opportunity);

        return $this->resource($opportunity);
    }

    public function store(StoreOpportunityRequest $request): JsonResponse
    {
        $opportunity = $this->opportunities->create($request->user(), $request->validated());

        return $this->resource($opportunity->refresh())->response()->setStatusCode(201);
    }

    public function update(UpdateOpportunityRequest $request, Opportunity $opportunity): OpportunityResource
    {
        $this->opportunities->update($opportunity, $request->validated(), $request->user());

        return $this->resource($opportunity->refresh());
    }

    public function submit(Request $request, Opportunity $opportunity): OpportunityResource
    {
        Gate::authorize('submit', $opportunity);

        $this->opportunities->submit($opportunity, $request->user());

        return $this->resource($opportunity->refresh());
    }

    private function resource(Opportunity $opportunity): OpportunityResource
    {
        return OpportunityResource::make($opportunity->load(['company', 'skills']));
    }
}
