# King Padel City — booking and management platform

Booking and management platform for **King Padel City**, a four-court padel
complex in Sousse, Tunisia. Built during a professional internship at **GCS
Holding** for the Bachelor's Degree in Big Data at **EPI Digital School**.

The club's courts were sold through a rented white-label system that the club
neither owned nor could query. This platform replaces it: availability,
booking, coaching sessions, client records, payment at reception and the
management reports the club never had. The club's existing public site at
`kingpadelcity.com` keeps all its pages — only the destination of its
thirty-nine booking links changed.

The interface is in French, because the club and its site are French-speaking.
Route names and code are in English.

## The rule at the centre of the project

No two live bookings may ever overlap on the same court, under any number of
simultaneous requests. That guarantee is placed in the database, not in
application code:

```sql
ALTER TABLE bookings ADD CONSTRAINT bookings_no_overlap
EXCLUDE USING gist (
    court_id WITH =,
    tstzrange(starts_at, ends_at) WITH &&
)
WHERE (state IN ('held','confirmed','completed'));
```

No part of the application checks availability before writing. The booking
service inserts the row and lets PostgreSQL decide; a refusal arrives as
SQLSTATE `23P01` and is translated into a message for the client. There is no
window between a check and a write, because there is no check.

This is also why the project uses PostgreSQL and not MySQL, which has no
declarative equivalent, and why the test suite runs against a real PostgreSQL
database rather than SQLite in memory.

## Stack

| | |
|---|---|
| Language | PHP 8.5 |
| Framework | Laravel 13 (Blade, Eloquent, migrations) |
| Database | PostgreSQL 16 with `btree_gist` |
| Interface | Bootstrap 5, Chart.js |
| Receipts | laravel-dompdf |
| Roles | spatie/laravel-permission |
| Tests | Pest |

## Modules

| | Module | Status |
|---|---|---|
| 01 | Accounts and access | Implemented |
| 02 | Court booking | Implemented |
| 03 | Coaching | Implemented |
| 04 | Client records | Implemented |
| 05 | Events and corporate enquiries | Not implemented |
| 06 | Payments and receipts | Implemented |
| 07 | Management reports | Implemented |
| 08 | Administration | Implemented |

E-mail is not despatched: `MAIL_MAILER=log`, so confirmations and password
resets are written to the application log. The club's mail service was not
connected during the internship.

## Running it locally

Requires PHP 8.5, Composer and PostgreSQL 16.

```bash
composer install
cp .env.example .env
php artisan key:generate
# set DB_CONNECTION=pgsql and the database credentials in .env
php artisan migrate --seed
php artisan serve
```

The scheduler releases expired ten-minute holds:

```bash
php artisan schedule:work
```

Tests run against a separate PostgreSQL database, because the exclusion
constraint cannot be created on SQLite:

```bash
php artisan test
```

## Demonstration accounts

Created by the seeders for local use only.

| Role | E-mail |
|---|---|
| Manager | `gerant@kingpadelcity.test` |
| Receptionist | `reception1@kingpadelcity.test` |
| Coach | `coach1@kingpadelcity.test` |

The shared development password is defined in
`database/seeders/StaffSeeder.php`.

## Repository layout

```
app/Services/          business rules (availability, booking)
app/Http/Controllers/  routes' entry points, one per module
database/migrations/   13 migrations, including the exclusion constraint
tests/Feature/         23 Pest tests in four files
site-vitrine/          the club's public site, with its links repointed
docs/                  the internship report and its figures
```

The club's own images, downloadable files and mail handler are not tracked:
they belong to the club's hosting and the mailer folder holds live credentials.

---

Maryem Korbi — 15 June to 15 August 2026
