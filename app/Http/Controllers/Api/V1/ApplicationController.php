<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\StoreApplicationRequest;
use App\Http\Requests\Employer\UpdateApplicationStatusRequest;
use App\Http\Resources\ApplicantResource;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use Illuminate\Http\JsonResponse;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applications) {}

    public function store(StoreApplicationRequest $request, Opportunity $opportunity): JsonResponse
    {
        $application = $this->applications->apply(
            $request->user()->candidateProfile,
            $opportunity,
            $request->validated('cover_letter'),
            $request->file('resume'),
        );

        return ApplicationResource::make($application)->response()->setStatusCode(201);
    }

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): ApplicantResource
    {
        $this->applications->changeStatus($application, $request->status(), $request->user(), $request->validated('note'));

        return ApplicantResource::make($application->refresh()->load(['candidateProfile.user', 'candidateProfile.skills']));
    }
}
