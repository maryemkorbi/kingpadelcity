<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport de gestion</title>
    <style>
        @page { margin: 28px 34px 48px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #0d0d0d; }
        .head { border-bottom: 3px solid #c8a84b; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 20px; letter-spacing: 2px; font-weight: bold; color: #1e3a2f; }
        .meta { float: right; text-align: right; font-size: 10px; color: #333; }
        h1 { font-size: 15px; color: #1e3a2f; margin: 0 0 2px; }
        h2 { font-size: 12.5px; color: #1e3a2f; margin: 18px 0 6px; border-bottom: 1px solid #c8a84b; padding-bottom: 3px; }
        .period { font-size: 11px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 4px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        th { background: #1e3a2f; color: #f4f0e8; font-weight: bold; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; border-top: 2px solid #1e3a2f; background: #f4f0e8; }
        .bar-cell { width: 34%; }
        .bar { height: 9px; background: #1e3a2f; }
        .bar.gold { background: #c8a84b; }
        .bar-track { background: #eeeae0; height: 9px; width: 100%; }
        .note { font-size: 9px; color: #555; margin-top: 5px; }
        .kpis { width: 100%; margin: 6px 0 2px; }
        .kpis td { width: 25%; border: 1px solid #ddd; padding: 7px 8px; background: #faf8f3; }
        .kpis .label { font-size: 8.5px; color: #555; text-transform: uppercase; letter-spacing: .5px; }
        .kpis .value { font-size: 14px; font-weight: bold; color: #1e3a2f; }
        .badge { color: #8a6d1f; font-weight: bold; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 8.5px; color: #777; border-top: 1px solid #ddd; padding-top: 5px; }
        .footer .page:after { content: counter(page); }
        .empty { color: #777; text-align: center; padding: 12px; }
    </style>
</head>
<body>

@php
    $dt   = fn ($v) => number_format((float) $v, 3, ',', ' ').' '.__('kpc.currency');
    $maxR = max(1, (float) collect($revenue)->max(fn ($r) => (float) $r->revenue));
@endphp

<div class="footer">
    King Padel City — Rapport de gestion du {{ $from->format('d/m/Y') }} au {{ $to->format('d/m/Y') }}
    — généré le {{ $generatedAt->format('d/m/Y à H:i') }}
    <span style="float:right">Page <span class="page"></span></span>
</div>

<div class="head">
    <div class="meta">
        Généré le {{ $generatedAt->format('d/m/Y à H:i') }}<br>
        par {{ $generatedBy }}
    </div>
    <div class="brand">KING PADEL CITY</div>
    <div>Sousse, Tunisie</div>
</div>

<h1>Rapport de gestion</h1>
<div class="period">
    Période du <strong>{{ $from->translatedFormat('j F Y') }}</strong>
    au <strong>{{ $to->translatedFormat('j F Y') }}</strong>
    ({{ (int) $from->diffInDays($to) + 1 }} jours)
</div>

<table class="kpis">
    <tr>
        <td>
            <div class="label">Occupation moyenne</div>
            <div class="value">{{ number_format($totals['occupancy_pct'], 1, ',', ' ') }} %</div>
        </td>
        <td>
            <div class="label">Heures réservées</div>
            <div class="value">{{ number_format($totals['booked_hours'], 1, ',', ' ') }} h</div>
        </td>
        <td>
            <div class="label">Encaissé sur la période</div>
            <div class="value">{{ $dt($totals['revenue']) }}</div>
        </td>
        <td>
            <div class="label">dont coaching</div>
            <div class="value">{{ $dt($totals['coaching']) }}</div>
        </td>
    </tr>
</table>

<h2>1. Taux d'occupation par terrain</h2>
<table>
    <thead>
        <tr>
            <th>Terrain</th>
            <th class="num">Heures réservées</th>
            <th class="num">Heures disponibles</th>
            <th class="num">Occupation</th>
            <th class="bar-cell"></th>
        </tr>
    </thead>
    <tbody>
    @forelse ($occupancy as $row)
        <tr>
            <td>{{ $row->court_name }}</td>
            <td class="num">{{ number_format((float) $row->booked_hours, 1, ',', ' ') }} h</td>
            <td class="num">{{ number_format((float) $row->available_hours, 1, ',', ' ') }} h</td>
            <td class="num"><strong>{{ number_format((float) $row->occupancy_pct, 1, ',', ' ') }} %</strong></td>
            <td class="bar-cell">
                <div class="bar-track"><div class="bar" style="width: {{ min(100, max(0, (float) $row->occupancy_pct)) }}%"></div></div>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty">Aucun terrain actif sur la période.</td></tr>
    @endforelse
        <tr class="total">
            <td>Ensemble des terrains</td>
            <td class="num">{{ number_format($totals['booked_hours'], 1, ',', ' ') }} h</td>
            <td class="num">{{ number_format($totals['available_hours'], 1, ',', ' ') }} h</td>
            <td class="num">{{ number_format($totals['occupancy_pct'], 1, ',', ' ') }} %</td>
            <td></td>
        </tr>
    </tbody>
</table>
<div class="note">
    Occupation = heures réservées ÷ (heures d'ouverture − heures bloquées) × 100.
    Un terrain fermé pour maintenance n'est pas compté comme invendu.
</div>

<h2>2. Chiffre d'affaires encaissé par semaine</h2>
<table>
    <thead>
        <tr>
            <th>Semaine du</th>
            <th class="num">Total encaissé</th>
            <th class="num">dont coaching</th>
            <th class="bar-cell"></th>
        </tr>
    </thead>
    <tbody>
    @foreach ($revenue as $row)
        <tr>
            <td>{{ $row->label }}</td>
            <td class="num">{{ $dt($row->revenue) }}</td>
            <td class="num">{{ $dt($row->coaching) }}</td>
            <td class="bar-cell">
                <div class="bar-track">
                    <div class="bar" style="width: {{ round((float) $row->revenue / $maxR * 100, 1) }}%"></div>
                </div>
                <div class="bar-track" style="margin-top:2px">
                    <div class="bar gold" style="width: {{ round((float) $row->coaching / $maxR * 100, 1) }}%"></div>
                </div>
            </td>
        </tr>
    @endforeach
        <tr class="total">
            <td>Total de la période</td>
            <td class="num">{{ $dt($totals['revenue']) }}</td>
            <td class="num">{{ $dt($totals['coaching']) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>
<div class="note">
    Seuls les paiements réellement encaissés sont comptés : une réservation impayée ou une absence
    ne produit aucun revenu. Une semaine sans encaissement apparaît à zéro.
    Barre verte : total encaissé ; barre dorée : part du coaching.
</div>

<h2>3. Activité des clients</h2>
<table>
    <thead>
        <tr>
            <th style="width:6%">#</th>
            <th>Client</th>
            <th>Membre</th>
            <th class="num">Réservations</th>
            <th class="num">Valeur générée</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($clients as $i => $row)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $row->client }}</td>
            <td>{!! $row->is_member ? '<span class="badge">Membre</span>' : '—' !!}</td>
            <td class="num">{{ $row->bookings }}</td>
            <td class="num">{{ $dt($row->value) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty">Aucune réservation sur la période.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="note">
    Les quinze clients les plus actifs de la période, classés par nombre de réservations.
    La valeur générée est le prix auquel chaque réservation a été vendue.
</div>

</body>
</html>
