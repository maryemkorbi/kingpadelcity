KING PADEL CITY

Bonjour {{ $booking->client->forename }},

Votre réservation est confirmée.

Terrain : {{ $booking->court->name }}
Date    : {{ ucfirst($booking->starts_at->translatedFormat('l j F Y')) }}
Horaire : {{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}
@if ($booking->coach)
Coach   : {{ $booking->coach->full_name }}
@endif
Montant à régler à la réception : {{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}

Le paiement s'effectue à la réception, le jour de votre venue.
L'annulation est gratuite jusqu'à {{ $freeCancellation }} heures avant le début ; passé ce délai, le montant reste dû.

Voir ma réservation : {{ route('bookings.show', $booking) }}

King Padel City — Sousse, Tunisie
