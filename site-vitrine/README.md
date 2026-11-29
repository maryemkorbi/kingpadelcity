# Site vitrine — working copy

This is the club's public site, taken from the hosting account, with one change:
**every "Réserver" link now points at the platform instead of the rented
system.**

| | Before | After |
| --- | --- | --- |
| Destination of 39 links | `https://padel.kingpadelcity.com/` | `http://localhost:8000/disponibilites` |

That is the whole integration. The site keeps its own pages, styling and
images; only the destination of the booking buttons changes. In production the
address becomes the platform's own domain.

## Changing the destination

The address is set in one place, `BOOKING_URL` in `.env` (left empty, it is
`APP_URL` followed by `/disponibilites`). One command writes it into the 39
links and touches nothing else in the pages:

```
php artisan vitrine:repoint                      # uses BOOKING_URL / APP_URL
php artisan vitrine:repoint http://king-padel-city.test/disponibilites
php artisan vitrine:repoint --check              # changes nothing, verifies the 39 links
```

The same command, run on the live site's files, repoints the links that still
lead to `padel.kingpadelcity.com`.

## Not tracked in git

- `assets/` — 81 MB of photographs belonging to the club's hosting
- `files/` — downloads served by the site
- `mailer/` — holds the live SMTP password in plain text

## Do not upload this copy to the live server

The links here point at `localhost`, which would break booking for real
visitors. This copy exists to demonstrate the integration.
