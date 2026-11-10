<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0d0d0d; }
        .head { border-bottom: 3px solid #c8a84b; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 22px; letter-spacing: 2px; font-weight: bold; color: #1e3a2f; }
        .ref { float: right; text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { text-align: left; padding: 7px 4px; border-bottom: 1px solid #ddd; }
        th { background: #1e3a2f; color: #f4f0e8; }
        .total { font-size: 16px; font-weight: bold; }
        .foot { margin-top: 36px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
    </style>
</head>
<body>

<div class="head">
    <div class="ref">
        <strong>Reçu {{ $payment->receipt_reference }}</strong><br>
        {{ $payment->paid_at->format('d/m/Y H:i') }}
    </div>
    <div class="brand">KING PADEL CITY</div>
    <div>Sousse, Tunisie</div>
</div>

<table>
    <tr><th colspan="2">Détail de la prestation</th></tr>
    <tr><td>Client</td><td>{{ $payment->booking->client->full_name }}</td></tr>
    <tr><td>Téléphone</td><td>{{ $payment->booking->client->telephone }}</td></tr>
    <tr><td>Terrain</td><td>{{ $payment->booking->court->name }}</td></tr>
    <tr><td>Date</td><td>{{ $payment->booking->starts_at->translatedFormat('l j F Y') }}</td></tr>
    <tr>
        <td>Horaire</td>
        <td>{{ $payment->booking->starts_at->format('H:i') }} – {{ $payment->booking->ends_at->format('H:i') }}</td>
    </tr>
    @if ($payment->booking->coach)
        <tr><td>Coach</td><td>{{ $payment->booking->coach->full_name }}</td></tr>
    @endif
    <tr><td>Méthode de paiement</td><td>{{ __('kpc.methods.'.$payment->method) }}</td></tr>
    <tr class="total">
        <td>Montant réglé</td>
        <td>{{ number_format((float) $payment->amount, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
    </tr>
</table>

<div class="foot">
    Reçu émis par la plateforme de réservation King Padel City.
    Les numéros de reçu sont attribués par une séquence et ne sont jamais réutilisés.
</div>

</body>
</html>
