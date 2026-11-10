# King Padel City — what is done and what is not

Maryem Korbi — status as at 10 November 2026

This document checks the delivered platform against the requirements written in
Chapter 2 of the report, one by one. It is deliberately blunt: a report that
names its own boundaries is more credible than one that implies there are none.

---

## 1. The seven phases of the work

| | Phase | What it produced |
|---|---|---|
| 0 | Environment | PostgreSQL 16 installed, full Herd replacing Herd Lite so that `pdo_pgsql` could load, XAMPP removed from the system path |
| 1–2 | Foundation | Laravel 13 on PostgreSQL, 13 migrations, the domain models — **including the exclusion constraint, written before any screen existed** |
| 2–3 | Shell and access | Seeders, French locale, Bootstrap layout on the club's own colours and typefaces, authentication with the lockout |
| 3 | Booking | Availability grid, ten-minute hold, confirmation decided by the constraint; a code review then found six defects, all corrected |
| 4 | Behind the desk | Reception planning board, walk-in booking, court blocking, cash desk with sequential receipts, management reports |
| 5 | Proof | 23 Pest tests against a real PostgreSQL database; the club's public site repointed at the platform |
| 6 | The report | Written, then rebuilt to the reference structure |
| 7 | Completion | Client records, administration, online coaching booking, the global use case diagram, the README |

Sixteen commits in all. Phase 1–2 is the one worth defending: the constraint
went into the database **before** the first screen, which is why no screen ever
had to be written defensively around it.

---

## 2. Module status

Seven of the eight specified modules are implemented.

| | Module | Status |
|---|---|---|
| 01 | Accounts and access | **Implemented** |
| 02 | Court booking | **Implemented** |
| 03 | Coaching | **Implemented** (one deviation, see §4) |
| 04 | Client records | **Implemented** |
| 05 | Events and corporate enquiries | **Not implemented** |
| 06 | Payments and receipts | **Implemented** |
| 07 | Management reports | **Implemented** (one gap, see §4) |
| 08 | Administration | **Implemented** |

---

## 3. Requirement by requirement

### Account and access — complete except e-mail

| Requirement | State |
|---|---|
| Create an account with name, telephone, e-mail and password | Done |
| Sign in, sign out | Done |
| Reset a forgotten password by e-mail | Screens done, **the message is not sent** (see §4) |
| Lock an account for 15 minutes after 5 failed attempts | Done, checked before the password is compared |
| Link a new account to an existing client record by telephone or e-mail | Done |
| Access by role: client, receptionist, manager | Done, cumulative roles |

### Client — complete except the confirmation e-mail

| Requirement | State |
|---|---|
| Consult availability across the four courts, each half hour in its own state | Done |
| Choose 60, 90 or 120 minutes | Done |
| Reserve a free slot, held for ten minutes | Done |
| See the summary and the amount payable before confirming | Done |
| Confirm a booking | Done |
| Receive a confirmation by e-mail | **Not sent** (see §4) |
| Book a coaching session | Done, with a deviation (see §4) |
| Cancel, free of charge up to 24 hours before | Done |
| Consult own bookings and membership | Done |

### Receptionist — complete

| Requirement | State |
|---|---|
| Consult the day's planning across the four courts | Done |
| Register a walk-in client from a name and a telephone number | Done |
| Reuse the existing record when the number is already known | Done, and duplicates are blocked by a unique index in the database |
| Block a court with a reason | Done |
| Mark a booking completed, absent, or cancel it | Done |
| Record a payment in cash, by card or by transfer | Done |
| Issue a numbered receipt in PDF | Done, numbers come from a database sequence |
| Consult the day's takings by method, and the amounts still due | Done |

### Manager — complete except the PDF export

| Requirement | State |
|---|---|
| Occupancy rate per court over a period | Done |
| Revenue week by week, distinguishing coaching | Done, coaching is a separate series on the chart |
| Client activity over the period | Done |
| Export a report in PDF | **Not done** (see §4) |
| Administer courts, price bands, opening hours, staff | Done, manager only |

### Non-functional requirements

| Requirement | State |
|---|---|
| Two active bookings can never overlap on the same court | Done |
| The rule refused by the **database**, not only by the code | Done — `EXCLUDE USING gist`, SQLSTATE `23P01` |
| Consistency during booking, cancellation and payment | Done, transactions |
| Expired holds released automatically | Done, scheduled command every minute |
| Clear messages when an operation is refused | Done |
| Passwords stored as hashes | Done, bcrypt |
| Role-based access on every page | Done, a client receives 403 behind the desk |
| CSRF protection on every form that changes data | Done |
| Account locked after repeated failures | Done |
| All data validated on the server, never only in the interface | Done — this was defect no. 1, found and corrected |
| Availability grid in under two seconds | Observed well under, not formally measured |
| Reports computed by a single query | Done |
| Interface entirely in French | Done |
| Club's colours and typefaces reused | Done, read from the site's own stylesheets |
| Availability readable at a glance, a colour per state | Done |
| Responsive on telephone, tablet and computer | Done, Bootstrap grid |
| Amounts in dinars with three decimals | Done, `decimal(10,3)` |
| Business rules in services, not in controllers | Done |
| Database versioned through migrations | Done, 13 migrations |
| Business rules covered by automated tests | Done, 23 Pest tests |
| History kept in version control | Done, 16 commits |

---

## 4. What is genuinely missing

Four things. Say them before anyone finds them.

**1. E-mail is not despatched.** `MAIL_MAILER=log`, so booking confirmations
and password-reset messages are written to the application log rather than
sent. The screens and the flow exist; the club's mail service was never
connected. Fixing it is a matter of filling in the SMTP settings.

**2. Module 05, events and corporate enquiries, was not built.** The tables
exist, and the four enquiry forms on the club's public site remain connected to
the club's existing mail handler, exactly as before.

**3. The PDF export of the management reports was not built.** The reports are
on screen with their charts; there is no download button. The receipts, which
are the PDF that matters commercially, are implemented.

**4. One deviation on coaching.** The requirement said the court would be
allocated automatically for a coaching session. In the delivered platform the
client chooses the coach first and then picks the slot on the same grid as any
other booking. This is a deliberate choice, and it is defensible: it keeps one
bookings table, so the session is protected by the same constraint as a court
rental, and the client keeps control of which court and which hour.

### Three limits of the demonstration, not of the code

- The platform runs on a development machine and was **not deployed** to a
  public server.
- The data is demonstration data. The four courts, the opening hours and the
  price bands reflect the club; the clients and the bookings were generated.
  No figure in Chapter 4 describes real trading.
- Concurrency was **proved, not load-tested**. The constraint is demonstrated
  by automated tests and by two browser sessions competing for the same slot.
  The platform has not been put under the fifty simultaneous users named in the
  capacity requirement.

---

## 5. The public site — read this carefully

The integration is done **in the working copy held in this repository**, at
`site-vitrine/`:

- 14 pages
- 39 booking links, all repointed at the platform's availability grid
- 0 links remaining to the rented system
- no change to any page's content, styling or photographs

**The live site at `kingpadelcity.com` has not been changed.** Checked on
10 November 2026: its *Réserver* buttons still lead to
`https://padel.kingpadelcity.com/`, the rented system. Changing that means
uploading the modified pages to the club's hosting, which is the club's
decision and not something that was done during the internship.

So the honest sentence, and the one to use in front of a jury, is: *the
integration is implemented and demonstrated on the working copy; putting it
live is a deployment step that belongs to the club.* If anyone opens
`kingpadelcity.com` during your defence and clicks *Réserver*, they will land
on the old system, so do not claim otherwise.

---

## 6. What to do next, in order of value

1. **Push to GitHub.** Create an empty repository, then
   `git remote add origin <url>` and `git push -u origin master`.
2. **Change the club's e-mail password.** `site-vitrine/mailer/config.php` in
   the zip on your Desktop holds it in plain text. It is not in this
   repository, but it is in that zip.
3. Capture the `php artisan test` output for section 4.7.2 — the only figure
   the report is still missing.
4. If there is time afterwards: connect SMTP so confirmations are really sent.
   It is the smallest change with the largest effect on how complete the
   platform looks.
