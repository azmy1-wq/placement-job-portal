# Admin dashboard, analytics and query performance

Task PK-FS-W4-03. Everything described here is in the repository, and every number comes from a run of `scripts/profile-admin-queries.php` or of the test suite. All data is generated.

## 1. Admin dashboard

### Role-gated access

- Every admin route is in one group with the middleware `auth`, `verified` and `role:admin`. `EnsureUserHasRole` compares the role of the signed-in user and answers 403 for anyone else.
- `EnsureUserIsActive` signs suspended accounts out on their next request.
- Each action is checked again by a policy (`CompanyPolicy::verify`, `OpportunityPolicy::review` and `remove`). The route check protects the page, and the policy protects the action even if a route is moved by mistake.
- `/dashboard` is one URL for every role. The server picks the page, so a user cannot ask for another role's dashboard.
- Tests check that candidates and employers get 403 on the admin pages and that employers get 403 on every moderation action.

### Dashboard page

It shows the two queues that need a decision (companies to verify, opportunities to review), the number of active opportunities, and the last five entries of the activity log.

### Employer verification toggle

- Verify: `PATCH /admin/companies/{company}/verify` stores the status, the date and the admin.
- Remove verification: `PATCH /admin/companies/{company}/unverify` needs a reason, clears the date and the admin, and puts the company back to pending.
- Reject: `PATCH /admin/companies/{company}/reject` is for a pending company and also needs a reason.
- Only a verified company can submit opportunities or search candidates.
- Removing a verification does not take live opportunities offline. The company list shows how many are active, so the admin can remove them one by one.

### Opportunity approve or reject

An employer can no longer publish directly. The path is: draft, pending review, then published or rejected.

- The employer submits a draft. It enters the review queue, oldest first.
- Approve publishes it and sets the publication date. It is refused if the company is not verified any more or if the deadline has passed.
- Reject needs a reason. The employer sees it, edits the opportunity and submits it again.
- Remove takes down an opportunity that was already online. The page is hidden, the employer cannot edit it, and its applications are kept.

Every change runs in a transaction that locks the row and reads the status again. If two admins open the same opportunity, the second decision gets the message "This opportunity is not waiting for review" instead of overwriting the first.

### Activity log viewer

- `/admin/activity` lists who did what, on which record, the old and new status, the reason and the time. It has a filter by action and 25 entries per page.
- An entry is written in the same transaction as the change, so neither can exist without the other.
- The model refuses updates and deletes. Someone with direct database access could still change a row.
- Entries hold no candidate names, emails or phone numbers, because they are kept after an account is deleted.

## 2. Reporting and analytics

The page is `/admin/analytics`. `AnalyticsService` calculates everything in SQL. PHP never loads the applications.

- **Applications per stage:** the number of applications in each of the eight statuses now, from one `GROUP BY status`.
- **Hiring funnel:** how many applications ever reached each stage. It reads the status history, so an application that was shortlisted and then rejected still counts as shortlisted.
- **Conversion rate:** hired applications divided by all applications. Each funnel stage also shows its share of the previous stage, which shows where candidates are lost. With no applications the page shows "No data" instead of dividing by zero.
- **Active roles by category and by city:** published opportunities whose deadline has not passed. The category is the opportunity type (internship, full time, part time, contract), because the schema has no other category. Remote roles have no city and form their own group.
- **Average time to first review:** the time from the application to the employer's first decision, which is "under review" or a direct rejection. If a candidate withdrew and applied again, only decisions on the latest attempt count.
- **Waiting for a first review:** how many applications have no decision yet, and the date of the oldest. The average alone hides them, because it only includes applications that were reviewed.

With the sample data the page shows 603 applications, a conversion rate of 9.1% (55 hired), 68 active roles and 82 applications waiting. The average first review is exactly 3 days, because the seeder uses fixed 3-day steps.

## 3. Query profiling

### Method

- MySQL 8.0.46 with generated data: 5,000 opportunities, 47,484 applications, 118,599 history rows and 20,000 log entries.
- Queries are counted with `DB::getQueryLog()`. Times are the median of 5 runs on one machine, so compare them with each other and not with a production server.
- The N+1 versions called "before" were written for this comparison. The application never shipped them, because `Model::shouldBeStrict()` raises an error on lazy loading during development.
- For the index comparison, "before" is the same query with `IGNORE INDEX`, so no index had to be dropped.

### Query count: removing N+1

- **Moderation list, 20 rows:** 42 queries before, 3 after (15.7 ms to 3.4 ms). Before: 2 for the page, then 1 per row for the company and 1 per row for the number of applications.
- **Company list, 20 rows:** 42 queries before, 3 after (24.0 ms to 2.5 ms). The causes were the owner and the number of active opportunities.
- **Activity log, 25 rows:** 27 queries before, 3 after (21.4 ms to 13.2 ms). The cause was the user of each entry.
- **Analytics page:** 31 queries before, 6 after (311.1 ms to 197.9 ms). Before: one count per status, type and city. The "before" version does not even include the time to first review, which the 6 queries do.

The fix for a list is eager loading for relations and a subquery for counts:

```php
Opportunity::query()
->select(['id', 'company_id', 'title', 'slug', 'status', 'submitted_at', 'published_at'])
->with('company:id,name,verification_status')
->withCount('applications')
->where('status', $status)
```

The fix for the analytics page is one `GROUP BY` query per metric.

A test loads each admin page with 2 rows and again with 12, and fails if the number of queries changes. A new N+1 query makes it fail.

### EXPLAIN: composite indexes

**Index 1: `opportunities (status, submitted_at)`**, for the review queue.

- Before: `type=ref`, key `(status, published_at)`, 518 rows, `Using filesort`, 1.3 ms.
- After: `type=ref`, key `(status, submitted_at)`, 518 rows, no filesort, 0.4 ms.
- Why: rows with the same status are already stored in date order, so MySQL reads the first 20 and stops.

**Index 2: `applications (status, applied_at)`**, for two metrics.

- Applications per stage, before: `type=index`, 45,864 rows, `Using index; Using temporary`, 18.4 ms.
- Applications per stage, after: `type=index`, 45,864 rows, `Using index`, 7.2 ms. It still reads the whole index, but the groups are in order, so there is no temporary table.
- Waiting for a review, before: `type=index`, 45,864 rows, 7.0 ms.
- Waiting for a review, after: `type=ref`, 22,932 rows, `Using index`, 2.1 ms.

**Index 3: `application_status_histories (to_status, application_id, created_at)`**, for the funnel and the first review.

- Funnel, before: `type=ALL`, no key, 115,365 rows, `Using filesort`, 211.8 ms.
- Funnel, after: `type=range`, 115,366 rows, `Using index for group-by (scanning)`, 48.8 ms.
- First review, before: `type=ALL` on the history, 115,365 rows, `Using temporary`, 144.4 ms.
- First review, after: `type=range` on the history, 78,342 rows, `Using index; Using temporary`, 105.5 ms.

The row numbers in `EXPLAIN` are estimates by MySQL, so they differ a little from the real table sizes.

### What the measurements changed

The first version of the funnel query had `WHERE to_status IN (...)` to skip the statuses it does not show. The new index made it slower: 107.8 ms without the index and 187.6 ms with it. MySQL chose a grouped index scan over many ranges. Without the `WHERE`, the query also counts statuses that the funnel does not show, but it runs in 48.8 ms. The plan "with an index" looked better in both cases, and only the timing showed the problem.

### What was not optimized

- Active roles by city still shows `Using temporary; Using filesort`. It takes 3.4 ms on 5,000 opportunities and sorts only a few groups. The table already has six composite indexes to keep up to date, so another index was not worth its cost on every write.
- The time to first review still needs a temporary table, because it takes the earliest decision of each application. If the history grows much larger, the next step is to store `first_reviewed_at` on the application or cache the page for a few minutes.

## 4. Known limits

- An employer can edit an opportunity after it was approved, and the new text is not reviewed again. An admin can still remove it.
- Employers see the decision and the reason in "My opportunities". They get no email about it.
- The figures cover all time. There is no date filter yet.

## 5. How to reproduce

- Tests: `npm run build`, then `php artisan test`.
- Profiling: create an empty MySQL database whose name ends in `_profile`, set `DB_CONNECTION=mysql` and `DB_DATABASE` to it, then run `php scripts/profile-admin-queries.php --fill`. This erases everything in that database, and the script refuses any other name.
