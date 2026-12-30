<?php

namespace App\Enums;

enum ActivityAction: string
{
    // No longer written since offers are reviewed first. Kept so older entries can still be read.
    case OpportunityPublished = 'opportunity.published';
    case OpportunitySubmitted = 'opportunity.submitted';
    case OpportunityApproved = 'opportunity.approved';
    case OpportunityRejected = 'opportunity.rejected';
    case OpportunityClosed = 'opportunity.closed';
    case OpportunityRemoved = 'opportunity.removed';
    case ApplicationStatusChanged = 'application.status_changed';
    case CompanyVerified = 'company.verified';
    case CompanyRejected = 'company.rejected';
    case CompanyUnverified = 'company.unverified';
    case UserSuspended = 'user.suspended';
    case UserReactivated = 'user.reactivated';
    case SkillCreated = 'skill.created';
    case SkillRenamed = 'skill.renamed';
    case SkillDeleted = 'skill.deleted';
    case ResumeDownloadedByAdmin = 'resume.downloaded_by_admin';
}
