<?php

namespace App\Enums;

enum ActivityAction: string
{
    case OpportunityPublished = 'opportunity.published';
    case OpportunityClosed = 'opportunity.closed';
    case OpportunityRemoved = 'opportunity.removed';
    case ApplicationStatusChanged = 'application.status_changed';
    case CompanyVerified = 'company.verified';
    case CompanyRejected = 'company.rejected';
    case ResumeDownloadedByAdmin = 'resume.downloaded_by_admin';
}
