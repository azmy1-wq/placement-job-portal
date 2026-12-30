# Job Portal: operations manual and deployment runbook

Task PK-FS-W5-03. Based on the branch `fix/w5-security-audit`.

**Status:** the portal is not deployed and no host is chosen. The steps were rehearsed on a test server (Ubuntu 24.04, PHP 8.3, MySQL 8.0, Nginx, Supervisor, self-signed certificate). Section 5 lists what was tested. Domains, paths and passwords below are examples.

## 1. Server layout

The server needs PHP 8.3+ (FPM and CLI), MySQL 8.0.16+, Nginx, Supervisor, Composer 2 and Node 22.12+.

| Path | Content |
| --- | --- |
| `/srv/portal/releases/<name>` | One folder per release |
| `/srv/portal/current` | Link to the live release |
| `/srv/portal/shared/.env` | Settings, linked into each release |
| `/srv/portal/shared/storage` | Resumes and logs, linked into each release |
| `/srv/portal/backups` | Local copy of the backups |

Keeping the old release on disk makes a code rollback fast: only the link changes.

## 2. Environment and config matrix

Production values live only in `shared/.env`: owner is the deploy user, group is `www-data`, mode is `640`. Never commit this file. After any change, run `php artisan config:cache`, reload PHP-FPM and run `php artisan queue:restart`.

### Application

| Key | Local | Production example | Note |
| --- | --- | --- | --- |
| `APP_NAME` | Placement Job Portal | Placement Job Portal | Also used in the cookie and cache names |
| `APP_ENV` | local | production | Blocks the sample data |
| `APP_KEY` | generated | generated once on the server | Secret. A new key signs everyone out |
| `APP_DEBUG` | true | false | `true` shows code and settings to visitors |
| `APP_URL` | http://localhost:8000 | https://portal.example.com | Used for links in queued emails |
| `VITE_APP_NAME` | `${APP_NAME}` | `${APP_NAME}` | Read by `npm run build`, so set it before the build |

### Database, session and cache

| Key | Local | Production example | Note |
| --- | --- | --- | --- |
| `DB_CONNECTION` | mysql | mysql | |
| `DB_HOST` | 127.0.0.1 | 127.0.0.1 | Or the private address of the database |
| `DB_PORT` | 3306 | 3306 | Never open it to the internet |
| `DB_DATABASE` | placement_job_portal | portal_prod | |
| `DB_USERNAME` | portal_user | portal_app | Never `root` |
| `DB_PASSWORD` | your own | `<from the password manager>` | Secret |
| `SESSION_DRIVER` | database | database | |
| `SESSION_LIFETIME` | 120 | 120 | Minutes |
| `SESSION_SECURE_COOKIE` | not set | true | Cookie sent over HTTPS only. Missing from `.env.example` |
| `CACHE_STORE` | database | database | Also stores the rate limits |

### Queue, mail, files and Sanctum

| Key | Local | Production example | Note |
| --- | --- | --- | --- |
| `QUEUE_CONNECTION` | database | database | Needs a running worker |
| `DB_QUEUE_RETRY_AFTER` | 90 (default) | 90 | Must stay above the worker timeout (60) |
| `MAIL_MAILER` | log | smtp | `log` sends nothing |
| `MAIL_SCHEME` | null | null | `null` for port 587, `smtps` for port 465 |
| `MAIL_HOST` | 127.0.0.1 | smtp.example.com | |
| `MAIL_PORT` | 2525 | 587 | |
| `MAIL_USERNAME` | null | portal-mailer | |
| `MAIL_PASSWORD` | null | `<from the password manager>` | Secret |
| `MAIL_FROM_ADDRESS` | hello@example.com | no-reply@example.com | The domain needs SPF and DKIM |
| `MAIL_FROM_NAME` | `${APP_NAME}` | `${APP_NAME}` | |
| `FILESYSTEM_DISK` | local | local | Private folder for resumes |
| `SANCTUM_TOKEN_EXPIRATION` | 1440 (default) | 1440 | API tokens last 24 hours |
| `SANCTUM_STATEFUL_DOMAINS` | not needed | not needed | The API accepts only bearer tokens, not cookies |

### Logs

| Key | Local | Production example | Note |
| --- | --- | --- | --- |
| `LOG_CHANNEL` | stack | stack | |
| `LOG_STACK` | single | daily,slack | Use `daily` alone if there is no Slack webhook |
| `LOG_LEVEL` | debug | error | Slack uses the same level |
| `LOG_DAILY_DAYS` | 14 (default) | 14 | Older files are deleted |
| `LOG_SLACK_WEBHOOK_URL` | not set | `<webhook URL>` | Secret |

Redis, Memcached and AWS keys in `.env.example` are not used with these drivers.

## 3. Deployment checklist

### Before the first launch

These points block a launch. The first two were found during the rehearsal.

- **No skills:** the skill list is empty in production. `SkillSeeder` uses Faker, which `composer install --no-dev` removes. Load the list another way, for example with a migration.
- **No admin:** nobody can register as admin, and the sample accounts are blocked in production. Create the first admin on the server with `php artisan tinker`, and type the password there, not in a script.
- **Load balancer:** the app does not trust a proxy yet. If HTTPS ends at a load balancer, set `trustProxies` in `bootstrap/app.php` first. Otherwise Laravel sees HTTP, and all visitors share one rate limit.

### A. Check the release

- [ ] The pull request is reviewed and merged, and the tests pass.
- [ ] `composer audit` and `npm audit` report nothing.
- [ ] Each new migration was read: does it delete or rename something the old code needs?
- [ ] The name of the current release is written down for a rollback.

### B. Prepare the new release (users see no change)

Unpack the code in `/srv/portal/releases/<name>` and work from that folder. Before continuing, replace its `storage` folder with a link to `shared/storage`, and link `.env` to `shared/.env`. For the very first release, copy `storage` to `shared` first.

```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts
npm run build
```

Composer must run before the build, because the frontend imports Ziggy from `vendor`. On the first deployment only, run `php artisan key:generate --force`.

### C. Back up, migrate and switch

```bash
/usr/local/bin/portal-backup
php artisan down --retry=60
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
ln -sfn /srv/portal/releases/<name> /srv/portal/current.new
mv -Tf /srv/portal/current.new /srv/portal/current
sudo systemctl reload php8.3-fpm
php artisan queue:restart
php artisan up
```

Run these one by one and stop at the first error. Skip `down` only if the migrations work with the old code. `www-data` must be able to write to `storage` and `bootstrap/cache`.

### D. Queue worker

Without a worker, no notification is sent. File `/etc/supervisor/conf.d/portal-worker.conf`:

```ini
[program:portal-worker]
command=php /srv/portal/current/artisan queue:work --sleep=3 --tries=3 --timeout=60 --max-time=3600
user=www-data
autostart=true
autorestart=true
startretries=100
stopasgroup=true
killasgroup=true
stopwaitsecs=70
redirect_stderr=true
stdout_logfile=/srv/portal/shared/storage/logs/worker.log
```

Load it with `sudo supervisorctl reread`, then `sudo supervisorctl update`.

`startretries` matters. With the default (3), a database outage of about 20 seconds left the worker stopped for good. With 100, it came back alone.

**Cron fallback**, if the host has no Supervisor. `flock` prevents two workers at once:

```cron
* * * * * flock -n /tmp/portal-queue.lock php /srv/portal/current/artisan queue:work --stop-when-empty --max-time=50 --tries=3
```

The app has no scheduled tasks, so `schedule:run` is not needed. These cleanups go in cron directly:

```cron
10 3 * * * php /srv/portal/current/artisan sanctum:prune-expired --hours=24
15 3 * * * php /srv/portal/current/artisan auth:clear-resets
20 3 * * * php /srv/portal/current/artisan queue:prune-failed --hours=720
```

### E. HTTPS

- [ ] The certificate comes from Let's Encrypt, and `certbot renew --dry-run` passes.
- [ ] Port 80 only redirects to HTTPS.
- [ ] The Nginx root is `/srv/portal/current/public`, never the project folder.
- [ ] `fastcgi_param` uses `$realpath_root`, so PHP follows the link to the new release.
- [ ] `client_max_body_size` is 8M, `upload_max_filesize` is 6M and `post_max_size` is 8M, for 5 MB resumes.
- [ ] Ports 3306 and 9000 are closed from outside.

The app sends HSTS for one year on HTTPS, so browsers will refuse HTTP after the first visit.

### F. Backups and their verification

File `/usr/local/bin/portal-backup`, run every night by cron and before each deployment:

```bash
#!/usr/bin/env bash
set -euo pipefail
umask 077
cd /srv/portal/backups
now=$(date +%F-%H%M%S)
mysqldump --defaults-extra-file=/etc/portal/backup.cnf --single-transaction --no-tablespaces portal_prod | gzip > "db-$now.sql.gz"
tar -czf "resumes-$now.tar.gz" -C /srv/portal/shared/storage/app private
gzip -t "db-$now.sql.gz" "resumes-$now.tar.gz"
zcat "db-$now.sql.gz" | tail -n 1 | grep -q "Dump completed"
find . -name "*.gz" -mtime +14 -delete
```

- The database password is in `backup.cnf` (mode `600`), so it never shows in the process list.
- The script stops with an error if the dump is incomplete. Cron must alert someone when it fails.
- Copy each backup to another machine, encrypted, because it contains personal data.
- **Weekly restore check:** load the newest dump into an empty database `portal_restore`, then compare the number of tables, users and applications with production. A backup that was never restored is not verified.

### G. Check after the release

- [ ] `/up` and `/opportunities` answer 200.
- [ ] The login works, and an admin can open the dashboard.
- [ ] `php artisan about` shows production, debug off and everything cached.
- [ ] `php artisan migrate:status` shows nothing pending.
- [ ] `supervisorctl status` shows the worker as RUNNING, and `php artisan queue:failed` is empty.
- [ ] A test email arrives.
- [ ] Watch the errors for 30 minutes.

## 4. Monitoring and rollback

### Health checks

| Check | How often | Alert when |
| --- | --- | --- |
| `GET /up` | 1 minute | Not 200 twice: PHP or the app is down |
| `GET /opportunities` | 1 minute | Not 200 twice: the database may be down |
| `php artisan queue:failed` | 15 minutes | A new failed job appears |
| Rows in `jobs` | 5 minutes | Above 100, or one waits more than 10 minutes |
| Disk space | 5 minutes | Above 80% |
| Certificate | Daily | Fewer than 14 days left |
| Last backup | Daily | Older than 26 hours |

`/up` is not enough alone. In the rehearsal it still answered 200 with the database stopped, while the login page answered 500. It also answers 200 in maintenance mode.

### Logs and alerts

- Laravel writes one file per day in `shared/storage/logs` and deletes files after 14 days.
- Supervisor rotates `worker.log` at 50 MB by default. Ubuntu's `logrotate` handles the Nginx logs.
- With `LOG_STACK=daily,slack`, each error also goes to Slack. An error text can contain personal data, so keep that channel private.
- An uptime service outside the server must call the two URLs, because a server that is down cannot send its own alert.

### When to roll back

Roll back if login, applications or the dashboards are broken, or if errors keep coming, and no fix is ready within 10 minutes. Fix small display problems with a normal release.

### Case 1: the release is bad, the database is fine

This is the usual case. Leave the new columns in place if the old code ignores them.

1. Point the link back to the old release:

```bash
ln -sfn /srv/portal/releases/<previous> /srv/portal/current.new
mv -Tf /srv/portal/current.new /srv/portal/current
sudo systemctl reload php8.3-fpm
cd /srv/portal/current
php artisan config:cache
php artisan queue:restart
php artisan up
```

2. Run the checks in 3G.

### Case 2: a migration failed

MySQL cannot undo table changes inside a migration. The migration stays "Pending", but its first changes may already exist, so running it again fails with "Duplicate column".

1. Stay in maintenance mode and do not switch the link.
2. Read the error and run `php artisan migrate:status`.
3. Compare the tables with the migration file to find what was already applied.
4. Remove only those changes by hand. If they changed or deleted data, go to case 3.
5. Run `php artisan up`. The old release is still live.
6. Fix the migration, test it on a copy of the database and deploy again.

### Case 3: data is lost or damaged

Restoring loses everything written since the backup, so the person responsible for the portal must agree first.

1. Run `php artisan down` and stop the worker with `sudo supervisorctl stop portal-worker`.
2. Dump the damaged database too, in case something can be saved from it.
3. Create a new empty database and restore the backup into it. Do not restore over the old one, because tables added since would remain.
4. Check the number of users and applications.
5. Set `DB_DATABASE` to the new database, then follow case 1.
6. Restore the resumes if files are missing, and start the worker again.

### Why not `migrate:rollback` by default

It deletes data. Rolling back the API token table signs out every API client, and rolling back the opportunity review turns pending and rejected offers into drafts and deletes the review notes. Use it only right after a deployment, after reading the `down()` method.

### After an incident

Write down the time, the effect, the cause, the fix and the test that will stop it from happening again.

## 5. What was tested

| Step | Result |
| --- | --- |
| Install without dev packages, build, 16 migrations, all caches | Passed |
| HTTP to HTTPS redirect, secure cookie, HSTS | Passed |
| Queued notification through Supervisor | Processed |
| Switch between two releases by link, both ways | Pages answered 200 |
| Database backup and restore | Same number of tables, users, skills and migrations |
| Migration that fails halfway | One column was left behind, removed by hand, site stayed up |
| Database stopped | `/up` 200, login 500, worker needs `startretries` |

**Not tested:** a real domain and certificate, real SMTP, the Slack alert, the off-site copy, and a restore with real traffic or large data.
