<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\StoreCompanyRequest;
use App\Http\Requests\Employer\UpdateCompanyRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(private readonly CompanyService $companies) {}

    public function show(Request $request): Response
    {
        return Inertia::render('Employer/Company', [
            'company' => $request->user()->company?->only([
                'id', 'name', 'industry', 'website', 'city', 'description', 'verification_status',
            ]),
        ]);
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $this->companies->create($request->user(), $request->validated());

        return to_route('employer.company.show')->with('success', 'Company created.');
    }

    public function update(UpdateCompanyRequest $request, Company $company): RedirectResponse
    {
        $this->companies->update($company, $request->validated());

        return to_route('employer.company.show')->with('success', 'Company updated.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        Gate::authorize('delete', $company);

        $this->companies->delete($company);

        return to_route('employer.company.show')->with('success', 'Company deleted.');
    }
}
