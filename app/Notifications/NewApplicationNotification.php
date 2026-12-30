<?php

namespace App\Notifications;

use App\Models\Application;

/**
 * Tells an employer about a first application. The cover letter and contact details stay on the site.
 */
class NewApplicationNotification extends PortalNotification
{
    public function __construct(public readonly Application $application) {}

    protected function title(): string
    {
        return "New application: {$this->application->loadMissing('opportunity')->opportunity->title}";
    }

    protected function message(): string
    {
        return "A candidate applied for {$this->application->loadMissing('opportunity')->opportunity->title}.";
    }

    protected function path(): string
    {
        return route('employer.opportunities.applications.index', $this->application->opportunity_id, false);
    }
}
