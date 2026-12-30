# Database

MySQL 8.0.16 or newer. The schema comes from the migrations in `database/migrations`; this page describes the result in v1.0.0. The reasons behind it are in [ARCHITECTURE.md](ARCHITECTURE.md), section 4.

## Diagram

```mermaid
erDiagram
    users ||--o| candidate_profiles : "has (candidate)"
    users ||--o| companies : "owns (employer)"
    users |o--o{ companies : "verifies (admin)"
    users |o--o{ opportunities : "writes"
    users ||--o{ notifications : receives
    users |o--o{ activity_logs : performs
    users |o--o{ application_status_histories : "changes status"
    companies ||--o{ opportunities : offers
    opportunities ||--o{ opportunity_skill : needs
    skills ||--o{ opportunity_skill : "tagged in"
    candidate_profiles ||--o{ candidate_skill : has
    skills ||--o{ candidate_skill : "known by"
    candidate_profiles ||--o{ candidate_educations : has
    candidate_profiles ||--o{ candidate_experiences : has
    candidate_profiles ||--o{ applications : sends
    opportunities ||--o{ applications : receives
    applications ||--|{ application_status_histories : records
```

## Tables

Every table has `id`, `created_at` and `updated_at`, except where noted. "?" marks a nullable column.

| Table | Columns |
| --- | --- |
| `users` | `name`, `email`, `role`, `status`, `email_verified_at`?, `password` (hashed), `remember_token`? |
| `candidate_profiles` | `user_id`, `headline`, `bio`?, `phone`?, `city`?, `years_experience`, `resume_path`? (not used, the resume belongs to the application), `is_searchable` (off by default) |
| `candidate_educations` | `candidate_profile_id`, `institution`, `degree`, `field_of_study`?, `start_year`, `end_year`? |
| `candidate_experiences` | `candidate_profile_id`, `company_name`, `job_title`, `start_date`, `end_date`?, `description`? |
| `companies` | `owner_id`, `name`, `slug`, `industry`?, `website`?, `city`?, `description`?, `verification_status`, `verified_at`?, `verified_by`? |
| `opportunities` | `company_id`, `posted_by`?, `title`, `slug`, `description`, `type`, `work_mode`, `city`?, `min_years_experience`, `salary_min`?, `salary_max`?, `currency`?, `status`, `submitted_at`?, `review_note`?, `published_at`?, `deadline_at`? |
| `skills` | `name`, `slug` |
| `opportunity_skill` | `opportunity_id`, `skill_id`, `is_required`. No `id` and no dates |
| `candidate_skill` | `candidate_profile_id`, `skill_id`, `proficiency`. No `id` and no dates |
| `applications` | `candidate_profile_id`, `opportunity_id`, `status`, `cover_letter`?, `resume_path`?, `applied_at` |
| `application_status_histories` | `application_id`, `from_status`?, `to_status`, `changed_by`?, `note`?. Rows are only added, so no `updated_at` |
| `notifications` | `id` (UUID), `type`, `notifiable_type`, `notifiable_id`, `data` (JSON text), `read_at`? |
| `activity_logs` | `user_id`?, `action`, `subject_type`, `subject_id`, `properties` (JSON). Rows are only added, so no `updated_at` |

Laravel and Sanctum add `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` and `personal_access_tokens`.

## Allowed values

Each one is a PHP enum in `app/Enums` and a `CHECK` constraint in MySQL.

| Column | Values |
| --- | --- |
| `users.role` | `candidate`, `employer`, `admin` |
| `users.status` | `active`, `suspended` |
| `companies.verification_status` | `pending`, `verified`, `rejected` |
| `opportunities.type` | `internship`, `full_time`, `part_time`, `contract` |
| `opportunities.work_mode` | `on_site`, `hybrid`, `remote` |
| `opportunities.status` | `draft`, `pending_review`, `rejected`, `published`, `closed`, `removed` |
| `applications.status` | `submitted`, `under_review`, `shortlisted`, `interview`, `offered`, `hired`, `rejected`, `withdrawn` |

Other checks: `salary_min <= salary_max`, `proficiency` from 1 to 5, and an education or experience cannot end before it starts.

SQLite, used by the quick test run, has neither the checks nor the full-text index. The same tests run on MySQL too.

## Foreign keys

| Column | Points to | When the parent is deleted |
| --- | --- | --- |
| `candidate_profiles.user_id` | `users` | Deleted too |
| `candidate_educations`, `candidate_experiences`, `candidate_skill`, `applications`: `candidate_profile_id` | `candidate_profiles` | Deleted too |
| `application_status_histories.application_id` | `applications` | Deleted too |
| `opportunity_skill.opportunity_id` | `opportunities` | Deleted too |
| `companies.owner_id` | `users` | Refused |
| `opportunities.company_id` | `companies` | Refused |
| `applications.opportunity_id` | `opportunities` | Refused, so candidates keep their history |
| `candidate_skill.skill_id`, `opportunity_skill.skill_id` | `skills` | Refused |
| `companies.verified_by`, `opportunities.posted_by`, `application_status_histories.changed_by`, `activity_logs.user_id` | `users` | Set to null |

`notifications` and `personal_access_tokens` can belong to any model, so they have no foreign key. `AccountService::delete` removes them, and the resume files.

## Unique indexes

| Columns | Rule it protects |
| --- | --- |
| `applications (candidate_profile_id, opportunity_id)` | One application per candidate and offer, even with two requests at once |
| `users (email)` | One account per email |
| `candidate_profiles (user_id)`, `companies (owner_id)` | One profile, one company per user |
| `companies (slug)`, `opportunities (slug)`, `skills (name)`, `skills (slug)` | No duplicate address or skill |

## Search and list indexes

| Table | Index | Used for |
| --- | --- | --- |
| `opportunities` | `(status, published_at)`, `(status, type, published_at)`, `(status, city, published_at)` | Public list and filters |
| `opportunities` | `(company_id, status, created_at)` | An employer's offers |
| `opportunities` | `(status, submitted_at)` | Review queue |
| `opportunities` | `(status, deadline_at)` | Offers still open |
| `opportunity_skill` | `(skill_id, opportunity_id)` | Offers by skill |
| `candidate_profiles` | `FULLTEXT (headline, bio)` | Keyword search |
| `candidate_profiles` | `(is_searchable, city, years_experience)`, `(is_searchable, updated_at)` | Candidate search |
| `candidate_skill` | `(skill_id, proficiency, candidate_profile_id)` | Candidates by skill |
| `applications` | `(opportunity_id, status, applied_at)`, `(status, applied_at)` | Applicants, analytics |
| `application_status_histories` | `(application_id, created_at)`, `(to_status, application_id, created_at)` | Timeline, hiring funnel |
| `notifications` | `(notifiable_type, notifiable_id, read_at, created_at)` | Inbox and unread count |
| `activity_logs` | `(action, created_at)`, `(user_id, created_at)`, `(subject_type, subject_id, created_at)` | Log filters |
| `companies` | `(verification_status, created_at)` | Verification queue |
| `users` | `(role, status, created_at)` | Users by role |

## Sample data

`php artisan migrate:fresh --seed` erases the database and creates the same synthetic data each time. Emails and websites use reserved example domains. The seeder refuses to run in production.

| Data | Rows |
| --- | ---: |
| Users | 231 (200 candidates, 30 employers, 1 admin) |
| Companies | 30 (24 verified, 4 pending, 2 rejected) |
| Skills | 40 |
| Opportunities | 120, in every status |
| Applications | 603, in every status |
| Status changes | 1,799 |

Notifications and the activity log start empty: they fill up as you use the site.
