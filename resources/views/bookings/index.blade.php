@extends('layouts.app')
@section('title', 'Mes réservations')
@section('nav-booking', 'active')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Mes réservations</h1>
    <a href="{{ route('availability') }}" class="btn btn-kpc">Réserver un terrain</a>
</div>

<div class="kpc-card mb-4">
    <div class="kpc-card-header">À venir</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>Date</th><th>Horaire</th><th>Terrain</th><th>Coach</th><th>État</th><th class="text-end">Montant</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($upcoming as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D d M Y') }}</td>
                    <td>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ $booking->isCoaching() ? $booking->coach->full_name : '—' }}</td>
                    <td><span class="badge badge-kpc-forest">{{ __('kpc.states.'.$booking->state) }}</span></td>
                    <td class="text-end">{{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                    <td class="text-end">
                        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-kpc-outline">Détail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Aucune réservation à venir.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="kpc-card">
    <div class="kpc-card-header">Historique</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>Date</th><th>Horaire</th><th>Terrain</th><th>État</th><th class="text-end">Montant</th></tr>
            </thead>
            <tbody>
            @forelse ($past as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D d M Y') }}</td>
                    <td>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td><span class="badge badge-kpc-forest">{{ __('kpc.states.'.$booking->state) }}</span></td>
                    <td class="text-end">{{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Aucun historique.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
