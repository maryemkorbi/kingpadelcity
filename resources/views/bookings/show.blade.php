@extends('layouts.app')
@section('title', 'Réservation')
@section('nav-booking', 'active')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="kpc-card">
            <div class="kpc-card-header">
                Réservation n° {{ $booking->id }} —
                {{ __('kpc.states.'.$booking->state) }}
            </div>
            <div class="p-3">
                <dl class="row mb-0">
                    <dt class="col-5">Terrain</dt>
                    <dd class="col-7">{{ $booking->court->name }}</dd>

                    <dt class="col-5">Client</dt>
                    <dd class="col-7">{{ $booking->client->full_name }}</dd>

                    <dt class="col-5">Date</dt>
                    <dd class="col-7">{{ $booking->starts_at->translatedFormat('l j F Y') }}</dd>

                    <dt class="col-5">Horaire</dt>
                    <dd class="col-7">
                        {{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}
                    </dd>

                    @if ($booking->isCoaching())
                        <dt class="col-5">Coach</dt>
                        <dd class="col-7">{{ $booking->coach->full_name }}</dd>
                    @endif

                    <dt class="col-5">Montant</dt>
                    <dd class="col-7">
                        {{ number_format((float) $booking->rate_applied, 3, ',', ' ') }}
                        {{ __('kpc.currency') }}
                    </dd>

                    <dt class="col-5">Paiement</dt>
                    <dd class="col-7">
                        @if ($booking->payment)
                            Réglé le {{ $booking->payment->paid_at->format('d/m/Y') }}
                            ({{ __('kpc.methods.'.$booking->payment->method) }})
                            — reçu {{ $booking->payment->receipt_reference }}
                        @else
                            <span class="text-muted">À régler à la réception</span>
                        @endif
                    </dd>
                </dl>
            </div>
        </div>

        @if (in_array($booking->state, ['held', 'confirmed']) && $booking->starts_at->isFuture())
            <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="mt-3">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger w-100">Annuler la réservation</button>
                <p class="small text-muted mt-2 mb-0">
                    Annulation gratuite jusqu'à
                    {{ \App\Services\BookingService::FREE_CANCELLATION_HOURS }} heures avant le début.
                    Passé ce délai, le montant reste dû.
                </p>
            </form>
        @endif

        <a href="{{ route('bookings.index') }}" class="btn btn-link mt-2">Mes réservations</a>
    </div>
</div>

@endsection
