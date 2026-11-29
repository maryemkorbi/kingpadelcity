@extends('layouts.app')
@section('title', __('kpc.nav.dashboard'))
@section('nav-dashboard', 'active')

@section('content')

<h1 class="mb-4">{{ __('kpc.nav.dashboard') }}</h1>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Réservations aujourd'hui</div>
            <div class="display-6 kpc-display">{{ $bookingsToday }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Cette semaine</div>
            <div class="display-6 kpc-display">{{ $bookingsWeek }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Clients actifs</div>
            <div class="display-6 kpc-display">{{ $clients }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Encaissé aujourd'hui</div>
            <div class="display-6 kpc-display">
                {{ number_format((float) $takingsToday, 3, ',', ' ') }}
                <span class="fs-6 text-muted">{{ __('kpc.currency') }}</span>
            </div>
        </div>
    </div>
</div>

@if ($unpaid > 0)
    <div class="alert alert-warning">
        <strong>{{ $unpaid }}</strong> réservation(s) dont le montant reste à encaisser
        (séances terminées, absences et annulations tardives).
        <a href="{{ route('payments.index') }}" class="alert-link">Ouvrir la caisse</a>
    </div>
@endif

<div class="kpc-card">
    <div class="kpc-card-header">Prochaines réservations</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Horaire</th>
                    <th>Terrain</th>
                    <th>Client</th>
                    <th>Coach</th>
                    <th>État</th>
                    <th class="text-end">Montant</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($nextBookings as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D d M') }}</td>
                    <td>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ $booking->client->full_name }}</td>
                    <td>
                        @if ($booking->isCoaching())
                            <span class="badge badge-kpc-gold">{{ $booking->coach->full_name }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-kpc-forest">
                            {{ __('kpc.states.'.$booking->state) }}
                        </span>
                    </td>
                    <td class="text-end">
                        {{ number_format((float) $booking->rate_applied, 3, ',', ' ') }}
                        {{ __('kpc.currency') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        Aucune réservation à venir.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
