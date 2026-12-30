# Placement Job Portal

A job and application tracker portal, built with Laravel, Vue 3, Inertia and Tailwind CSS.

This is an internship project. It uses fake sample data only. Never commit real passwords, API keys or personal data.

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

## API

A small JSON API lives under `/api/v1` and uses the same rules as the website. `POST /api/v1/login` returns a bearer token that lasts 24 hours (`SANCTUM_TOKEN_EXPIRATION`, in minutes). List the endpoints with `php artisan route:list --path=api/v1`.

| Status | Meaning                                                                   |
| ------ | ------------------------------------------------------------------------- |
| 401    | No valid token                                                            |
| 403    | Wrong role, someone else's record, or an unconfirmed or suspended account |
| 409    | The record changed or already exists, such as a second application        |
| 422    | Invalid input, or a status that is not the next step                      |
| 429    | Too many requests: 5 logins a minute for one email, 60 other requests     |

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

## Branches

- `main` holds stable code.
- `develop` is where finished work is merged.
- Feature branches such as `feat/w1-project-bootstrap` start from `develop` and return to it through a pull request.
