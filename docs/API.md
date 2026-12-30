# API v1

JSON API for accounts, opportunities and applications. It uses the same services, policies and validation as the website.

- **Base address:** `http://localhost:8000/api/v1`
- **Login:** send `Authorization: Bearer <token>`. `register` and `login` return the token in `meta.token`. It lasts 24 hours (`SANCTUM_TOKEN_EXPIRATION`, in minutes).
- **Format:** answers are JSON, even without an `Accept` header. Dates are ISO 8601 in UTC.
- **Ready-made requests:** [the Postman collection](postman/placement-job-portal-api.postman_collection.json) covers these endpoints with 39 requests and 135 checks. The [README](../README.md#postman) explains how to run it.

## Endpoints

| Method | Path | Who | Success |
| --- | --- | --- | --- |
| POST | `/register` | Anyone | 201, account and token |
| POST | `/login` | Anyone | 200, account and token |
| GET | `/me` | Signed in | 200 |
| POST | `/logout` | Signed in | 204, the token stops working |
| GET | `/opportunities` | Anyone | 200, list |
| GET | `/opportunities/{id}` | Anyone if public; its employer and admins otherwise | 200 |
| POST | `/opportunities` | Employer with a company | 201, draft |
| PUT | `/opportunities/{id}` | Its employer | 200. An online offer goes back to review |
| PATCH | `/opportunities/{id}/submit` | Its employer, verified company | 200, `pending_review` |
| POST | `/opportunities/{id}/apply` | Candidate with a profile | 201 |
| PATCH | `/applications/{id}/status` | The employer who received it | 200 |
| GET | `/applications/{id}/resume` | The candidate, that employer, admins | 200, file. Refused to the employer after a withdrawal |
| PATCH | `/admin/opportunities/{id}/approve` | Admin | 200, `published` |
| PATCH | `/admin/opportunities/{id}/reject` | Admin | 200, `rejected` |

Everything except `me`, `logout` and the public pages also needs a confirmed email.

## Request fields

| Request | Fields |
| --- | --- |
| `POST /register` | `name`, `email`, `password`, `password_confirmation`, `role` (`candidate` or `employer`) |
| `POST /login` | `email`, `password` |
| `GET /opportunities` | Optional `q`, `work_mode`, `type`, `city`, `page`. Unknown values are ignored |
| `POST` or `PUT /opportunities` | `title`, `description`, `type`, `work_mode`, `min_years_experience`; `city` unless remote; optional `salary_min`, `salary_max`, `deadline_at`, `skills` as `[{"id": 1, "is_required": true}]`; `currency` (such as `PKR`) with a salary |
| `POST /opportunities/{id}/apply` | `cover_letter` (5,000 characters at most), optional `resume` (PDF or DOCX, 5 MB at most, sent as `multipart/form-data`) |
| `PATCH /applications/{id}/status` | `status`, optional `note` (never shown to the candidate) |
| `PATCH /admin/opportunities/{id}/approve` | Optional `submitted_at`, the version you read. Refused with 409 if the text changed since |
| `PATCH /admin/opportunities/{id}/reject` | `reason` |

An application moves one step at a time: `submitted`, `under_review`, `shortlisted`, `interview`, `offered`, `hired`. It can be `rejected` from any step before `hired`.

## Answers

One record is in `data`. A list has 15 records per page:

```json
{
  "data": [{ "id": 1, "title": "Sample role", "status": "published" }],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "per_page": 15, "total": 68 }
}
```

An error has a `message`. A 422 also lists the fields:

```json
{ "message": "Write a short cover letter.", "errors": { "cover_letter": ["Write a short cover letter."] } }
```

| Status | Meaning |
| --- | --- |
| 401 | No valid token |
| 403 | Wrong role, someone else's record, an unconfirmed email or a suspended account |
| 404 | No such record |
| 409 | The record changed or already exists, such as a second application |
| 422 | Invalid input, a wrong password, or a status that is not the next step |
| 429 | Too many requests: 5 sign-ins a minute for one email, 30 for one address, 60 other requests |

## Example

```bash
curl -X POST http://localhost:8000/api/v1/login -d email=candidate@example.com -d password=password
curl "http://localhost:8000/api/v1/opportunities?q=laravel&work_mode=remote"
curl http://localhost:8000/api/v1/me -H "Authorization: Bearer <token>"
```

In Windows PowerShell, write `curl.exe` instead of `curl`.

## Website only

Withdrawing, the list of my applications, company verification, removing an offer, candidate search, notifications, users, skills, analytics and the activity log have no API endpoint.
