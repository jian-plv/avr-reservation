# Science/ICT Laboratory & AVR Reservation System

Laravel 11 · MySQL 8 / PostgreSQL 17 · Breeze (Blade) · Alpine.js · Tailwind (DTech navy `#000098` / gold `#FFD700`)

This folder is an **overlay**: it contains only the files you add to (or replace in) a fresh Laravel 11 + Breeze install.

## Setup

**Option A – script (macOS / Linux / Git Bash):**
```bash
bash install.sh avr-reservation
```

**Option B – manual (Windows friendly):**
```bash
composer create-project laravel/laravel:^11.0 avr-reservation
cd avr-reservation
composer require laravel/breeze --dev
php artisan breeze:install blade        # answer: no dark mode, PHPUnit
# now copy everything from this overlay folder into the project, choosing "replace" when asked
php artisan key:generate
```

Then edit `.env`:
```
DB_CONNECTION=mysql
DB_DATABASE=avr_reservation      # create this empty database first
DB_USERNAME=root
DB_PASSWORD=
APP_TIMEZONE=Asia/Manila         # important: "today" and time-passed checks use this
SCHOOL_NAME="Your School Name"   # printed on the weekly schedule board
```
```bash
php artisan migrate --seed
npm install
npm run dev          # (npm run build for production)
php artisan serve
php artisan test     # optional: runs the conflict/workflow tests
```

## Demo accounts (password: `password`)
| Role | Email |
| --- | --- |
| Admin | admin@school.test |
| Lab / AVR In-Charge | lab@school.test |
| Faculty | faculty1@school.test, faculty2@school.test, faculty3@school.test |

Change these before real use. Anyone who registers through `/register` becomes **faculty**; admins change roles under *Users*.

## How the important parts work
- **Conflict detection** – `app/Services/ReservationConflictService.php`. Overlap rule: `existing.start < new.end AND existing.end > new.start` (back-to-back is allowed). It counts *units*, so 15 microscopes can be shared by several classes until stock runs out; rooms have 1 unit.
- **Live check** – `resources/js/reservation-form.js` calls `GET /api/reservations/check-slot` (debounced), highlights inputs red and disables Submit. The server repeats the same check on submit.
- **Race safety** – `app/Services/ReservationService.php`. Every action runs in a transaction and locks the `facilities_equipment` row (`FOR UPDATE`) before the reservation row, so concurrent bookings and checkouts are serialised.
- **Quantity** – `available_qty` goes down on *Check Out* and up on *Return* (capped at `total_qty`). It is maintained in the service, not a DB trigger, so there is one place to read and test.
- **Authorization** – `role` middleware on route groups + `ReservationPolicy` on each action.

## Differences from the PDF spec (all deliberate)
1. `reservations.quantity` column added. Without it, a class borrowing 1 of 15 microscopes would block everyone else.
2. `maintenance_blackouts` table added (admin "maintenance blackout dates" had no table in the spec).
3. Audit columns added: `reviewed_by`, `checked_out_by`, `returned_by`, `checked_out_at`, `returned_at`, `rejection_reason`.
4. `Rejected` status added (from your brief; the PDF enum lacked it).
5. No MySQL trigger – quantity updates live in `ReservationService` inside a locked transaction (adding a trigger as well would double-count).
6. Only the Lab In-Charge approves / checks out (per your permissions table); Admin has catalog, users, blackouts and reports.

## Known limits / next steps
- Reports support MySQL and PostgreSQL. CI and local tests use an isolated in-memory SQLite database. For production, use PostgreSQL via the Render Blueprint; do not run the demo seeders there. Configure a real mail provider before enabling password resets, since the default mailer only logs messages.
- No email notifications yet; no "overdue" auto-alerts beyond the dashboard counter.
- Deleting your own Breeze profile fails if you have reservation history (FKs are `RESTRICT` on purpose).


## Free deployment setup (GitHub + Render + Neon)

The free pilot setup uses a GitHub repository, Render's free Docker web service, and a Neon free PostgreSQL database. Render's filesystem is temporary, so all app data lives in Neon. Create a Neon project first, then copy its pooled PostgreSQL connection string into Render's `DATABASE_URL` setting when the Blueprint asks for it. Keep the URL private; it contains the database password.

Render's free service sleeps after 15 minutes without traffic, so the first page load after a quiet period can take about a minute. Neon Free currently includes 100 compute-hours and 1 GB of storage per project; monitor its limits. Render's own free PostgreSQL database expires after 30 days, so this Blueprint deliberately uses Neon instead.

The Blueprint generates `APP_KEY`, uses the Render HTTPS URL, and sets `APP_DEBUG=false` and secure session cookies. Set the initial admin email and a unique password of at least 12 characters in the Blueprint prompts. On first startup, the app runs migrations and creates that admin account. After the first successful deploy, remove `BOOTSTRAP_ADMIN_EMAIL` and `BOOTSTRAP_ADMIN_PASSWORD` from the Render service environment. The app will keep the account and won't recreate or reset it. The free Render service has no Shell, so this one-time bootstrap is how you get the first Admin.

Do not run `php artisan db:seed` in production: the seeders create demo accounts and sample reservations. Add the inventory and lab-in-charge account from the Admin dashboard. Configure an HTTPS-based mail provider before relying on password-reset email; Render free services block common SMTP ports.

GitHub Actions tests with isolated SQLite and PostgreSQL, builds Vite assets, and builds the Render Docker image. Local tests are pinned to in-memory SQLite in `phpunit.xml`.
