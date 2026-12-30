<?php

namespace App\Http\Controllers;

use App\Http\Resources\OpportunityResource;
use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    /**
     * Public once verified. Until then only its owner and the admins can open it.
     */
    public function show(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('Companies/Show', [
            'company' => $company->only(['name', 'industry', 'website', 'city', 'description', 'verification_status']),
            'opportunities' => OpportunityResource::collection(
                $company->opportunities()->active()->with(['company', 'skills'])->latest('published_at')->latest('id')->paginate(10)
            ),
        ]);
    }
}
