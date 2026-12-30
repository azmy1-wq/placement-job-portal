<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationReasonRequest;
use App\Models\Application;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function index(Request $request): Response
    {
        $role = $request->query('role');
        $role = is_string($role) ? UserRole::tryFrom($role) : null;
        $search = $request->query('q');
        $search = is_string($search) ? Str::limit(trim($search), 100, '') : '';

        return Inertia::render('Admin/Users/Index', [
            'users' => JsonResource::collection(
                User::query()
                    ->select(['id', 'name', 'email', 'role', 'status', 'created_at'])
                    ->when($role, fn (Builder $query, UserRole $role) => $query->where('role', $role))
                    // whereLike does not escape the wildcards, so a search for "%" would match everyone.
                    ->when($search !== '', fn (Builder $query) => $query
                        ->whereAny(['name', 'email'], 'like', '%'.str_replace(['%', '_'], '', $search).'%'))
                    ->orderBy('id')
                    ->paginate(20)
                    ->withQueryString()
            ),
            'filters' => ['q' => $search, 'role' => $role],
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Read-only. The profile and applications are there to settle a report or a dispute.
     */
    public function show(Request $request, User $user): Response
    {
        Gate::authorize('view', $user);

        $profile = $user->candidateProfile?->load('skills');

        return Inertia::render('Admin/Users/Show', [
            'account' => $user->only(['id', 'name', 'email', 'role', 'status', 'email_verified_at', 'created_at']),
            'canChangeStatus' => $request->user()->can('changeStatus', $user),
            'company' => $user->company?->only(['name', 'verification_status', 'industry', 'city']),
            'profile' => $profile === null ? null : [
                ...$profile->only(['headline', 'bio', 'phone', 'city', 'years_experience', 'is_searchable']),
                'skills' => $profile->skills->pluck('name')->sort()->values(),
            ],
            'applications' => $profile === null ? [] : $profile->applications()
                ->with(['opportunity.company', 'statusHistories' => fn ($query) => $query->oldest()->oldest('id')])
                ->latest('applied_at')
                ->latest('id')
                ->limit(50)
                ->get()
                ->map(fn (Application $application): array => [
                    ...$application->only(['id', 'status', 'cover_letter']),
                    'has_resume' => $application->resume_path !== null,
                    'opportunity' => $application->opportunity->title,
                    'company' => $application->opportunity->company->name,
                    'history' => $application->statusHistories->map->only(['id', 'to_status', 'note', 'created_at']),
                ]),
        ]);
    }

    public function suspend(ModerationReasonRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('changeStatus', $user);

        $this->accounts->suspend($user, $request->user(), $request->validated('reason'));

        return back()->with('success', "{$user->name} is suspended.");
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('changeStatus', $user);

        $this->accounts->reactivate($user, $request->user());

        return back()->with('success', "{$user->name} is active again.");
    }
}
