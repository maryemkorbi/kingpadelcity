<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réservation confirmée</title>
</head>
<body style="margin:0; padding:0; background:#f4f0e8; font-family:Arial, Helvetica, sans-serif; color:#0d0d0d;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f0e8; padding:24px 0;">
    <tr>
        <td align="center">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px; width:100%; background:#ffffff; border-top:4px solid #c8a84b;">
                <tr>
                    <td style="background:#1e3a2f; color:#f4f0e8; padding:20px 28px; font-size:20px; letter-spacing:2px; font-weight:bold;">
                        KING PADEL CITY
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;">
                        <p style="margin:0 0 16px; font-size:16px;">Bonjour {{ $booking->client->forename }},</p>
                        <p style="margin:0 0 20px; line-height:1.5;">
                            Votre réservation est <strong>confirmée</strong>. Voici son récapitulatif.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; font-size:14px;">
                            <tr>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; color:#555;">Terrain</td>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; text-align:right;"><strong>{{ $booking->court->name }}</strong></td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; color:#555;">Date</td>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; text-align:right;">{{ ucfirst($booking->starts_at->translatedFormat('l j F Y')) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; color:#555;">Horaire</td>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; text-align:right;">{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</td>
                            </tr>
                            @if ($booking->coach)
                                <tr>
                                    <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; color:#555;">Coach</td>
                                    <td style="padding:8px 0; border-bottom:1px solid #e5e0d5; text-align:right;">{{ $booking->coach->full_name }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding:8px 0; color:#555;">Montant à régler à la réception</td>
                                <td style="padding:8px 0; text-align:right; font-size:16px;"><strong>{{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}</strong></td>
                            </tr>
                        </table>

                        <p style="margin:24px 0 0; line-height:1.5; font-size:13px; color:#555;">
                            Le paiement s'effectue à la réception, le jour de votre venue.
                            L'annulation est gratuite jusqu'à {{ $freeCancellation }} heures avant le début ;
                            passé ce délai, le montant reste dû.
                        </p>

                        <p style="margin:28px 0 0; text-align:center;">
                            <a href="{{ route('bookings.show', $booking) }}"
                               style="display:inline-block; background:#1e3a2f; color:#f4f0e8; text-decoration:none; padding:12px 24px; font-weight:bold;">
                                Voir ma réservation
                            </a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px; background:#f4f0e8; font-size:11px; color:#777;">
                        King Padel City — Sousse, Tunisie. Ce message a été envoyé automatiquement
                        par la plateforme de réservation du club.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
