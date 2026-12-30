# Security audit and bug fix log

Task PK-FS-W5-02. Line numbers refer to commit `b81806e`, the last fix on the branch `fix/w5-security-audit`.

## 1. How the audit was done

1. List every route and read its middleware, form request, policy and service.
2. Check the eight areas of the brief. For each one, ask: "Does this still hold if someone skips the page and sends the request directly?"
3. For each problem in the code, write a test that fails first, then fix it. Before the fixes, 21 test cases failed. All pass now.
4. Run the full suite, then check the password and session fixes in the running app.

## 2. OWASP audit table

| Area | Verified in | Result | Fix |
| --- | --- | --- | --- |
| Broken access control (IDOR) | `ApplicationPolicy.php:13-65`, `OpportunityPolicy.php:17-80`, `CompanyPolicy.php:27-35`, `EducationRequest.php:10-17` | Policies compare the owner, not only the role. Three gaps: a suspended employer could read their drafts through the public API route, an approved opportunity could be rewritten without a new review, and an employer kept the resume after a withdrawal. | `41f4597`, `401273b`, `b81806e` |
| SQL injection | `OpportunitySearch.php:84-89`, `CandidateSearch.php:90-137`, `AnalyticsService.php:133-138` | Safe. User input is always a bound parameter. Raw SQL contains only fixed text. `%` and `_` are escaped. | None needed |
| XSS | `resources/js` (no `v-html`), `resources/views` (no `{!! !!}`), `StoreCompanyRequest.php:23` | Safe. Vue escapes all text, and a company website must start with http or https, so `javascript:` links are refused. | None needed |
| CSRF and clickjacking | `bootstrap/app.php:21-39`, `config/sanctum.php:41` | CSRF is safe: no route is excluded, a request without a token gets 419, and the API accepts only bearer tokens. But another site could load our pages in a frame. | `fb96c0a` |
| Mass assignment | `User.php:25`, `Company.php:22`, `Opportunity.php:26`, `Application.php:23`, `RegisterRequest.php:27` | Safe. `role`, `status`, `verification_status` and owner IDs are not fillable, and nobody can register as admin. | None needed |
| Sensitive data exposure | `PasswordResetLinkController.php:27-33`, `NewPasswordController.php:57-64`, `CandidateResource.php:21-32`, `routes/web.php` | Candidate search hides email, phone and resume. Three problems: the password forms revealed who has an account, old sessions survived a password change, and the home page showed the Laravel and PHP versions. | `336157a`, `e22867d`, `a8392d0` |
| File upload safety | `StoreApplicationRequest.php:39,60-65`, `ApplicationService.php:200-213`, `ResumeController.php:21-40`, `config/filesystems.php:37` | Safe. Only PDF and DOCX up to 5 MB, the content must match the extension, the stored name is random, the disk is private and every download passes a policy. | None needed |
| Rate limiting | `AppServiceProvider.php:44-60`, `routes/auth.php:18-61`, `routes/web.php:27` | The API and each login account were limited. Registration, password reset and password checks were not, and one address could try one password on many accounts. | `b719170` |

Outside the eight areas, `composer audit` reported three advisories in two packages. Fixed in `0ce7bd9`.

## 3. Bug fix log

These defects come from this audit. The pull requests have no mentor comments on GitHub yet, so none is listed as mentor feedback.

### 1. Password forms revealed who has an account

- **Problem:** "Forgot password" answered differently for a known and an unknown email. So did the reset form.
- **Root cause:** the controllers showed the exact result of Laravel's password broker.
- **Fix:** `336157a`. The first form always gives the same message, and every failed reset gives the same error.
- **Regression test:** `PasswordResetTest::test_the_forms_do_not_reveal_which_emails_have_an_account`

### 2. Old sessions survived a password change

- **Problem:** someone signed in on another device stayed signed in after the owner changed the password.
- **Root cause:** the code revoked API tokens, but nothing compared browser sessions with the new password.
- **Fix:** `e22867d` turns on Laravel's `AuthenticateSession` middleware. The device that made the change stays signed in.
- **Regression tests:** `SessionSecurityTest`, two tests. Also checked with two real sessions: the second one was sent to the login page.

### 3. Password guessing was not limited everywhere

- **Problem:** one address could try the same password on many accounts. An open session could also be used to guess the current password without limit.
- **Root cause:** the login limit counted by account and address together, and the other forms had no limit.
- **Fix:** `b719170`. 30 logins per minute per address, 10 for the guest forms, and 6 per user for forms that check the current password.
- **Trade-off:** people who share one address, such as a school, share the first two limits.
- **Regression tests:** `RateLimitTest`, seven cases that expect 429.

### 4. A suspended employer could read drafts through the API

- **Problem:** a suspended account with an old token still got its draft opportunities.
- **Root cause:** `GET /api/v1/opportunities/{id}` is public, so it does not run the middleware that blocks suspended accounts. The controller read the token itself and forgot this check.
- **Fix:** `41f4597`. A suspended account is treated as a guest.
- **Regression test:** `Api/V1/OpportunityTest::test_a_suspended_employer_cannot_read_their_drafts`

### 5. Missing security headers

- **Problem:** another site could show our pages in a frame and trick a user into clicking.
- **Root cause:** Laravel does not send these headers by default, and we never added them.
- **Fix:** `fb96c0a` adds a middleware for every response, including errors.
- **Regression tests:** `SecurityHeadersTest`, four cases.

### 6. The home page revealed software versions

- **Problem:** any visitor could read the exact Laravel and PHP versions, which helps to find known attacks.
- **Root cause:** the welcome page of the starter kit was never cleaned.
- **Fix:** `a8392d0`
- **Regression test:** `ExampleTest::test_the_home_page_does_not_reveal_software_versions`

### 7. Packages with known vulnerabilities

- **Problem:** `egulias/email-validator` had two high severity advisories, and `league/commonmark` had one medium.
- **Root cause:** the advisories were published on 28 December 2026, after the versions were locked.
- **Fix:** `0ce7bd9` updates both. `composer audit` and `npm audit` now report nothing.
- **Check:** no PHPUnit test fits here. `composer audit` is the check to repeat before each release.

### 8. An approved opportunity could be rewritten without a review

- **Problem:** an employer could get a normal text approved and then replace it. They could also change it while an admin was reading it, so the admin approved a text nobody had read.
- **Root cause:** the update only checked who owns the opportunity, not its status, and the approval did not say which version was read.
- **Fix:** `401273b`. A changed opportunity goes offline and back to review. The admin page sends the submission date it showed, and an older date is refused. A closed opportunity can no longer be edited.
- **Trade-off:** even a small correction takes the opportunity offline until it is approved. Candidates can withdraw from their dashboard during that time.
- **Regression tests:** four in `Admin/ModerationTest`, for example `test_an_admin_cannot_approve_a_text_that_changed_after_they_opened_it`, and one in `DashboardTest`

### 9. An employer kept the resume after a withdrawal

- **Problem:** after a candidate withdrew, the employer could still download the resume and read the email and phone number.
- **Root cause:** the download rule reused the general "can view" rule and ignored the application status.
- **Fix:** `b81806e`. The employer gets 403 on the resume, and the contact details are hidden. The candidate and admins keep access.
- **Regression test:** `ResumeDownloadTest::test_the_employer_loses_the_resume_and_contact_details_after_a_withdrawal`

## 4. Known risks, not fixed

- After a withdrawal the employer still sees the cover letter, which may contain contact details.
- API clients can approve without sending the submission date, so the version check is optional there.
- Changing the account email does not ask for the current password.
- Registration still says when an email is already used. It is now limited to 10 tries per minute.
- The content security policy does not limit scripts yet, because the inline scripts of Ziggy and Inertia need a nonce first.
- Resumes are not scanned for viruses.
- Production needs `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`.

## 5. Test result

`php artisan test` on SQLite: 261 passed, 1 skipped (it needs MySQL). Before this task: 240 passed, 1 skipped.
