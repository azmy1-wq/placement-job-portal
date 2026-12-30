<?php

namespace App\Http\Controllers;

use App\Http\Resources\OpportunityResource;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Opportunities/Index', [
            'opportunities' => OpportunityResource::collection(
                Opportunity::query()->active()->with('company')->latest('published_at')->latest('id')->paginate(20)
            ),
        ]);
    }

    public function show(Opportunity $opportunity): Response
    {
        Gate::authorize('view', $opportunity);

        return Inertia::render('Opportunities/Show', [
            'opportunity' => OpportunityResource::make($opportunity->load(['company', 'skills']))->resolve(),
        ]);
    }
}
