@extends('layouts.app')
@section('title', __('kpc.nav.dashboard'))
@section('nav-dashboard', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <h1 class="mb-0">Bonjour {{ $client?->forename }}</h1>
    <a href="{{ route('availability') }}" class="btn btn-kpc">Réserver un terrain</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Réservations à venir</div>
            <div class="display-6 kpc-display">{{ $upcoming->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Séances jouées cette année</div>
            <div class="display-6 kpc-display">{{ $playedThisYear }}</div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Membre</div>
            <div class="display-6 kpc-display">
                @if ($client?->isMember())
                    Oui
                    <span class="fs-6 text-muted">
                        jusqu'au {{ $client->member_until?->format('d/m/Y') }}
                    </span>
                @else
                    Non
                @endif
            </div>
        </div>
    </div>
</div>

@if ((float) $outstanding > 0)
    <div class="alert alert-warning">
        Montant à régler à la réception :
        <strong>{{ number_format((float) $outstanding, 3, ',', ' ') }} {{ __('kpc.currency') }}</strong>
    </div>
@endif

<div class="kpc-card">
    <div class="kpc-card-header">Mes prochaines réservations</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Date</th><th>Horaire</th><th>Terrain</th><th>Coach</th>
                    <th>État</th><th class="text-end">Montant</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($upcoming as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D d M') }}</td>
                    <td>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>
                        @if ($booking->isCoaching())
                            <span class="badge badge-kpc-gold">{{ $booking->coach->full_name }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td><span class="badge badge-kpc-forest">{{ __('kpc.states.'.$booking->state) }}</span></td>
                    <td class="text-end">
                        {{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}
                    </td>
                    <td class="text-end">
                        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-kpc-outline">Détail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        Aucune réservation à venir.
                        <a href="{{ route('availability') }}">Réserver un terrain</a>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
