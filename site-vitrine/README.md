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

## Not tracked in git

- `assets/` — 81 MB of photographs belonging to the club's hosting
- `files/` — downloads served by the site
- `mailer/` — holds the live SMTP password in plain text

## Do not upload this copy to the live server

The links here point at `localhost`, which would break booking for real
visitors. This copy exists to demonstrate the integration.
