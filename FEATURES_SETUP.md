# Five Advanced Features — Setup & Reference

This update adds five complete, database-backed features directly into the existing **Laravel 10 Cultural Event Management System** while preserving the existing multi-guard portal authentication (`/{student|organizer|admin}/...`), organizer-only Approvals workflow, registrations, QR attendance, waitlists, and analytics.

## New Dependencies

- **Backend PDF generation**: `barryvdh/laravel-dompdf` (`^2.2`) — installed via Composer (`composer.json` / `composer.lock` updated).
- **Calendar UI**: FullCalendar v6.1.15 — bundled locally at `public/vendor/fullcalendar/index.global.min.js` (no external CDN required).

## Setup / Upgrade Steps (Existing Data Preserved)

```bash
composer install
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
php artisan serve
```

> Make sure PHP extensions `gd` / `fileinfo` / `dom` / `mbstring` / `pdo_mysql` / `xml` / `zip` are enabled (PHP 8.1+ required).

Optional `.env` settings (defaults live in `config/events.php`):

```env
INSTITUTION_NAME="Cultural Event Management System"
INSTITUTION_SUBTITLE="Office of Student & Cultural Affairs"
POSTER_MAX_KB=2048
FEEDBACK_EDIT_DAYS=7
```

## Database Migrations Added (Safe & Additive)

1. `2026_12_30_000001_add_poster_path_to_cultural_events_table.php` — adds nullable `poster_path` column to `cultural_events`.
2. `2026_12_30_000002_create_certificates_table.php` — stores issued certificates with unique `certificate_number`, `UNIQUE(cultural_event_id, user_id)`, reissue count, and revocation audit fields.
3. `2026_12_30_000003_create_event_feedback_table.php` — stores multi-criteria ratings, review text, optional suggestions, `UNIQUE(cultural_event_id, user_id)`, and admin moderation fields.
4. `2026_12_30_000004_create_activity_logs_table.php` — read-only audit trail across Auth, Users, Events, Posters, Registrations, Attendance, Certificates, and Feedback.

No existing tables or records are deleted.

## Features Added

1. **Event Calendar** (`CalendarController`, `/{portal}/calendar`, `/{portal}/calendar/events`)
   - Month, week, day views with Prev/Next/Today navigation, status color coding, empty state, and event detail modal.
   - Admin: all events (read-only). Organizer: own events only. Student: approved public events with registration badges and "My registered events only" filter.
2. **Event Poster Upload** (`PosterService`, `cultural_events.poster_path`, `DELETE /{portal}/events/{event}/poster`)
   - Secure validation (`jpg`, `jpeg`, `png`, `webp`, MIME + `getimagesize`, max 2 MB), UUID filenames on `public` disk, automatic cleanup on replace/delete.
   - Live client-side preview before saving, poster card grid + table view toggle on Events listing, lightbox modal on event details, and Admin "Missing poster" filter & counter.
3. **Digital Certificate Generation** (`Certificate`, `CertificateService`, `CertificateController`, `CertificatePolicy`)
   - Strict eligibility: only confirmed registrations with recorded attendance on approved events.
   - Individual issuance, bulk issuance, pre-issue preview, reissue for valid certs, unique certificate IDs, A4 landscape Unicode-safe PDF downloads via DomPDF.
   - Admin certificate search/filter/stats and revocation with required reason.
   - Public & portal authenticity verification (`/certificates/verify/{number?}`).
4. **Feedback and Reviews** (`EventFeedback`, `FeedbackService`, `FeedbackController`, `EventFeedbackPolicy`)
   - Interactive 1–5 star ratings (overall, organization, management, experience), written review, optional suggestions.
   - Allowed only for students who attended a completed event (one per student per event, editable within 7 days).
   - Organizer read-only feedback analytics with rating distribution Chart.js graph and sentiment filters.
   - Admin platform-wide search/filter and hide/restore moderation with recorded reason.
5. **Activity Logs** (`ActivityLog`, `ActivityLogger`, `Admin\ActivityLogController`)
   - Automatically records logins, logouts, registrations, cancellations, waitlist promotions, event CRUD, poster uploads/replacements/deletions, approvals/rejections, attendance marks/scans, role changes, certificate lifecycle actions, and feedback actions.
   - Read-only Admin dashboard summary widget + filterable table + CSV export (with formula-injection protection). Blocked (403) for Organizers and Students.

## Verification

Run the automated test suite:

```bash
php artisan test
```

Latest run: **89 passed (613 assertions)** — covering all 70 existing tests plus 19 new feature tests for Calendar, Posters, Certificates (including real PDF generation & revocation verification), Feedback, and Activity Logs.
