# Walkthrough

One job from start to finish: a new employer registers, an admin approves the company and the offer, a candidate applies, and the employer moves the application forward.

The screenshots come from one scripted browser run on 30 December 2026, on a fresh `php artisan migrate:fresh --seed` with MySQL 8.0 and the queue worker running. All people and companies are synthetic. Red boxes and captions were added to the screenshots.

After the flow, the script opened 38 addresses at two widths, 1280 and 375 pixels, as a guest, a candidate, an employer and an admin. Result of the whole run: no console error or warning, no answer of 400 or above, no failed job and no page wider than the screen. The run had no internet, so requests to the font server and to the style script of Laravel's `/up` page were answered with empty files.

## 1. A new employer registers

**Employer**

![A new employer registers](walkthrough/01-employer-register.png)

## 2. The employer creates a company, which waits for verification

**Employer**

![The employer creates a company, which waits for verification](walkthrough/02-employer-company.png)

## 3. The admin is notified about the new company

**Admin**

![The admin is notified about the new company](walkthrough/03-admin-notification.png)

## 4. The admin verifies the company

**Admin**

![The admin verifies the company](walkthrough/04-admin-verify-company.png)

## 5. The employer sends the opportunity to review

**Employer**

![The employer sends the opportunity to review](walkthrough/05-employer-submit.png)

## 6. The admin finds it in the review queue

**Admin**

![The admin finds it in the review queue](walkthrough/06-admin-review-queue.png)

## 7. Candidate dashboard

**Candidate**

![Candidate dashboard](walkthrough/07-candidate-dashboard.png)

## 8. The candidate searches the opportunities

**Candidate**

![The candidate searches the opportunities](walkthrough/08-candidate-search.png)

## 9. The candidate applies

**Candidate**

![The candidate applies](walkthrough/09-candidate-apply.png)

## 10. The application is sent once

**Candidate**

![The application is sent once](walkthrough/10-candidate-applied.png)

## 11. The employer hears about every step

**Employer**

![The employer hears about every step](walkthrough/11-employer-notifications.png)

## 12. The employer moves the applicant through the pipeline

**Employer**

![The employer moves the applicant through the pipeline](walkthrough/12-employer-applicants.png)

## 13. A verified employer searches candidates

**Employer**

![A verified employer searches candidates](walkthrough/13-employer-candidates.png)

## 14. The candidate is notified of each change

**Candidate**

![The candidate is notified of each change](walkthrough/14-candidate-notifications.png)

## 15. The candidate follows the application

**Candidate**

![The candidate follows the application](walkthrough/15-candidate-applications.png)

## 16. Candidate profile

**Candidate**

![Candidate profile](walkthrough/16-candidate-profile.png)

## 17. Public company page

**Candidate**

![Public company page](walkthrough/17-company-page.png)

## 18. Admin dashboard

**Admin**

![Admin dashboard](walkthrough/18-admin-dashboard.png)

## 19. Hiring analytics

**Admin**

![Hiring analytics](walkthrough/19-admin-analytics.png)

## 20. The admin suspends an account

**Admin**

![The admin suspends an account](walkthrough/20-admin-suspend.png)

## 21. The admin manages the skill list

**Admin**

![The admin manages the skill list](walkthrough/21-admin-skills.png)

## 22. Activity log

**Admin**

![Activity log](walkthrough/22-admin-activity.png)
