@extends('layouts.app')
@section('title', 'Rapports')
@section('nav-reports', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h1 class="mb-0">Rapports de gestion</h1>
    <form method="GET" action="{{ route('reports') }}" class="d-flex gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1">Du</label>
            <input type="date" name="from" class="form-control" value="{{ $from->toDateString() }}">
        </div>
        <div>
            <label class="form-label small mb-1">Au</label>
            <input type="date" name="to" class="form-control" value="{{ $to->toDateString() }}">
        </div>
        <button class="btn btn-kpc-outline">Afficher</button>
        <a class="btn btn-kpc"
           href="{{ route('reports.pdf', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">
            Exporter en PDF
        </a>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="kpc-card h-100">
            <div class="kpc-card-header">Taux d'occupation par terrain</div>
            <div class="p-3">
                <canvas id="occupancyChart" height="190"></canvas>
                <table class="table table-sm mt-3 mb-0">
                    <thead>
                        <tr><th>Terrain</th><th class="text-end">Heures réservées</th><th class="text-end">Heures disponibles</th><th class="text-end">Occupation</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($occupancy as $row)
                        <tr>
                            <td>{{ $row->court_name }}</td>
                            <td class="text-end">{{ $row->booked_hours }} h</td>
                            <td class="text-end">{{ $row->available_hours }} h</td>
                            <td class="text-end"><strong>{{ $row->occupancy_pct }} %</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <p class="small text-muted mt-2 mb-0">
                    Occupation = heures réservées ÷ (heures d'ouverture − heures bloquées) × 100.
                    Un terrain fermé pour maintenance n'est pas compté comme invendu.
                </p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="kpc-card h-100">
            <div class="kpc-card-header">Chiffre d'affaires encaissé par semaine</div>
            <div class="p-3">
                <canvas id="revenueChart" height="190"></canvas>
                <p class="small text-muted mt-3 mb-0">
                    Seuls les paiements réellement encaissés sont comptés : une réservation
                    impayée ou une absence ne produit aucun revenu.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="kpc-card">
    <div class="kpc-card-header">Activité des clients</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>Client</th><th>Membre</th><th class="text-end">Réservations</th><th class="text-end">Valeur</th></tr>
            </thead>
            <tbody>
            @forelse ($clients as $row)
                <tr>
                    <td>{{ $row->client }}</td>
                    <td>{!! $row->is_member ? '<span class="badge badge-kpc-gold">Membre</span>' : '<span class="text-muted">—</span>' !!}</td>
                    <td class="text-end">{{ $row->bookings }}</td>
                    <td class="text-end">{{ number_format((float) $row->value, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Aucune donnée sur la période.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const forest = '#1e3a2f', gold = '#c8a84b';

    new Chart(document.getElementById('occupancyChart'), {
        type: 'bar',
        data: {
            labels: @json(collect($occupancy)->pluck('court_name')),
            datasets: [{
                label: "Taux d'occupation (%)",
                data: @json(collect($occupancy)->pluck('occupancy_pct')),
                backgroundColor: forest,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, max: 100, ticks: { callback: v => v + ' %' } } }
        }
    });

    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: @json(collect($revenue)->pluck('label')),
            datasets: [
                {
                    label: 'Total encaissé (DT)',
                    data: @json(collect($revenue)->pluck('revenue')),
                    borderColor: forest, backgroundColor: forest, tension: .25
                },
                {
                    label: 'dont coaching (DT)',
                    data: @json(collect($revenue)->pluck('coaching')),
                    borderColor: gold, backgroundColor: gold, tension: .25
                }
            ]
        },
        options: { scales: { y: { beginAtZero: true } } }
    });
</script>
@endpush

@endsection
