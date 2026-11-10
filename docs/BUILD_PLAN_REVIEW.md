# Build Plan — what was done and what was not

King Padel City · reviewed 10 November 2026

The build plan of 9 November laid out ten phases over 44 days. This document
walks that plan phase by phase and says, for each item, whether it exists in
the delivered platform.

Legend: **Done** · **Changed** (built differently, on purpose) · **Not done**

---

## Phase 0 — Set up the machine · **Done**

| Plan | Reality |
|---|---|
| Laravel Herd | **Done.** Herd Lite was installed first and could never load `pdo_pgsql`; replaced with full Herd. XAMPP also had to be removed from the system path. |
| Composer | Done |
| PostgreSQL 16 | Done — 16.15 |
| pgAdmin 4 | Done |
| Git + VS Code | Done |
| `CREATE EXTENSION btree_gist` | **Done**, in the `kingpadel` database |

---

## Phase 1 — Project skeleton · **Changed**

| Plan | Reality |
|---|---|
| Laravel 11 | **Changed** — Laravel **13** (current at the time), PHP 8.5 |
| Starter kit: Breeze, Blade, Pest | **Changed** — Breeze was not used. Its templates ship with a different styling system from the club's site, so all four auth controllers were written directly on Laravel's own authentication layer. Pest is used. |
| PostgreSQL in `.env`, `APP_TIMEZONE=Africa/Tunis` | Done |
| `spatie/laravel-permission` | Done |
| `barryvdh/laravel-dompdf` | Done |
| Bootstrap 5 by CDN | Done |
| **FullCalendar** | **Not done** — the availability grid and the planning board are Bootstrap tables. The plan itself lists this as the fourth thing to cut. |
| Chart.js | Done, in the reports |
| First push to GitHub | **Not done** — committed locally from day one, 17 commits; the remote has not been created yet |

> The plan said Breeze would cover FR-01-01 to FR-01-04 free. Those four
> requirements are met, just written by hand. The lockout rule was easier to add
> this way.

---

## Phase 2 — The database · **Done**

All twelve planned tables exist, in the planned order, plus Laravel's own.

`courts` · `rates` · `clients` · `staff_members` · `coaches` · `users` (+ the
two nullable foreign keys and `locked_until`) · `opening_hours` ·
`court_blocks` · `bookings` · `payments` · `enquiries` · `quotations`

Thirteen migrations in all.

**The three decisions were all honoured:**

- **One `bookings` table.** A coaching session is a row with `coach_id` set. No `coaching_sessions` table exists.
- **`rate_applied` stored on the booking.** A price change cannot rewrite history.
- **`state` restricted to six values** by a check constraint: `held`, `confirmed`, `cancelled`, `no_show`, `completed`, `expired`.

**The constraint** is in the bookings migration, exactly as written in the plan:

```sql
EXCLUDE USING gist (court_id WITH =, tstzrange(starts_at, ends_at) WITH &&)
WHERE (state IN ('held','confirmed','completed'))
```

**Seeders:** 4 courts, opening hours per weekday, 2 rate bands, 5 staff
(1 manager, 2 receptionists, 2 coaches), 20 clients, 40+ bookings. All done.

---

## Phase 3 — Module 01, Accounts and access · **Done**

| Plan | Reality |
|---|---|
| Three roles via spatie | Done — `client`, `receptionniste`, `gerant` |
| Route protection by role | Done — a client gets 403 behind the desk |
| Lockout after 5 failures | Done — 15 minutes, checked *before* the password is compared |
| Account linked to a person | Done — `client_id` / `staff_member_id` on the user |
| Menu by role | Done — `@role` in the layout; a receptionist never sees Administration |

---

## Phase 4 — Module 02, Court booking · **Done**

| Plan | Reality |
|---|---|
| Availability grid as a Bootstrap table | **Done**, and kept as a table |
| Ten-minute hold | Done, with `held_until` |
| `ExpireHolds` command every minute | Done — `bookings:expire-holds`, scheduled every minute |
| Confirmation with **no availability check before the insert** | **Done** — this is the heart of the project |
| Catch `23P01`, friendly message | Done — "ce créneau vient d'être pris" |
| **Confirmation e-mail / Mailtrap** | **Not done** — `MAIL_MAILER=log`; the message is written to the log, not sent |
| Cancellation, 24-hour threshold as a setting | Done — `BookingService::FREE_CANCELLATION_HOURS` |
| Reception planning board | Done, as a table rather than FullCalendar |
| Walk-in booking by name and telephone | Done |
| Block a court with a reason | Done |
| Mark a no-show | Done |
| **The two-window test** | **Done** — two sessions on the same free slot; one succeeded, the other received the refusal. It is Figure 4.10 in the report. |

---

## Phase 5 — Modules 03 and 04 · **Done, with one deviation**

### Module 03 — Coaching

| Plan | Reality |
|---|---|
| Coach profiles with speciality and session fee | Done, visible in Administration |
| Session booking as a `bookings` row with `coach_id` | **Done** — no second table |
| **The system picks a free court automatically** | **Changed** — the client chooses the coach first, then picks the slot on the same grid. Defensible: it keeps one table and one constraint, and the client keeps control of court and hour. |
| A coach's own schedule screen | **Not done** — coaches' sessions appear on the planning board and in the client's record, but there is no screen scoped to one coach |

### Module 04 — Clients

| Plan | Reality |
|---|---|
| Searchable client list | Done — by name, telephone or e-mail |
| Client record with booking history | Done, with receipt numbers |
| Membership with an expiry date | Done |
| **Archiving instead of deletion** | **Not done** — the `archived_at` column exists, no screen uses it |
| FR-04-05, no duplicates | Done — unique indexes on e-mail and telephone, in the database |
| FR-04-04, merging a walk-in | Done — registration matches on telephone or e-mail and links to the existing record |

---

## Phase 6 — Modules 06, 08 and 05

### Module 06 — Payments · **Done**

| Plan | Reality |
|---|---|
| Record a payment: amount and method | Done — espèces, carte, virement |
| Sequential receipt numbers from a **database sequence** | **Done** — `receipt_number_seq`, never `count()+1` |
| Receipt PDF through dompdf | Done |
| Daily takings by method | Done |
| Unpaid list | Done — "Montants en attente de règlement" |

### Module 08 — Administration · **Done**

| Plan | Reality |
|---|---|
| Staff | Done — list, roles, session fees, activate/deactivate |
| Courts | Done — name, surface, covered, active, order |
| Opening hours | Done — per weekday, with a "fermé" box |
| Rates | **Done, as specified** — a new rate is a new row with `valid_from`; the old one is never overwritten |
| **Settings screen** (cancellation threshold, booking horizon) | **Not done** — both live as constants in the services (24 hours, 30 days) |

### Module 05 — Events and corporate · **Not done**

The `enquiries` and `quotations` tables exist and are in the class diagram.
Nothing was built on top of them: no pipeline, no stages, no quotation PDF, and
the four forms on the club's site still post to the club's own mail handler.

This is the first thing the plan says to cut if you are behind, and it is the
one that was cut.

---

## Phase 7 — Module 07, Reports · **Done except the export**

| Plan | Reality |
|---|---|
| Occupancy = booked ÷ (open − blocked) × 100 | **Done, with that exact formula** — maintenance is removed from the denominator |
| Revenue, split by source | Done — weekly, with coaching as its own series |
| Client activity | Done — bookings and value per client, members distinguished |
| **Clients who have not booked in 60 days** | **Not done** — the activity list ranks the top clients instead |
| One SQL query per report, not a PHP loop | **Done** |
| `generate_series` so empty weeks show as zero | **Done** |
| **PDF export of each report** | **Not done** — the reports are on screen with their charts. The plan lists this as the third thing to cut. |

---

## Phase 8 — Testing with Pest · **Done**

Target was ~25 tests. **23 were written**, in four files, running against a real
PostgreSQL database rather than SQLite — SQLite has no exclusion constraint, so
the central rule could not otherwise be tested.

Of the ten tests the plan named as the ones that matter, **nine are covered**:
overlapping bookings refused, simultaneous requests, a hold expiring, an expired
hold freeing the slot, a rate change not altering an existing booking, duplicate
client e-mail rejected, a coaching session occupying a court, a receptionist
blocked from a manager route, receipt numbers never repeating, and cancellation
on both sides of the 24-hour line.

**Still to capture:** the screenshot of `php artisan test` for section 4.7.2.
It is the only figure the report is missing.

---

## Phase 9 — Site integration and deployment

### Integration · **Partly done**

| Plan | Reality |
|---|---|
| Repoint every *Réserver* link (~30 across 14 pages) | **Done — 39 links, 14 pages, 0 left pointing at the rented system** |
| Repoint the four forms to a Laravel route writing to `enquiries` | **Not done** — part of module 05, which was cut |
| Carry the site's colours and fonts into the Blade layout | **Done** — the tokens were read from the site's own stylesheets |

> **Important.** The repointing is done **in the working copy in this
> repository**. The live `kingpadelcity.com` was checked on 10 November and its
> *Réserver* buttons still go to `padel.kingpadelcity.com`. Putting the modified
> pages on the club's hosting is a deployment step that belongs to the club.

### The two server problems the plan flagged

| Plan | Reality |
|---|---|
| Delete `public_html.zip` and `files.zip` from the web root (240 MB, downloadable) | **Not done** — needs access to the club's hosting |
| Have the plain-text SMTP password in `mailer/config.php` changed | **Not done** — still to do, and worth doing soon |

### Deployment · **Local, as the plan's safe option**

Runs on Herd on the laptop. The plan called this "safest" and said most
students do it. The hardware specification still needs writing into Chapter 4.

---

## Phase 10 — Finishing the report · **Done except one figure**

| Plan | Reality |
|---|---|
| GCS Holding logo | Done |
| EPI Digital School logo | Done — on the cover |
| Screenshots | **25 captured**, consistent width and crop, numbered in a `figures/` folder |
| Hardware specification | **Not done** |
| Test count | Done — 23, stated in the report |
| Webography access dates | Done |
| Limits section | **Done** — and expanded into a module status table naming what was not built |

---

## Against the 44-day schedule

The plan allowed 44 working days. The work ran far faster because the schema in
Chapter 3 was already designed and the order of the plan was followed exactly:
database first, module 02 second, everything else after.

The four "never cut" items — **the database constraint, module 02, module 01
and the tests** — are all delivered.

Of the four items the plan listed as cuttable, in its order:

1. **Module 05 (Events)** — cut, as the plan's first choice
2. **Online deployment** — cut, demonstrating locally
3. **Report exports to PDF** — cut
4. **FullCalendar** — cut, Bootstrap tables used instead

The cuts were taken in exactly the order the plan prescribed. Nothing from the
"never cut" list was touched.

---

## What remains, in order of value

1. **Push to GitHub** — `git remote add origin <url>` then `git push -u origin master`
2. **Change the club's SMTP password** — still in plain text in that zip on your Desktop
3. **Screenshot `php artisan test`** — the last missing figure
4. **Write the hardware specification** into Chapter 4
5. If time allows: connect SMTP so confirmations are really sent
