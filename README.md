# Placement Job Portal

A job and application tracker portal, built with Laravel, Vue 3, Inertia and Tailwind CSS. Candidates find roles and follow their applications, employers manage offers and applicants, and admins keep the site trustworthy.

This is an internship project. It uses fake sample data only. Never commit real passwords, API keys or personal data.

| Read | For |
| --- | --- |
| [Walkthrough](docs/WALKTHROUGH.md) | Annotated screenshots of the candidate, employer and admin flows |
| [API](docs/API.md) | Endpoints, fields and status codes, with a Postman collection |
| [Database](docs/DATABASE.md) | Tables, constraints, indexes and sample data |
| [Architecture](docs/ARCHITECTURE.md) | The design, and what changed since |
| [Security audit](docs/SECURITY_AUDIT.md) | Checks, fixes and known risks |
| [Runbook](docs/RUNBOOK.md) | Deployment, monitoring and rollback |

## Modules

| # | Module | Candidate | Employer | Admin |
| --- | --- | --- | --- | --- |
| 1 | Accounts and roles | Register, confirm the email, sign in | Same | Suspend, reactivate |
| 2 | Candidate profile | Profile, education, experience, skills | See the people who applied | Read a profile |
| 3 | Companies | Read a verified company's page | Create and edit a company | Verify, reject, take back |
| 4 | Opportunities | Read the details and deadline | Draft, submit, edit, close | Approve, reject, remove |
| 5 | Skills | Add skills with a level | Required and optional skills | Add, rename, delete |
| 6 | Opportunity search | Keyword, city, type, work mode | Filter own offers by status | List by status |
| 7 | Applications | Apply once with a private resume, withdraw | List applicants, download resumes | Read-only |
| 8 | Application tracking | Status and timeline | Move one step at a time | Read the history |
| 9 | Candidate search | Opt in, off by default | Search, once verified | Search users |
| 10 | Notifications | Status changes | Applications and decisions | Companies to verify |
| 11 | Dashboards | Applications by stage | Offers and applicants | Queues and hiring analytics |
| 12 | Activity log | | | Filter by action, person and date |

The internship brief asks for 12 modules without naming them. This list was derived from its requirements.

## Stack

| Part     | Used here                                   |
| -------- | ------------------------------------------- |
| Backend  | Laravel 13, PHP 8.3 or newer                |
| Frontend | Vue 3, Inertia 2, Tailwind CSS 3, Vite 8    |
| Auth     | Laravel Breeze                              |
| Database | MySQL 8.0.16+ (tests use in-memory SQLite)  |

## Requirements

- PHP 8.3+ with the `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `xml` and `zip` extensions
- Composer 2
- Node 22.12+ and npm
- MySQL 8

**Windows:** use [Laragon](https://laragon.org) or [Laravel Herd](https://herd.laravel.com/windows), or install PHP, Composer, Node and [MySQL](https://dev.mysql.com/downloads/mysql/) separately. If you installed PHP from the zip file, run `php --ini` to find `php.ini` and remove the leading `;` from the `extension=` lines for the extensions above. `xml` is built in and has no line of its own.

**macOS:** [Laravel Herd](https://herd.laravel.com).

**Fedora:** Herd is not available for Linux yet, so use the system packages:

```bash
sudo dnf install php-cli php-mbstring php-xml php-mysqlnd php-pdo composer nodejs npm mysql-server
sudo systemctl enable --now mysqld
```

Check your versions before continuing:

```bash
php -v
php -m
composer -V
node -v
npm -v
mysql --version
```

`php -m` lists the enabled PHP extensions.

## Setup

1. Clone the repository and install dependencies:

   ```bash
   git clone https://github.com/azmy1-wq/placement-job-portal.git
   cd placement-job-portal
   composer install
   npm install
   ```

2. Create a database and a local user. Open a MySQL shell as an administrator (`sudo mysql` on Linux, `mysql -u root -p` elsewhere, or the MySQL Command Line Client from the Windows Start menu) and run this with a password of your own:

   ```sql
   CREATE DATABASE placement_job_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'portal_user'@'localhost' IDENTIFIED BY 'choose-a-local-password';
   GRANT ALL PRIVILEGES ON placement_job_portal.* TO 'portal_user'@'localhost';
   ```

3. Create your environment file and application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Then set `DB_PASSWORD` in `.env` to the password you chose. `.env` is ignored by Git and must stay that way.

4. Create the tables, add the sample data and build the frontend:

   ```bash
   php artisan migrate:fresh --seed
   npm run build
   ```

## Run

Use three terminals:

```bash
php artisan serve
```

```bash
npm run dev
```

```bash
php artisan queue:work
```

The last one sends the notifications. Without it they wait in the `jobs` table. Restart it after changing PHP code.

Open <http://localhost:8000>. These sample accounts all use the password `password`. They are for local use only.

| Account                  | Role                                                |
| ------------------------ | --------------------------------------------------- |
| `candidate@example.com`  | Candidate                                           |
| `employer@example.com`   | Employer A                                          |
| `employer-b@example.com` | Employer B, to check that A cannot edit B's offers  |
| `admin@example.com`      | Admin                                               |

New opportunities go online only after an admin approves them, under Moderation.

For an account outside the sample data, `php artisan portal:create-admin you@example.com "Your Name"` creates an admin and asks for a password.

New accounts must confirm their email. No email is sent locally: this link and the notifications are written to `storage/logs/laravel.log`.

Resumes can be up to 5 MB, but PHP accepts only 2 MB by default. Run `php --ini` to find your `php.ini`, set `upload_max_filesize = 6M` and `post_max_size = 8M`, then restart `php artisan serve`. Until then the form shows the 2 MB limit.

## Test

```bash
npm run build
php artisan test
```

The tests use SQLite, so they run without a database server. SQLite skips the `CHECK` constraints and the full-text index of the candidate search. To run them on MySQL, create a second, empty database that `portal_user` can access, because the tests erase it. Then set these variables first, in PowerShell:

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_DATABASE = "placement_job_portal_test"
php artisan test
```

GitHub Actions runs the style check, the build and the tests on SQLite and MySQL for each pull request.

## API

A small JSON API lives under `/api/v1` and uses the same rules as the website. `POST /api/v1/login` returns a bearer token that lasts 24 hours (`SANCTUM_TOKEN_EXPIRATION`, in minutes).

[docs/API.md](docs/API.md) lists the endpoints, fields and status codes.

### Postman

`docs/postman/placement-job-portal-api.postman_collection.json` checks the API from the outside. With the sample data loaded and `php artisan serve` running:

```bash
npx newman run docs/postman/placement-job-portal-api.postman_collection.json --working-dir docs/postman
```

In the Postman app, import the collection, set the working directory to `docs/postman` in Settings, then use Run collection. Run the folders in order, because each one uses what the one before created. More than three runs in a minute reach the request limit (429). The last result is in `docs/postman/newman-summary.txt`.

`docs/postman/files` holds the test uploads. `shell.php` and `page.html` are harmless and exist to be refused.

## Query profiling

`scripts/profile-admin-queries.php` measures the admin pages on MySQL. The results are in [docs/ADMIN_AND_PERFORMANCE.md](docs/ADMIN_AND_PERFORMANCE.md). It needs an empty database of its own whose name ends in `_profile`, because `--fill` erases it:

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_DATABASE = "placement_job_portal_profile"
php scripts/profile-admin-queries.php --fill
```

## Deployment

[docs/RUNBOOK.md](docs/RUNBOOK.md) covers the production settings, the release steps, backups, monitoring and rollback. The portal is not deployed yet.

## Known limits

- The portal is not hosted anywhere, so real email delivery and a real certificate are untested.
- Resumes are not scanned for viruses. See the [security audit](docs/SECURITY_AUDIT.md#4-known-risks-not-fixed) for the other risks.
- Suspending an employer does not take their offers offline. Remove them under Moderation.
- The web font comes from fonts.bunny.net, so a page needs the internet to show it.

## Branches

- `main` holds stable code.
- `develop` is where finished work is merged.
- Feature branches such as `feat/w1-project-bootstrap` start from `develop` and return to it through a pull request.
