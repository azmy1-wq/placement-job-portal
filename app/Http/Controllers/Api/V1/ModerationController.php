<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOpportunityRequest;
use App\Http\Requests\Admin\ModerationReasonRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Opportunity;
use App\Services\ModerationService;
use Illuminate\Support\Facades\Gate;

class ModerationController extends Controller
{
    public function __construct(private readonly ModerationService $moderation) {}

    public function approve(ApproveOpportunityRequest $request, Opportunity $opportunity): OpportunityResource
    {
        Gate::authorize('review', $opportunity);

        $this->moderation->approveOpportunity($opportunity, $request->user(), $request->reviewedVersion());

        return OpportunityResource::make($opportunity->refresh());
    }

    public function reject(ModerationReasonRequest $request, Opportunity $opportunity): OpportunityResource
    {
        Gate::authorize('review', $opportunity);

        $this->moderation->rejectOpportunity($opportunity, $request->user(), $request->validated('reason'));

        return OpportunityResource::make($opportunity->refresh());
    }
}
