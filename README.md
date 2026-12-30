# Benchspan

[![CI](https://github.com/clintgalendez/benchspan/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/clintgalendez/benchspan/actions/workflows/ci.yml)
[Try the interactive demo](https://clintgalendez.github.io/benchspan/) · [See the contention test](e2e/contention.spec.ts) · [Read the design decisions](docs/decisions/)

Two people can see the same laser cutter free at 11:00. Only one should be able to reserve it. Benchspan gives a shared workshop a seven-day equipment board and makes the database responsible for settling that race.

Pick a machine and start time, preview up to three consecutive hours, then reserve or release the block. The board covers seven days starting tomorrow, 09:00–18:00 UTC. All equipment and example reservations are synthetic.

![Benchspan showing five machine schedules and a one-hour 3D printer preview](docs/workshop.jpg)

The **[Pages demo](https://clintgalendez.github.io/benchspan/)** saves changes in one browser tab. Use the local stack below to try shared availability, session ownership and simultaneous requests.

## Quick start

Install Git, Docker with Compose v2 or newer, and OpenSSL. Run these commands in a POSIX shell with the Docker engine running.

```sh
git clone https://github.com/clintgalendez/benchspan.git
cd benchspan
./bin/start
```

Open [127.0.0.1:8000](http://127.0.0.1:8000). To choose a different host port, run `BENCHSPAN_PORT=8088 ./bin/start`. The first run builds the image, generates private values in the ignored `.env.compose`, waits for MySQL and Redis, migrates and seeds the empty workshop. Keep that file with the database volume. Run the same command after changing the source.

**Try the conflict path** in two separate browser profiles. In each, select the same open hour. Reserve it in one profile, then submit the stale selection in the other. The second board refreshes and explains the conflict. Only the first profile has a Cancel action. Select **Cancel**, then **Release time** to reopen the block.

Stop the stack with `docker compose --env-file .env.compose down`. MySQL keeps its named volume. Losing the Redis session or browser cookie removes cancellation access. Sample occupancy is created once, so the initial bookings age out over the first week.

## Tests

For a full local check, also install PHP 8.6 with PDO MySQL, PDO SQLite, mbstring, XML and DOM, Composer 2, and Node.js 26 with npm. Leave ports 8712–8714 free. On Linux, install Chromium system libraries if required by Playwright.

```sh
./bin/verify
```

This installs locked dependencies and Playwright Chromium, checks formatting and types, builds both modes, starts disposable MySQL and Redis containers on random loopback ports, runs the suites and stops those containers. It can run beside the seeded workshop. Use an unconfigured checkout or a shell without custom Laravel environment overrides.

| Check | What it exercises |
| --- | --- |
| [PHPUnit](tests/) | UTC boundaries, validation, transaction rollback, ownership, throttling and service reachability |
| [Node test runner](frontend/schedule.test.ts) | Duration limits and day labels |
| [Browser flows](e2e/reservations.spec.ts) | Stale submissions, cancellation, CSRF checks, retry and phone keyboard focus |
| [Contention](e2e/contention.spec.ts) | Independent sessions on two PHP processes writing to the same MySQL instance |
| [Static demo](e2e/demo.spec.ts) | Subpath assets, tab isolation and reset |

For quick iterations after installation, run `npm test`, `npm run lint`, `npm run check` or `npm run build`. For PHP tests without services, copy `.env.example` to `.env` on a clean checkout, run `php artisan key:generate` and use `composer check`. This selects in-memory SQLite and skips the service probe. Use the full script to verify the database behavior. Never run tests against a database containing data you need.

## Architecture

Laravel 13 on PHP 8.6 serves a Vue 3.5 application compiled from strict TypeScript with Vite 8 and Node.js 26. MySQL 9.7 LTS stores durable reservations. Redis 8 holds sessions and throttle counters through Predis. A multi-stage build packages the API and compiled assets together in a non-root Apache container.

```mermaid
flowchart LR
    User[Browser] --> UI[Vue day board]
    UI -->|Same-origin JSON| HTTP[Laravel web middleware]
    HTTP -->|Sessions and rate limits| Redis[(Redis)]
    HTTP --> Read[Schedule controller]
    HTTP --> Write[Booking controller]
    Write --> Allocation[Reservations]
    Read --> DB[(MySQL)]
    Allocation -->|Atomic insert or scoped delete| DB
    UI -. Pages build only .-> Demo[Tab-local fixtures]
```

### Why a double booking fails

A two-hour booking at 11:00 inserts rows for 11:00 and 12:00 under one booking UUID. The [primary key](database/migrations/2026_12_30_000001_create_schedule.php) is `(day, machine, hour)`. A competing 12:00–14:00 insert collides on 12:00. Its entire transaction rolls back, leaving 13:00 available. Adjacent intervals can share an endpoint.

The schedule returns occupied hours to everyone and booking references only to the owning session. The API checks ownership again on deletion. Application events go to stderr in JSON. The [process probe](bootstrap/app.php) at `/up` checks Laravel startup. [Readiness](routes/web.php) at `/ready` also checks the schema and cache.

| Endpoint | Result |
| --- | --- |
| `GET /api/schedule?day=YYYY-MM-DD` | Schedule, valid dates and CSRF token. Omit the day for tomorrow. |
| `POST /api/bookings` | Send machine code, day, integer start hour and duration in hours. Returns 201 or 409 for overlap. |
| `DELETE /api/bookings/{booking}` | Returns 204 on release or 404 for a missing or foreign booking. |

The [client](frontend/api.ts) sends the session cookie and CSRF header. Invalid inputs return 422. Excess writes return 429.

## Project structure

```text
app/Http/          Request validation, personalized responses and ownership
app/Workshop/      Calendar policy and reservation writes
database/          Migration, synthetic workshop data and seeder
frontend/          Vue board, equipment drawings and two data adapters
tests/ and e2e/    PHP suites and Playwright scenarios
bin/               Local setup and isolated verification
deploy/            Kubernetes example and rollout guide
docs/decisions/    Scope, time model, ownership and static demo decisions
```

## Skills demonstrated

| Skill | Evidence |
| --- | --- |
| Laravel and HTTP design | [Booking controller](app/Http/BookingController.php), [routes](routes/web.php) |
| MySQL integrity and transactions | [Allocation](app/Workshop/Reservations.php), [two-writer proof](e2e/contention.spec.ts) |
| JavaScript, TypeScript and Vue | [Board](frontend/App.vue), [interval logic](frontend/schedule.ts), [keyboard test](e2e/reservations.spec.ts) |
| Redis and session privacy | [Ownership decision](docs/decisions/003-ownership.md), [service tests](tests/Feature/InfrastructureTest.php) |
| Node.js and quality tooling | [Scripts](package.json), [PHPStan](phpstan.neon), [verification](bin/verify) |
| Docker and Kubernetes | [Image](Dockerfile), [Compose](compose.yaml), [cluster guide](deploy/kubernetes/) |
| Git, planning and delivery | [Milestone](https://github.com/clintgalendez/benchspan/milestone/1), [merged PRs](https://github.com/clintgalendez/benchspan/pulls?q=is%3Apr+is%3Amerged), [CI and Pages](.github/workflows/ci.yml) |

## Trade-offs and next steps

- **Whole hours** keep the constraint simple. Add workshop-local calendars and explicit daylight-saving rules before supporting multiple sites.
- **Session ownership** avoids collecting personal information. A real workshop needs membership, recovery and staff overrides before rollout.
- **On-demand refresh** keeps the write path small. If contention becomes common, add live availability notifications while retaining the database constraint.
- **Deployment scope** includes local Compose and a renderable Kubernetes example. A production rollout needs managed secrets, monitoring, backups and tested recovery.

Read the [decision records](docs/decisions/), [contributing guide](CONTRIBUTING.md) and [changelog](CHANGELOG.md). The application is [MIT licensed](LICENSE). Figtree is distributed under the [SIL Open Font License](frontend/OFL.txt).
