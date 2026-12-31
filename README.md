# Cultural Event Management System

Laravel 10 · PHP 8.1+ · MySQL · Blade · Bootstrap 5 · vanilla JS (+ Chart.js and html5-qrcode from a CDN)

Students browse and register for cultural events, organizers create events and approve their own,
and everyone on the door team checks people in by scanning a QR ticket.

> **PHP 8.1 compatible.** This build targets **PHP 8.1+ / Laravel 10** (it also runs on 8.2 and 8.3).
> Make sure these PHP extensions are enabled: `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, `zip`.

## Quick start

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate

# create an empty MySQL database named  cultural_event_db  (utf8mb4), then set
# DB_USERNAME / DB_PASSWORD in .env

php artisan migrate --seed    # tables + demo users, events and registrations
php artisan serve             # http://127.0.0.1:8000
```

Login pages: `/student/login`, `/organizer/login`, `/admin/login` Each is opened directly by its URL.

Already have data? Skip `--seed` and just run `php artisan migrate`. Existing events are kept and
automatically marked **approved** (capacity 100) so nothing disappears from your site.
`php artisan migrate:fresh --seed` rebuilds the demo from scratch (it deletes all data).

Optional: for automatic Upcoming → Completed status changes, run the scheduler from cron
(`* * * * * php /path/to/artisan schedule:run`) or manually: `php artisan events:complete-finished`.

### Demo accounts (created by the seeder; password for all: `password`)

| Role      | Email                    | Can do |
|-----------|--------------------------|--------|
| Admin     | `admin@example.com`      | all events, users, all analytics |
| Organizer | `organizer@example.com`  | own events, roster, QR scan, own analytics |
| Organizer | `organizer2@example.com` | same (a second organizer, to test isolation) |
| Student   | `student@example.com`    | browse, register, QR ticket, cancel |

15 more students: `student2@example.com` … `student16@example.com`.
**Change or delete these accounts before going live.**

### Trying every feature in 5 minutes
1. **Log in as `student@example.com`** → *Events* → open *Traditional Folk Dance Competition* (5 seats, already full) → **Join waitlist**.
2. Open *Garba Festival* → **Register** → you get a **QR ticket** (Print / Download).
3. **Log in as `organizer2@example.com`** → *Add Event* → the event is **Pending**.
4. **Log in as `organizer2@example.com`** → *Approvals* → **Approve** or **Reject** (reason required). Log in as `admin@example.com` and try *Users* to promote someone.
5. As admin/organizer open *Open Mic Evening (Today)* → **Attendees** or **Scan QR**. Easiest demo: open a student's ticket on one screen and scan it with a phone/webcam using the camera
   (or use the manual check-in button on *Attendees*). Scanning twice shows "already checked in".
6. Cancel the registration of a full event as a student → the **first waitlisted student is promoted automatically** (see *Attendees* → Waitlist).
7. Open **Analytics** and change the period/category filters; click bars to jump to an event.

## What was added (the six features)

| # | Feature | Where |
|---|---------|-------|
| 1 | **Role-based auth** (Admin / Organizer / Student) | `Auth/*Controller`, `EnsureUserHasRole` middleware (`role:admin,organizer`), `CulturalEventPolicy`, `RegistrationPolicy`, `App\Enums\Role` |
| 2 | **Smart registration** with live seat counts | `RegistrationService::register`, seat meter on event pages, `registrations` table |
| 3 | **QR attendance** | `QrCodeGenerator` (SVG, no extensions needed), `registrations/show` ticket, `AttendanceController` + `public/js/scanner.js`, manual check-in on the roster |
| 4 | **Event approval** | `EventApprovalController`, `approval_status` columns, e-mail to the organizer (`EventReviewed`) |
| 5 | **Waitlist** | FIFO queue, auto-promotion on cancel / removal / higher capacity (`WaitlistPromoted` e-mail) |
| 6 | **Analytics dashboard** | `AnalyticsService` (SQL aggregates), `AnalyticsController@data` JSON, `public/js/analytics.js` (Chart.js): timeline, popular events, registered-vs-attended, category share + category performance |

Also: admin **user/role management**, roster with **CSV export**, "My registrations", role-aware dashboard & navbar, 403/419/429/500 pages.

### Business rules worth knowing
* Public sign-up always creates a **student**. Only an admin can create organizers/admins (*Users* page).
* Organizer-created events start **Pending**; admin-created events are published immediately.
* If an organizer edits the **name, category, description, date, time or venue** of an approved event, it goes back to Pending (otherwise approval could be bypassed). Editing capacity/contacts/status doesn't. Fixing a rejected event re-submits it.
* Students only see **approved** events; organizers also see their own; admins see all. Hidden events return 404.
* **No overbooking:** every seat change runs in a DB transaction holding a row lock on the event. **No duplicates:** app check + `UNIQUE(cultural_event_id, user_id)` in the database.
* Capacity can't be lowered below confirmed seats; raising it promotes people from the waitlist.
* A cancelled registration's QR code stops working immediately. Waitlisted students get a QR when promoted.
* QR check-in works from 3 h before the start to 3 h after the end (`config/events.php`); organizers can also mark people manually from the roster.
* Organizers can delete their own event only while nobody holds a seat/waitlist spot; admins can always delete (registrations cascade).

## Bugs, security and database issues found in the original project (and fixed)

**Security**
1. **No authentication at all** – anyone on the internet could create, edit and delete events. → login, roles, policies, middleware.
2. Authorization in `CulturalEventRequest` was `return true`. → delegated to policies.
3. Nothing prevented a client from posting protected fields. → `organizer_id`, `approval_status`, `reviewed_*` are not mass-assignable; `role` isn't either.
4. No login brute-force protection, no route throttling, no session regeneration. → 5 attempts/min per email+IP, `throttle` on sensitive routes, session regenerate on login/logout.
5. No security headers. → `SecurityHeaders` middleware (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy).
6. Search used raw `LIKE` input, so `%`/`_` acted as wildcards. → escaped.
7. CSV export protects against spreadsheet formula injection.

**Bugs**
8. The bundled `ExampleTest` failed (`/` redirects, test expected 200). → fixed, and 54 real tests added.
9. `config/app.php` hard-coded `'timezone' => 'UTC'`, so "today", date validation and times were off for local users. → `APP_TIMEZONE` in `.env`.
10. Event `status` ("Completed") was never derived from the date, so finished events stayed "Upcoming". → registration closes by date regardless; `events:complete-finished` command (scheduled hourly).
11. `CulturalEventSeeder` called `truncate()`, which fails on MySQL once foreign keys exist. → FK-safe reset.
12. The base `Controller` had no `authorize()` helper. → `AuthorizesRequests` added.
13. A stray literal folder `resources/views/{layouts,partials,events,errors}` (a failed shell brace expansion) was in the ZIP. → removed.

**Database**
14. `users` had no role; events had no organizer link (`organizer_name` is free text), no capacity, no approval state. → three **new** migrations (your originals are untouched); existing rows are preserved.
15. No uniqueness/indexes for registration data. → unique `(event, user)`, unique `qr_token`, indexes on `(event, status)`, `(approval_status, event_date)`, `role`.

Left as-is on purpose: Vite/Tailwind files (unused; the UI loads Bootstrap from a CDN), password-reset and e-mail verification (not requested).

## Tests

```bash
php artisan test                      # 54 tests, in-memory SQLite, ~3 s
```
To run them on MySQL instead: create an empty `cultural_event_test` database and run
`DB_CONNECTION=mysql DB_DATABASE=cultural_event_test DB_USERNAME=root php artisan test`.

Covered: login/throttle/role access, privilege escalation attempts, event CRUD + approval flow, registration,
duplicates, overbooking, waitlist order and promotion, capacity changes, QR scan (valid/duplicate/invalid/cancelled/
wrong event/wrong organizer/closed window), manual attendance, CSV authorization, analytics scoping and filters.

### What was verified beyond the unit tests (PHP 8.1 + Laravel 10; MariaDB 10.11, real HTTP server, 12 workers)
* 40 students registering **simultaneously** for a 5-seat event → exactly 5 confirmed, 35 waitlisted, 0 duplicates.
* One student double-submitting 10× in parallel → a single registration.
* 5 simultaneous cancellations → exactly 5 promoted, capacity never exceeded.
* CSRF rejected (419) on forms and on the scan endpoint; role checks over HTTP; 30+ pages return 200 for each role.
* Upgrade from the original schema with data, `migrate:rollback --step=3`, and re-migrate.

**Not verified here:** the camera scanner and the Chart.js drawing run in a browser, which this environment doesn't have.
The JSON endpoints, scan API and page HTML were tested; please try the scanner on a phone/laptop (camera needs HTTPS or `localhost`)
and look through the charts once.

## Production checklist
* `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, HTTPS, strong DB password.
* Delete/rotate the seeded demo accounts; run `php artisan migrate --force` (not `--seed`).
* Configure a real mailer (`MAIL_*`) – promotions and approval decisions are e-mailed (failures never block the action).
* `php artisan config:cache route:cache view:cache` and a cron for `schedule:run`.
* Point the web root at `public/`.
