<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationReasonRequest;
use App\Models\Company;
use App\Services\ModerationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(private readonly ModerationService $moderation) {}

    /**
     * Pending companies first, oldest first, because they are waiting for an answer.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Companies', [
            'companies' => JsonResource::collection(
                Company::query()
                    ->select(['id', 'owner_id', 'name', 'industry', 'website', 'city', 'verification_status', 'created_at'])
                    ->with('owner:id,name')
                    ->withCount(['opportunities as active_opportunities_count' => fn (Builder $query) => $query->active()])
                    ->orderByRaw("case when verification_status = 'pending' then 0 else 1 end")
                    ->oldest()
                    ->oldest('id')
                    ->paginate(20)
            ),
        ]);
    }

    public function verify(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('verify', $company);

        $this->moderation->verifyCompany($company, $request->user());

        return back()->with('success', "{$company->name} is verified.");
    }

    public function reject(ModerationReasonRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('verify', $company);

        $this->moderation->rejectCompany($company, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$company->name} is rejected.");
    }

    public function unverify(ModerationReasonRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('verify', $company);

        $this->moderation->unverifyCompany($company, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$company->name} is no longer verified.");
    }
}
