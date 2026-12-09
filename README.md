# RYADA

Multi-tenant SaaS for managing sports clubs and academies.

> **Status:** under active development. See the [roadmap](../../issues) (milestones M1 to M7) for progress.
> **v1.0** is multi-sport club management with player subscriptions. **v2.0** adds the karate module (belts, weight classes) and tournaments.

## What it does

- **Clubs (tenants):** each club offers one or more sports and manages its own players, staff, training groups and attendance, membership plans, player subscriptions, and payments.
- **Platform admin:** the platform owner manages clubs, SaaS plans, the sports catalog, and subscriptions from a Filament panel, and can browse an audit log of sensitive operations.
- **Notifications and scheduled tasks:** in-app reminders for expiring and unpaid subscriptions and for the club's SaaS plan, sent by daily scheduled jobs.
- **Bilingual:** Arabic and English across API messages and notifications.
- **Planned for v2.0:** tournaments (registration rules, kumite bracket generation, kata scoring, results, certificates, live scoreboard) and the karate-specific rules.

## Tech stack

Laravel 13 (PHP 8.4), MySQL, REST API (`/api/v1`), Sanctum, Pest, Pint, Larastan, Filament (admin), Redis (cache, queue, rate limiting) with Horizon. Reverb arrives with the live scoreboard in v2.0.

## Architecture

```mermaid
flowchart LR
    Client["Club client<br/>(mobile / web)"] -->|"/api/v1 + Sanctum"| API
    SuperAdmin["Super-admin"] --> Filament["Filament panel<br/>(separate guard)"]

    subgraph App["Laravel application"]
        API["HTTP layer<br/>Middleware, Controllers,<br/>Form Requests, API Resources"]
        Domain["Domain layer<br/>Actions, DTOs, Policies,<br/>Models, Enums"]
        Worker["Queue worker and scheduler<br/>(tenant-aware jobs)"]
        API --> Domain
        Filament --> Domain
        Worker --> Domain
    end

    Domain --> DB[("MySQL<br/>single DB, club_id scoped")]
    Domain --> Redis[("Redis<br/>cache, queue, rate limits")]
```

Request flow on the club API: `SetLocale`, then the rate limiter and, on club routes, `auth:sanctum`, the tenant middleware and the subscription middleware run first. Then a thin Controller validates with a Form Request, builds a DTO, calls an Action, and returns an API Resource. Authorization is handled by Policies.

## Project structure

```text
app/
  Domain/
    <Domain>/            # Club, Player, Sport, Membership, Training,
      Actions/           # PlayerSubscription, Payment, Notification, ...
      DTOs/              # (Tournament stays empty until v2.0)
      Enums/
      Models/
      Policies/
    Shared/              # cross-domain pieces (e.g. BelongsToClub)
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
docs/adr/                # architecture decision records
```

Conventions:

- Business logic lives in Action classes that take DTOs; multi-step operations use `DB::transaction`.
- Controllers stay thin. The domain layer never depends on `App\Http` (enforced by an architecture test).
- Every user-facing string is a translation key present in both `en` and `ar`.
- Every issue is a branch + pull request with Conventional Commits (`feat(player): ...`).
- Every club-scoped route goes inside the `tenant` middleware group, after `auth:sanctum`, and inside its nested `subscription` group. `tenant` sets the current club and the permissions team from the authenticated user; `subscription` rejects suspended and expired clubs. `RouteTenancyTest` fails otherwise.

## Multi-sport model

A club offers one or more sports from a global catalog managed by the platform admin, and a player can be enrolled in several of the club's sports. Membership plans and training groups belong to one sport; a player subscription takes its sport from its plan and snapshots the price, currency and duration. The SaaS plan limits stay per club and count a player once, however many sports the player is in. Sport-specific rules (belts, weight classes) will live in separate per-sport domains in v2.0. See [ADR-007](docs/adr/007-multi-sport.md).

## Roles & permissions

RBAC uses `spatie/laravel-permission` in Teams mode, with the club as the team. Each club has its own `owner`, `coach`, `staff` and `referee` roles, created at registration by `SyncClubRolesAction`. Policies check both the club and the permission. See [ADR-004](docs/adr/004-roles-and-permissions.md).

- Authorize against the model (`$this->authorize('update', $club)`), never against a bare permission string such as `can('club.update')`, because that skips the club check.
- Token abilities (`read` / `write`) only cap what a token can do. Real permissions come from roles and policies.

## API conventions

All routes live under `/api/vN/` (see `routes/api/v1.php`). Successful responses are wrapped in `data`. Every error is `{"code": "...", "message": "..."}` (plus `errors` on 422); branch on `code`. Public endpoints that can be abused have their own rate limiter. See [ADR-005](docs/adr/005-api-conventions.md).

## Localization

The API speaks Arabic and English. See [ADR-003](docs/adr/003-localization.md).

- Locale is resolved from the `Accept-Language` header, then `users.locale`, then the default (`en`). Clients should always send the user's chosen language in `Accept-Language`.
- Errors have a stable `code` and a translated `message`. Branch on `code`, not `message`.
- Rule: never hardcode user-facing strings. Add the key to both `lang/en` and `lang/ar`; CI checks that they match.

## Caching, queues and Redis

Redis serves the cache, the queue and the rate limiter. Design and reasons: [ADR-009](docs/adr/009-caching-and-queues.md).

**Rules for contributors**
- Club-specific cache data goes through `TenantCache` only (keys are `club:{id}:{name}`); never build a key by hand.
- Clear a cache entry from a model observer that runs after commit, not inside the transaction.
- Cache plain arrays, never Eloquent models.
- A queued job that works on a club's data extends `TenantQueuedJob` and takes `clubId` plus plain ids, never a tenant-owned model. `QueueRulesTest` fails otherwise.
- Tests use the `array` cache and the `sync` queue; they never need Redis.

**Local setup (Windows)**
```
docker run -d --name ryada-redis -p 6379:6379 redis:7
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
```

**.env**:
```
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
CACHE_STORE=redis
QUEUE_CONNECTION=redis
CACHE_PREFIX=ryada-local-cache-
REDIS_PREFIX=ryada-local-
HORIZON_PREFIX=ryada-local-horizon:
```
Run a worker in a second terminal with `php artisan queue:work redis --tries=3`. After changing code, run `php artisan queue:restart`. Horizon needs Linux (`pcntl`), so it runs as the `horizon` service in the Docker stack; its dashboard is `/horizon`, for the super-admin only. See [Running with Docker](#running-with-docker).

## Audit log

Sensitive operations are recorded with `spatie/laravel-activitylog` and browsable (read-only) in the admin panel under **Audit log**, with filters by event and club. See [ADR-006](docs/adr/006-audit-log.md).

- Record an event from an Action with `RecordActivityAction::execute(ActivityEvent::X, $subject, $properties)`, inside the Action's `DB::transaction`, so the log and the change commit or roll back together.
- Events live in `App\Domain\Audit\Enums\ActivityEvent`. A new event also needs its translation key in `lang/en/admin.php` and `lang/ar/admin.php` (`audit.events`).
- Platform-level events (such as plan and sport changes) have no club (`club_id = null`).
- Never put passwords, tokens or national IDs in the event properties.

## Payments and receipts

- Money is always stored as integer cents.
- Payments are immutable: there is no update and no delete endpoint. A payment can be voided once, and only while it has no refunds. A refund is a separate immutable record, allowed on active, expired and cancelled subscriptions as long as the payment is not voided.
- Receipt and refund numbers are allocated per club through `DocumentSequence`, so they never collide between clubs and are never reused.
- Payment status (`unpaid`, `partial`, `paid`, `refunded`) is computed from the subscription total and the non-voided payments and their refunds. It is never stored.
- PDF receipts are postponed; `GET /api/v1/payments/{payment}/receipt` returns the receipt data as JSON.

## Notifications

The bell is the only channel: notifications are rows in the `notifications` table, readable through `/api/v1/notifications`. No mail, and no per-user preferences yet.

- **Stored, not translated:** a row holds a stable `code` (`club.welcome`, `club.plan_expiring`, `subscription.expiring`, `subscription.unpaid`) plus its `params`. The API builds `message` at read time with the locale of the request, exactly like API errors, so switching language re-translates old notifications.
- **Recipients:** the users of the club holding the `owner` or `staff` role. Coaches and referees never receive notifications. The SaaS plan reminder is the one exception: it goes to the owner only.
- **Not queued, the job is:** a database notification is a single insert, so the notification classes are written synchronously. `SendDueSubscriptionNotificationsJob` and `SendPlanExpiryNotificationsJob` (one per club, a `TenantQueuedJob` each) run inside the club context and can be re-run safely.
- **Dedup:** a recipient never gets the same `dedup_key` twice. Expiring notifications are keyed by subscription and end date; unpaid ones by subscription and ISO week, so the reminder repeats at most once a week; plan reminders by club, end date and threshold, so renewing the plan re-enables them. An unpaid subscription is only chased once it started at least `NOTIFY_UNPAID_GRACE_DAYS` days ago, and expiring ones only look `NOTIFY_EXPIRING_DAYS` ahead (see `config/club_notifications.php`). The existing keys of a whole page are loaded in one query.
- **Commands:** `php artisan club:notify-due` and `php artisan clubs:notify-plan-expiry` dispatch one job per club; `--club=ID` limits them to one club. Both run daily (see [Scheduled tasks](#scheduled-tasks)).
- Notifications are deleted with the user when a staff member is removed from the club.

## Scheduled tasks

Two daily tasks, both in `routes/console.php` and both in the club business timezone (`SUBSCRIPTIONS_TIMEZONE`), never overlapping and on one server. Design and reasons: [ADR-010](docs/adr/010-scheduled-tasks.md).

- `club:notify-due` at 08:00: the due-subscription notifications (#31).
- `clubs:notify-plan-expiry` at 08:05: reminds a club owner that the SaaS plan ends soon, `NOTIFY_PLAN_EXPIRY_DAYS` days before the end date (default `7,1`, comma separated).

Nothing expires in the database: a club's plan status is computed at request time by the `subscription` middleware, and a player subscription's status from `ends_on`. The reminders therefore only look forward; nothing is sent once a plan has ended.

**The scheduler must actually run.** On a server, add the cron entry Laravel documents, and make sure it stays there:

```
* * * * * cd /path/to/ryada && php artisan schedule:run >> /dev/null 2>&1
```

In Docker the `scheduler` service runs `php artisan schedule:work`, which replaces the cron entry above. On a server, keep the cron entry. `onOneServer()` and `withoutOverlapping()` are cache locks, so they need the shared store: `CACHE_STORE=redis` must be the same on every scheduler and worker host. After a deploy, run `php artisan queue:restart` (Horizon: `php artisan horizon:terminate`) so the workers pick up the new code. See [Running with Docker](#running-with-docker).

## Performance

Query budgets and the lazy-loading guard run in the suite ([`QueryBudgetTest`](tests/Feature/Performance/QueryBudgetTest.php)). The full index and query review is in [docs/performance.md](docs/performance.md): it records every `EXPLAIN` / `EXPLAIN ANALYZE` decision, the indexes added with their measured write cost, and the query rewrites still open (#84).

- A new list endpoint needs a budget test: the number of queries must not grow with the number of rows.
- Eager load in the Action's query, never lazily in a Resource. The lazy-loading guard is always on and throws outside production.
- A new index needs an `EXPLAIN` before and after, run on MySQL with the dataset below.

To rebuild the realistic multi-tenant dataset on a throwaway database (it is never part of `DatabaseSeeder`):

```bash
php artisan migrate:fresh
php artisan db:seed --class=PerformanceSeeder
```

## API documentation

Generate the docs with `php artisan scribe:generate` or `powershell -ExecutionPolicy Bypass -File .\scripts\export-api-docs.ps1`. On a host install (for example Herd or `php artisan serve`), read the interactive docs at `/docs`; the committed exports are [OpenAPI](docs/api/openapi.yaml), [Postman](docs/api/postman-collection.json) and the [error codes](docs/api/error-codes.md) page. Send a Bearer token and `Accept-Language`; errors use `code` and `message` (`422` may add `errors`), while token abilities `read` and `write` cap access before role permissions. The Scribe writer workaround applies on Windows only. `/docs` is not available in the Docker stack yet because Scribe is a dev dependency; production docs are for release issue #38.

## Architecture decisions

- [ADR-001: Tenancy strategy](docs/adr/001-tenancy-strategy.md)
- [ADR-002: Project structure](docs/adr/002-project-structure.md)
- [ADR-003: Localization](docs/adr/003-localization.md)
- [ADR-004: Roles and permissions](docs/adr/004-roles-and-permissions.md)
- [ADR-005: API conventions](docs/adr/005-api-conventions.md)
- [ADR-006: Audit log](docs/adr/006-audit-log.md)
- [ADR-007: Multi-sport](docs/adr/007-multi-sport.md)
- [ADR-009: Caching, queues and Redis](docs/adr/009-caching-and-queues.md)
- [ADR-010: Scheduled tasks and plan-expiry reminders](docs/adr/010-scheduled-tasks.md)

ADR-008 is reserved for the karate module (v2.0).

## Running with Docker

The whole stack (the application, nginx, MySQL, Redis, the queue worker and the scheduler) runs with Docker Compose. It is the simplest way to try the project on a machine without PHP, MySQL or Redis installed.

| Service | What it does | Host port |
| --- | --- | --- |
| `app` | PHP 8.4 FPM: runs Laravel, the migrations on first start and the tests on demand | - |
| `nginx` | Web server in front of PHP-FPM; the entry point for the API, the admin panel and `/up` | `8080` (`APP_PORT`) |
| `mysql` | MySQL 8 database, stored in a named volume | `3307` (`DB_FORWARD_PORT`) |
| `redis` | Cache, queue and rate limiter storage | not published |
| `horizon` | Queue worker (`php artisan horizon`), reuses the app image | - |
| `scheduler` | Runs `php artisan schedule:work` for the daily reminders | - |

Redis is deliberately not published: the host already runs a `ryada-redis` container on 6379, and the stack talks to Redis inside the Docker network only.

### One command (Windows, PowerShell)

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\docker-setup.ps1
```

The script checks Docker, creates `.env.docker` from `.env.docker.example` when it does not exist, generates the database passwords and `APP_KEY` (only where the file still holds the example placeholders, so a second run never changes working credentials), waits until all six services are healthy and seeds the sports catalog. It never prints a secret. The first start is slow (about 5 to 15 minutes here: image build, MySQL initialisation and every migration) and the script waits up to 30 minutes; later starts take seconds. Run the same command again at any time: it is idempotent.

### Manual steps (macOS / Linux)

```bash
cp .env.docker.example .env.docker
# set DB_PASSWORD, MYSQL_PASSWORD (the same value) and MYSQL_ROOT_PASSWORD in .env.docker, then:
docker compose run --rm --no-deps app php artisan key:generate --show
# paste the value into APP_KEY, then:
docker compose up -d --wait
docker compose exec -T app php artisan db:seed --class=SportSeeder --force
```

`SportSeeder` uses `updateOrCreate`, so it is safe to repeat. The default `db:seed` also creates a demo user with a fixed email and is not idempotent.

### Daily commands

```bash
docker compose up -d                 # start (builds on the first run)
docker compose ps                    # state and health of the six services
docker compose logs -f app           # application errors (LOG_CHANNEL=stderr)
docker compose logs -f horizon       # queue worker
docker compose down                  # stop, keep the volumes
```

**WARNING:** `docker compose down -v` also deletes the MySQL data, the Redis data and the uploaded logos. Use it only when you really want a fresh database.

### Tests and code changes

Run the suite inside the container (it uses SQLite in memory, so it never touches the Docker MySQL):

```bash
docker compose run --rm --no-deps app php artisan test
```

After a code change, rebuild the image and recreate the containers so the worker and the scheduler run the new code (they keep the old code in memory):

```bash
docker compose build app
docker compose up -d
```

On a deploy, restart the workers as well: `php artisan horizon:terminate` (ADR-009). The Horizon dashboard is `/horizon`, open to a signed-in super-admin only. The scheduler needs no cron entry in Docker: the `scheduler` service runs `php artisan schedule:work`.

### Trusted proxies

By default no proxy is trusted: `TRUSTED_PROXIES` is empty, so a forged `X-Forwarded-For` header can never change the client IP that the application and the rate limiter see. Set `TRUSTED_PROXIES` only when the application really sits behind a proxy or load balancer you control (comma separated IPs/CIDRs, spaces are trimmed) and make that proxy set or overwrite the `X-Forwarded-*` headers. The single value `*` trusts every proxy and is only safe when the application is reachable exclusively through your own proxy, because any client can then claim any IP. nginx in this stack does not set `X-Forwarded-*` headers: it talks to PHP-FPM over FastCGI, so the application sees the address of nginx's TCP peer as `REMOTE_ADDR`. On a Linux host that is usually the real client. On Docker Desktop (Windows/macOS) it is the Docker bridge gateway, so every local client shares one IP and one per-IP rate-limit bucket, which is fine for development. In a real deployment behind a load balancer, put the balancer's address in `TRUSTED_PROXIES`.

### Troubleshooting

- **The first start looks stuck**: the image build, the MySQL initialisation and the migrations can take 5 to 15 minutes on a slow disk (16 minutes for the first full run on the development laptop). Wait until every service reports `healthy`; the app healthcheck has a 15-minute start period for exactly this reason. Later starts are fast.
- **Compose refuses the file**: `docker compose config --quiet` prints nothing when `compose.yaml` is valid; a YAML indentation mistake otherwise points at the broken line.
- **Port 8080 or 3307 is already in use**: set `APP_PORT` and/or `DB_FORWARD_PORT` in the shell (or the project `.env`) before `docker compose up -d`; the setup script prints the URLs from those variables.
- **MySQL stays unhealthy on a very slow disk**: the first initialisation starts a temporary server, then the real one. Give it time and follow `docker compose logs mysql`; do not delete the volume while it is initialising.
- **Application errors**: `docker compose logs app` shows them, because the stack sets `LOG_CHANNEL=stderr`.

## Getting started

Requirements: PHP 8.4, Composer, MySQL 8, Redis 7. To run everything without installing these, see [Running with Docker](#running-with-docker).

```bash
git clone https://github.com/MahmoudNagah999/RYADA.git
cd RYADA
composer install
cp .env.example .env
php artisan key:generate
# set DB_* and the Redis values in .env (see "Caching, queues and Redis"), then:
php artisan migrate --seed       # seeds the sports catalog
php artisan admin:create         # creates the super-admin for /admin
```

## Quality checks

```bash
composer lint      # Pint
composer analyse   # Larastan
composer check     # lint + analyse + tests
php artisan test   # Pest
```

The suite takes a few minutes. If `composer check` hits Composer's 300 s process timeout, raise it first (PowerShell: `$env:COMPOSER_PROCESS_TIMEOUT = 1800`).
