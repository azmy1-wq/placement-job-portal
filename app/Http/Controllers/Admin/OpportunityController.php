<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OpportunityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveOpportunityRequest;
use App\Http\Requests\Admin\ModerationReasonRequest;
use App\Models\Opportunity;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function __construct(private readonly ModerationService $moderation) {}

    /**
     * Opens on the review queue. Drafts are never listed: only their employer can see them.
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = is_string($status) ? OpportunityStatus::tryFrom($status) : null;

        if ($status === null || $status === OpportunityStatus::Draft) {
            $status = OpportunityStatus::PendingReview;
        }

        return Inertia::render('Admin/Opportunities', [
            'opportunities' => JsonResource::collection($this->moderation->opportunities($status)->withQueryString()),
            'status' => $status,
            'statuses' => array_values(array_filter(
                OpportunityStatus::cases(),
                fn (OpportunityStatus $case): bool => $case !== OpportunityStatus::Draft,
            )),
        ]);
    }

    public function approve(ApproveOpportunityRequest $request, Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('review', $opportunity);

        $this->moderation->approveOpportunity($opportunity, $request->user(), $request->reviewedVersion());

        return back()->with('success', "{$opportunity->title} is published.");
    }

    public function reject(ModerationReasonRequest $request, Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('review', $opportunity);

        $this->moderation->rejectOpportunity($opportunity, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$opportunity->title} is rejected.");
    }

    public function remove(ModerationReasonRequest $request, Opportunity $opportunity): RedirectResponse
    {
        Gate::authorize('remove', $opportunity);

        $this->moderation->removeOpportunity($opportunity, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$opportunity->title} is removed.");
    }
}
