<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Models\Application;
use App\Services\ActivityLogger;
use App\Services\ApplicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    /**
     * The only way to read a resume. The file is always a download, so the browser never opens it on our domain.
     */
    public function __invoke(Request $request, Application $application, ActivityLogger $activity): StreamedResponse
    {
        Gate::authorize('downloadResume', $application);

        $disk = Storage::disk(ApplicationService::RESUME_DISK);
        $path = $application->resume_path;

        abort_unless($path !== null && $disk->exists($path), 404);

        if ($request->user()->hasRole(UserRole::Admin)) {
            $activity->record(ActivityAction::ResumeDownloadedByAdmin, $application, $request->user());
        }

        $name = Str::slug($application->candidateProfile->user->name) ?: 'candidate';

        return $disk->download($path, "{$name}-resume.".pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
