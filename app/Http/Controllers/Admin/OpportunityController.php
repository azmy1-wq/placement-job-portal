<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OpportunityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationReasonRequest;
use App\Models\Opportunity;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    /**
     * Drafts are left out: nobody but their employer can see them.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Opportunities', [
            'opportunities' => JsonResource::collection(
                Opportunity::query()
                    ->select(['id', 'company_id', 'title', 'slug', 'status', 'published_at'])
                    ->with('company:id,name')
                    ->whereNot('status', OpportunityStatus::Draft)
                    ->latest('published_at')
                    ->latest('id')
                    ->paginate(20)
            ),
        ]);
    }

    public function remove(ModerationReasonRequest $request, Opportunity $opportunity, ModerationService $moderation): RedirectResponse
    {
        Gate::authorize('remove', $opportunity);

        $moderation->removeOpportunity($opportunity, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$opportunity->title} is removed.");
    }
}
