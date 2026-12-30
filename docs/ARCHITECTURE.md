# Technical Design: Placement Job Portal

| | |
| --- | --- |
| Task | PK-FS-W1-02 |
| Author | azmy1-wq |
| Status | Design of week 1, compared with v1.0.0 in section 0 |
| Stack | Laravel 13, PHP 8.3+, Vue 3, Inertia 2, Tailwind CSS 3, MySQL 8 |

## 0. What changed in v1.0.0

This is the design written before the code. The rest of the document is unchanged, so the plan and the result can be compared. [DATABASE.md](DATABASE.md) and [API.md](API.md) describe what was built.

| Design | v1.0.0 |
| --- | --- |
| Employers publish directly once verified | An admin approves each offer first: `draft`, `pending_review`, then `published` or `rejected` |
| `education_level` column | `candidate_educations` and `candidate_experiences` tables |
| No author on an offer | `opportunities.posted_by` |
| Tests on MySQL only | SQLite by default, and MySQL as well on GitHub Actions |
| 20 items per page in the API | 15 |
| Invalid status change answers 409 | 422. A duplicate application is still 409 |
| API for my applications and withdrawal | On the website only |
| Hourly job that closes expired offers | Not needed: every query and the apply check compare the deadline |
| Stretch stories | Not built, except profile completeness and hiring charts |
| 20,000-row `PerformanceSeeder` | `scripts/profile-admin-queries.php` |

## 1. Summary

The portal lets candidates find opportunities and track their applications, lets employers publish opportunities and manage applicants, and lets admins verify companies and moderate content.

This document is written before any feature code. Only the Laravel and Breeze scaffold exists today; everything below is the proposed design.

Decisions reviewers should check first:

1. **One role per user**, stored in `users.role`. No permission package.
2. **Duplicate applications are blocked by the database**, with `UNIQUE (candidate_profile_id, opportunity_id)`. Withdrawing keeps the row, so the constraint always holds.
3. **An employer owns exactly one company.** Teams with several recruiters are a stretch goal.
4. **Admins moderate but do not impersonate.** There is no blanket admin bypass in the Policies.
5. **MySQL is used in tests too**, because SQLite cannot run the full-text index (section 7, risk R1).

**Assumption to confirm:** the brief refers to 12 business modules without listing them. The list in section 2 is derived from the required tables, roles and acceptance criteria. If an official list exists, the stories should be remapped to it.

**Out of scope for the 6 weeks:** payments, chat, video interviews, résumé parsing and mobile apps.

## 2. Requirement analysis

**M** = Mandatory, **S** = Stretch. Stretch work starts only when the week's mandatory stories are done.

| # | Module | Candidate | Employer | Admin |
| --- | --- | --- | --- | --- |
| 1 | Authentication and roles | **M** As a candidate, I register, verify my email and log in, so that my data is private. | **M** As an employer, I register with an employer account, so that I get hiring tools. | **M** As an admin, I suspend or reactivate an account, so that I can stop abuse. |
| 2 | Candidate profile and résumé | **M** As a candidate, I edit my profile and upload a PDF résumé, so that I can apply quickly.<br>**S** I see how complete my profile is. | **M** As an employer, I see the profile of people who applied to me, so that I can assess them. | **M** As an admin, I view a profile, so that I can handle a report. |
| 3 | Company profile and verification | **M** As a candidate, I view a verified company page, so that I can trust the employer. | **M** As an employer, I create my company profile and submit it for verification.<br>**S** I invite other recruiters. | **M** As an admin, I approve or reject a company, so that fake employers cannot publish. |
| 4 | Opportunity management | **M** As a candidate, I read the full details and deadline of an opportunity. | **M** As an employer, I draft, publish, edit and close opportunities.<br>**S** I duplicate an old one. | **M** As an admin, I remove an opportunity that breaks the rules. |
| 5 | Skills catalogue | **M** As a candidate, I add skills with a proficiency level, so that employers can find me. | **M** As an employer, I tag an opportunity with required and optional skills. | **M** As an admin, I add and rename skills, so that the list has no duplicates.<br>**S** I merge two skills. |
| 6 | Opportunity search | **M** As a candidate, I search by keyword and filter by type, city, work mode and skill.<br>**S** I save a search and get alerts. | **M** As an employer, I filter my own opportunities by status. | **M** As an admin, I list opportunities by status. |
| 7 | Applications | **M** As a candidate, I apply once to an opportunity with my résumé and a cover letter, and can withdraw. | **M** As an employer, I list the applicants of each of my opportunities. | **M** As an admin, I view an application read-only, so that I can resolve a dispute. |
| 8 | Application tracking | **M** As a candidate, I see the current status and its timeline. | **M** As an employer, I move an application through the pipeline and add a note.<br>**S** I drag cards on a Kanban board. | **M** As an admin, I read the status history. |
| 9 | Candidate search | **M** As a candidate, I choose whether employers can find me. It is off by default. | **M** As a verified employer, I search visible candidates by skill, city and experience.<br>**S** I shortlist candidates before they apply. | **M** As an admin, I search all candidates. |
| 10 | Notifications | **M** As a candidate, I am notified in the app and by email when my status changes. | **M** As an employer, I am notified of new applications.<br>**S** I get a daily digest instead. | **M** As an admin, I am notified when a company asks for verification. |
| 11 | Dashboards and moderation | **M** As a candidate, I see my applications grouped by status. | **M** As an employer, I see open opportunities and new applicants. | **M** As an admin, I see the verification queue and key counts. |
| 12 | Activity log and reporting | **S** As a candidate, I download my own data. | **S** As an employer, I export my applicants as CSV. | **M** As an admin, I filter the activity log by user, action and date.<br>**S** I view hiring trend charts. |

The versioned REST API is a mandatory technical deliverable. It exposes modules 4 to 8 and is not a separate module.

## 3. Roles and permissions (RBAC)

### 3.1 Permission matrix

✅ allowed · 🔸 allowed with the condition shown · ❌ denied

| Action | Guest | Candidate | Employer | Admin |
| --- | :---: | :---: | :---: | :---: |
| Browse published opportunities and verified companies | ✅ | ✅ | ✅ | ✅ |
| Register as candidate or employer | ✅ | ❌ | ❌ | ❌ |
| Create or edit a candidate profile | ❌ | 🔸 own | ❌ | ❌ |
| View a candidate profile | ❌ | 🔸 own | 🔸 applied to them, or searchable (no phone or résumé) | ✅ |
| Download a résumé | ❌ | 🔸 own | 🔸 from applications to own opportunities | ✅ logged |
| Search candidates | ❌ | ❌ | 🔸 verified company, searchable profiles only | ✅ |
| Create or edit a company | ❌ | ❌ | 🔸 own | ❌ |
| Verify or reject a company | ❌ | ❌ | ❌ | ✅ |
| Create or edit an opportunity | ❌ | ❌ | 🔸 own company | ❌ |
| Publish an opportunity | ❌ | ❌ | 🔸 own company, verified | ❌ |
| Close an opportunity | ❌ | ❌ | 🔸 own company | ❌ |
| Remove an opportunity (moderation) | ❌ | ❌ | ❌ | ✅ |
| Apply | ❌ | 🔸 once, published, before the deadline | ❌ | ❌ |
| Withdraw an application | ❌ | 🔸 own, not final | ❌ | ❌ |
| View an application and its history | ❌ | 🔸 own, without employer notes | 🔸 own opportunities | ✅ read-only |
| Change an application's status | ❌ | ❌ | 🔸 own opportunities | ❌ |
| Manage skills | ❌ | ❌ | ❌ | ✅ |
| Suspend or reactivate users | ❌ | ❌ | ❌ | 🔸 not themselves |
| View the activity log | ❌ | ❌ | ❌ | ✅ |
| Read notifications | ❌ | 🔸 own | 🔸 own | 🔸 own |

### 3.2 Enforcement

| Layer | Responsibility |
| --- | --- |
| Middleware | `auth`, `verified`, `active` (rejects suspended users) and `role:employer` for route groups. |
| Policies | Ownership and state, for example "this application belongs to one of my opportunities". |
| Query scopes | Lists return only rows the user may see. A Policy on one record does not protect a list. |
| Vue | Hides buttons using permission flags sent by the server. This is for usability, not security. |

- `role` is never mass assignable. Registration accepts only `candidate` or `employer`; admins come from a seeder or an Artisan command.
- There is no `Gate::before` rule that lets admins do everything. It would let an admin apply to a job or edit an employer's content.
- Résumés are stored on a private disk and served through an authorized controller, never by public URL.
- Every ✅, 🔸 and ❌ in the matrix gets a feature test when its module is built.

## 4. Database design

### 4.1 ERD

```mermaid
erDiagram
    users ||--o| candidate_profiles : "has (candidate)"
    users ||--o| companies : "owns (employer)"
    users |o--o{ companies : "verifies (admin)"
    users ||--o{ notifications : receives
    users |o--o{ activity_logs : performs
    users |o--o{ application_status_histories : "changes status"
    companies ||--o{ opportunities : publishes
    opportunities ||--o{ opportunity_skill : needs
    skills ||--o{ opportunity_skill : "tagged in"
    candidate_profiles ||--o{ candidate_skill : has
    skills ||--o{ candidate_skill : "known by"
    candidate_profiles ||--o{ applications : submits
    opportunities ||--o{ applications : receives
    applications ||--|{ application_status_histories : records

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar role
        varchar status
        timestamp email_verified_at
        varchar password
    }
    candidate_profiles {
        bigint id PK
        bigint user_id FK,UK
        varchar headline
        text bio
        varchar phone
        varchar city
        tinyint years_experience
        varchar education_level
        varchar resume_path
        boolean is_searchable
    }
    companies {
        bigint id PK
        bigint owner_id FK,UK
        varchar name
        varchar slug UK
        varchar industry
        varchar website
        varchar city
        text description
        varchar verification_status
        timestamp verified_at
        bigint verified_by FK
    }
    opportunities {
        bigint id PK
        bigint company_id FK
        varchar title
        varchar slug UK
        text description
        varchar type
        varchar work_mode
        varchar city
        tinyint min_years_experience
        int salary_min
        int salary_max
        char currency
        varchar status
        timestamp published_at
        timestamp deadline_at
    }
    skills {
        bigint id PK
        varchar name UK
        varchar slug UK
    }
    opportunity_skill {
        bigint opportunity_id PK,FK
        bigint skill_id PK,FK
        boolean is_required
    }
    candidate_skill {
        bigint candidate_profile_id PK,FK
        bigint skill_id PK,FK
        tinyint proficiency
    }
    applications {
        bigint id PK
        bigint candidate_profile_id FK "UK with opportunity_id"
        bigint opportunity_id FK "UK with candidate_profile_id"
        varchar status
        text cover_letter
        varchar resume_path
        timestamp applied_at
    }
    application_status_histories {
        bigint id PK
        bigint application_id FK
        varchar from_status
        varchar to_status
        bigint changed_by FK
        varchar note
        timestamp created_at
    }
    notifications {
        uuid id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar subject_type
        bigint subject_id
        json properties
        timestamp created_at
    }
```

All tables also have `created_at` and `updated_at`, except the two pivots (neither) and the two append-only tables, `application_status_histories` and `activity_logs` (`created_at` only). Framework tables (`sessions`, `cache`, `jobs`, `personal_access_tokens`) are left out.

### 4.2 Keys and constraints

| Table | Foreign keys (on delete) | Unique | Checks |
| --- | --- | --- | --- |
| `users` | none | `email` | `role`, `status` in allowed values |
| `candidate_profiles` | `user_id` → `users` (cascade) | `user_id` | none |
| `companies` | `owner_id` → `users` (restrict)<br>`verified_by` → `users` (set null) | `owner_id`; `slug` | `verification_status` in allowed values |
| `opportunities` | `company_id` → `companies` (restrict) | `slug` | `salary_min <= salary_max`; `type`, `work_mode`, `status` in allowed values |
| `skills` | none | `name`; `slug` | none |
| `opportunity_skill` | `opportunity_id` → `opportunities` (cascade)<br>`skill_id` → `skills` (restrict) | PK `(opportunity_id, skill_id)` | none |
| `candidate_skill` | `candidate_profile_id` → `candidate_profiles` (cascade)<br>`skill_id` → `skills` (restrict) | PK `(candidate_profile_id, skill_id)` | `proficiency` from 1 to 5 |
| `applications` | `candidate_profile_id` → `candidate_profiles` (cascade)<br>`opportunity_id` → `opportunities` (restrict) | **`(candidate_profile_id, opportunity_id)`** | `status` in allowed values |
| `application_status_histories` | `application_id` → `applications` (cascade)<br>`changed_by` → `users` (set null) | none | none |
| `notifications` | none: Laravel's polymorphic `notifiable` | none | none |
| `activity_logs` | `user_id` → `users` (set null) | none | none |

- **Statuses are `VARCHAR` with a `CHECK`**, matched by PHP backed enums. Adding a value to a MySQL `ENUM` ties the schema more tightly to one database.
- **Opportunities are closed or removed, never deleted, once they have applications.** The `restrict` rule protects candidates' history.
- **Deleting a candidate** cascades to their profile, skills, applications and histories. Database cascades do not fire Eloquent events, so the delete service must also remove résumé files and notifications.
- **Deleting an employer who owns a company is refused** by the database. They close their account through an admin, who suspends it.

### 4.3 Preventing duplicate applications

```php
$table->unique(
    ['candidate_profile_id', 'opportunity_id'],
    'applications_candidate_opportunity_unique'
);
```

A check in PHP alone is not enough: two fast clicks can both pass "has not applied yet" before either one inserts. With the constraint, MySQL rejects the second insert with error 1062. The service catches `UniqueConstraintViolationException` and returns a clear message (web) or `409 Conflict` (API).

- `applications` has **no soft deletes**. A nullable `deleted_at` in the unique key would let duplicates back in, because MySQL treats `NULL` values as different from each other.
- Withdrawing sets `status = 'withdrawn'`. Applying again, while the opportunity is still open, reactivates the same row and adds a history entry.

### 4.4 Third normal form

- **1NF:** every column holds one value. Skills are in pivot tables, not comma-separated lists.
- **2NF:** `is_required` and `proficiency` depend on the whole composite key of their pivot.
- **3NF:** non-key columns depend only on the key. An opportunity stores `company_id`, not the company name. An application stores no candidate name or email.

Deliberate exceptions:

| Exception | Why | How it stays correct |
| --- | --- | --- |
| `applications.status` repeats the latest history entry | Employers filter by it constantly | Status and history are written in one transaction, by one service |
| `applications.resume_path` can start as a copy of the profile's | An employer must keep seeing the résumé that was sent | It is a separate file, copied at the time of applying |
| `notifications.data` and `activity_logs.properties` are JSON | Their shape depends on the event | They are snapshots for display, never used in joins or filters |

### 4.5 Indexing strategy

Equality columns come first, then the range or sort column, so MySQL can filter and sort from the same index. InnoDB adds the primary key to every secondary index, which gives stable pagination by `id`.

**Opportunity filtering**

| Index | Query served |
| --- | --- |
| `(status, published_at)` | Default feed, newest first |
| `(status, type, published_at)` | Filter by type |
| `(status, city, published_at)` | Filter by city |
| `FULLTEXT (title, description)` | Keyword search |
| `opportunity_skill (skill_id, opportunity_id)` | Filter by skill |
| `(company_id, status, created_at)` | An employer's own list |
| `(status, deadline_at)` | Job that closes expired opportunities |

**Candidate search**

| Index | Query served |
| --- | --- |
| `candidate_profiles (is_searchable, city, years_experience)` | City and minimum experience |
| `candidate_profiles (is_searchable, updated_at)` | Recently active candidates |
| `candidate_skill (skill_id, proficiency, candidate_profile_id)` | Candidates with one or several skills at a minimum level |

**Applications and supporting tables**

| Index | Query served |
| --- | --- |
| `applications UNIQUE (candidate_profile_id, opportunity_id)` | Blocks duplicates and serves "my applications" |
| `applications (opportunity_id, status, applied_at)` | Employer pipeline |
| `application_status_histories (application_id, created_at)` | Timeline |
| `notifications (notifiable_type, notifiable_id, read_at, created_at)` | Unread inbox |
| `activity_logs (subject_type, subject_id, created_at)`, `(user_id, created_at)`, `(action, created_at)` | Admin log filters |
| `users (role, status, created_at)` | Admin user list |
| `companies (verification_status, created_at)` | Verification queue |

`work_mode` has only three values, so it is filtered after the index lookup instead of getting its own index. Each extra index slows down writes; new ones need an `EXPLAIN ANALYZE` that justifies them.

### 4.6 Schema check

The schema was created in a throwaway MySQL 8.0.46 database with 20,000 candidates, 20,000 opportunities (about 8,000 published), 100 skills and 60,800 applications. All data was generated.

| Check | Result |
| --- | --- |
| Insert a second application for the same pair | Rejected, error 1062 |
| Set an unknown application status | Rejected, error 3819 |
| Apply with a candidate profile that does not exist | Rejected, error 1452 |
| Delete an opportunity that has applications | Rejected, error 1451 |
| Delete an employer who owns a company | Rejected, error 1451 |
| Delete a candidate | Their applications are deleted too |

`EXPLAIN ANALYZE` on the main queries, one run each on a warm local server:

| Query | Index chosen by MySQL | Time |
| --- | --- | ---: |
| Feed, 20 newest | `(status, published_at)` | 0.18 ms |
| Type and work mode | `(status, type, published_at)` | 0.14 ms |
| City | `(status, city, published_at)` | 0.13 ms |
| Keyword | `FULLTEXT` | 0.22 ms |
| Opportunities by skill | `(skill_id, opportunity_id)`, then sort | 2.19 ms |
| Candidates by city and experience | `(is_searchable, city, years_experience)` | 0.03 ms |
| Candidates with two skills | `(skill_id, proficiency, candidate_profile_id)`, then sort | 1.72 ms |
| Employer pipeline | `(opportunity_id, status, applied_at)` | 0.01 ms |
| Expired opportunities | `(status, deadline_at)` | 0.12 ms |

These times show that the indexes are used. They are not a production benchmark. The two skill queries sort their matches, so they will grow with the number of people or jobs sharing a skill.

## 5. System architecture

### 5.1 Request flow

```mermaid
flowchart TD
    B["Browser: Vue 3 pages"] -->|"Inertia visit, session cookie"| W["routes/web.php"]
    C["API client"] -->|"JSON, Sanctum token"| A["routes/api.php: /api/v1"]
    W --> MW["Middleware: auth, verified, active, role"]
    A --> MA["Middleware: auth:sanctum, active, throttle"]
    MW --> WC["Web controller"]
    MA --> AC["Api/V1 controller"]
    WC --> FR["Form Request: validation"]
    AC --> FR
    FR --> P["Policy: authorization"]
    P --> S["Service: business rules, transaction"]
    S --> M["Eloquent models"]
    M --> DB[("MySQL 8")]
    S -->|"after commit"| Q["Queued jobs and notifications"]
    Q --> DB
    Q --> E["Email"]
    S --> R1["Web response: Inertia::render, props"]
    S --> R2["API response: API Resource, JSON"]
```

### 5.2 Layers

| Layer | Does | Does not |
| --- | --- | --- |
| Routes | Map URLs and middleware | Contain logic |
| Controllers | Call the Policy and the Service, return a response | Contain business rules |
| Form Requests | Validate and normalize input | Query for business rules |
| Policies | Answer "may this user do this to this record?" | Change data |
| Services | Apply business rules in a transaction | Know about HTTP |
| Jobs and notifications | Slow or repeatable work | Decide business rules |
| API Resources | Choose the public fields | Expose whole models |
| Vue pages | Display props and submit forms | Enforce security |

Web and API controllers are separate because their responses differ, but both call the same Services, so a rule exists once.

Planned Services: `ApplicationService` (apply, withdraw, change status), `OpportunityService` (publish, close, remove), `OpportunitySearch`, `CandidateSearch`, `CompanyVerificationService`, `AccountService` (suspend, delete) and `ActivityLogger`.

### 5.3 Example: applying to an opportunity

```mermaid
sequenceDiagram
    actor U as Candidate
    participant V as Vue page
    participant C as ApplicationController
    participant P as ApplicationPolicy
    participant S as ApplicationService
    participant D as MySQL
    participant Q as Queue worker
    U->>V: Clicks Apply
    V->>C: POST /opportunities/{slug}/applications
    C->>C: StoreApplicationRequest validates
    C->>P: May this user apply?
    P-->>C: Yes, or 403
    C->>S: apply(profile, opportunity, data)
    S->>D: BEGIN, lock the opportunity row
    S->>S: Still published and before the deadline?
    S->>D: INSERT application
    alt Already applied
        D-->>S: Error 1062
        S-->>V: "You have already applied"
    else First application
        S->>D: INSERT status history and activity log
        S->>D: COMMIT
        S->>Q: NewApplicationReceived, after commit
        S-->>V: Redirect to My applications
        Q->>D: Store the employer's notification
        Q->>Q: Send the email
    end
```

Locking the opportunity row stops it from being closed between the check and the insert. If the candidate withdrew earlier, the service finds that row before inserting and reactivates it instead (section 4.3).

### 5.4 Application status

```mermaid
stateDiagram-v2
    [*] --> submitted
    submitted --> under_review
    under_review --> shortlisted
    shortlisted --> interview
    interview --> offered
    offered --> hired
    submitted --> rejected
    under_review --> rejected
    shortlisted --> rejected
    interview --> rejected
    offered --> rejected
    submitted --> withdrawn
    under_review --> withdrawn
    shortlisted --> withdrawn
    interview --> withdrawn
    offered --> withdrawn
    withdrawn --> submitted : applies again
    hired --> [*]
    rejected --> [*]
```

Only the candidate can withdraw or apply again; every other change belongs to the employer. `ApplicationService` locks the application row, checks the transition, updates the status and writes the history in one transaction.

### 5.5 Web routes and REST API

| Purpose | Web (Inertia) | REST API |
| --- | --- | --- |
| List and search | `GET /opportunities` | `GET /api/v1/opportunities` |
| Details | `GET /opportunities/{slug}` | `GET /api/v1/opportunities/{slug}` |
| Apply | `POST /opportunities/{slug}/applications` | `POST /api/v1/opportunities/{slug}/applications` |
| My applications | `GET /applications` | `GET /api/v1/applications` |
| Withdraw | `POST /applications/{id}/withdraw` | `POST /api/v1/applications/{id}/withdraw` |
| Create an opportunity | `POST /employer/opportunities` | `POST /api/v1/employer/opportunities` |
| Change a status | `PATCH /employer/applications/{id}/status` | `PATCH /api/v1/employer/applications/{id}/status` |
| Verify a company | `PATCH /admin/companies/{id}/verification` | Not in v1 |

- **Authentication:** the web uses Breeze's session and CSRF protection. The API uses Sanctum tokens.
- **Versioning:** breaking changes go to `/api/v2`. Adding a field is not a breaking change.
- **Lists:** 20 per page by default, 50 at most. Sort columns come from an allowlist.
- **Status codes:** `401` not logged in, `403` forbidden, `404` not found, `409` duplicate application or invalid transition, `422` validation, `429` too many requests.
- **Rate limits (starting values):** 60 requests a minute per user, 5 login attempts a minute, 10 applications an hour.

### 5.6 Queued and scheduled work

| Work | Trigger | Notes |
| --- | --- | --- |
| `NewApplicationReceived` notification | Application committed | Database and email |
| `ApplicationStatusChanged` notification | Status committed | Database and email |
| `CompanyVerificationRequested`, `CompanyVerified`, `CompanyRejected` notifications | Verification flow | Database and email |
| `CloseExpiredOpportunities` job | Hourly schedule | Safe to run twice. Applying checks the deadline itself, so a late run does no harm. |

The queue uses the `database` driver already set in `.env.example`. Jobs are dispatched after commit, so they never read a row that was rolled back. They retry 3 times with a growing delay, then go to `failed_jobs`. The activity log is written inside the main transaction, not queued, so an action can never succeed without its log entry.

### 5.7 Vue structure

```text
resources/js/
├── Components/      Shared UI: StatusBadge, SkillPicker, Pagination, FilterBar
├── Composables/     useFilters, usePermissions
├── Layouts/         GuestLayout, AuthenticatedLayout, AdminLayout
└── Pages/
    ├── Opportunities/   Index, Show
    ├── Candidate/       Dashboard, Profile, Applications
    ├── Employer/        Dashboard, Company, Opportunities, Applicants, Candidates
    └── Admin/           Dashboard, Companies, Users, Skills, ActivityLog
```

Pages receive data as Inertia props. Filters live in the query string, so a search can be bookmarked or shared. No global store is planned.

## 6. Six-week implementation plan

Each feature is a `feat/wN-...` branch merged into `develop` through a pull request.

| Week | Deliverables | Done when | Main risk |
| --- | --- | --- | --- |
| **1. Foundation** | Repository, scaffold, README, this design | Mentor has reviewed this document | Unclear module list |
| **2. Schema and identity** | Migrations, models, factories, roles, middleware, candidate and company profiles, CI on MySQL | Constraints have tests; roles cannot reach each other's pages | R1, R2, R6 |
| **3. Opportunities** | Skills, opportunity lifecycle, company verification, search and filters | Only verified companies can publish; filters use the planned indexes | R3 |
| **4. Applications** | Apply, withdraw, pipeline, history, notifications, queue | A duplicate returns a clear message; every transition is tested | R4 |
| **5. Admin and API** | Candidate search, dashboards, moderation, activity log, API v1 | The whole RBAC matrix is covered by tests | R5 |
| **6. Hardening** | Security review, N+1 and accessibility checks, demo data, documentation, demo | A fresh clone runs from the README alone; no critical bug open | R7 |

If a week slips, stretch stories go first, then the candidate search page. Applications, RBAC and tests are never cut.

## 7. Risks

| # | Risk | Impact | Mitigation |
| --- | --- | --- | --- |
| R1 | Tests currently use in-memory SQLite, which does not support Laravel's full-text indexes | Migrations fail in tests, or tests pass and MySQL fails | Move the test suite to a MySQL test database in Week 2, before the first feature migration |
| R2 | Breeze's "Delete account" removes the user directly | Employer deletion fails with a database error; candidate files are left behind | Route it through `AccountService` in Week 2 |
| R3 | MySQL full-text ignores words under 3 letters by default | Searching "Go" or "QA" finds nothing | Match short terms against skill names; explain it in the search page |
| R4 | Two requests change the same application at once | Lost update or wrong history | Row lock and transition check in one transaction |
| R5 | A list or API response exposes private data | Privacy breach | Query scopes, API Resources and tests that assert forbidden fields are absent |
| R6 | Email verification is not active yet: `User` does not implement `MustVerifyEmail`, so the `verified` middleware lets everyone through | Unverified accounts can use the portal | Enable it in Week 2 with a test |
| R7 | Stretch work delays mandatory work | Incomplete demo | Weekly scope check; stretch starts only when mandatory is done |

## 8. Synthetic dataset

All data is generated. No real person, company, résumé or password is used.

| Data | Volume | Rules |
| --- | ---: | --- |
| Demo accounts | 3 | One per role, on `example.com` addresses |
| Candidates | 200 | About 60% searchable, 3 to 8 skills each |
| Employers and companies | 30 | 24 verified, 4 pending, 2 rejected |
| Skills | 40 | Fixed list |
| Opportunities | 120 | Published, draft, closed and removed; some with a deadline within 48 hours |
| Applications | About 600 | Every status is present; history follows the allowed transitions |
| Notifications and logs | Derived | Match the seeded applications |

- A fixed Faker seed makes every run produce the same data.
- Seeders run in dependency order: skills, users, profiles and companies, opportunities, applications, histories.
- The main seeder refuses to run in production. Demo passwords are for local use only.
- Emails use the reserved `example.com` domain, and mail uses the `log` driver locally, so nothing reaches a real inbox.
- Edge cases are seeded on purpose: a candidate without a résumé, an opportunity without applicants, a withdrawn application, a suspended user and very long titles.
- A separate `PerformanceSeeder` creates 20,000 candidates and opportunities to repeat the index checks. It is never part of the default seed.

## 9. Alternatives considered

| Choice | Alternative | Why not now |
| --- | --- | --- |
| `role` column | Roles and permissions package | Three fixed roles do not need editable permissions. A pivot can be added later if a user needs several roles. |
| Database unique constraint | Check in the controller or a lock | Neither protects against every writer: another endpoint, a seeder or a script could still insert a duplicate. |
| `applications` references `candidate_profiles` | Reference `users` | The foreign key itself guarantees that only someone with a candidate profile can apply. |
| MySQL full-text search | Elasticsearch or Meilisearch | Another service to install and keep in sync, for a small dataset. `OpportunitySearch` isolates the query, so it can be replaced. |
| Inertia pages plus a versioned API | Vue application that only uses the API | Inertia reuses Laravel's sessions, routing and validation, which saves time. The API stays available for other clients. |
| Database queue | Redis | No extra service to install on an intern's laptop. Changing driver is a configuration change. |

## 10. Acceptance criteria

| Criterion | Where |
| --- | --- |
| Duplicate applications are blocked by a composite unique constraint | 4.2, 4.3, tested in 4.6 |
| Explicit indexes for candidate search and opportunity filters | 4.5, checked in 4.6 |
| Clear RBAC matrix for candidate, employer and admin | 3.1 |

## 11. Questions for the mentor

1. Is there an official list of the 12 modules? Section 2 uses a derived one.
2. Is one company per employer acceptable for the first version?
3. Should admins be able to edit an opportunity, or only remove it as proposed?
