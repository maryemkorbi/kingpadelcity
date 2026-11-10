@extends('layouts.app')
@section('title', 'Confirmer la réservation')
@section('nav-booking', 'active')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-6">

        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <span>Créneau gardé pour vous</span>
            <strong><span id="countdown">--:--</span></strong>
        </div>

        <div class="kpc-card">
            <div class="kpc-card-header">Récapitulatif</div>
            <div class="p-3">
                <dl class="row mb-0">
                    <dt class="col-5">Terrain</dt>
                    <dd class="col-7">{{ $booking->court->name }}</dd>

                    <dt class="col-5">Date</dt>
                    <dd class="col-7">{{ $booking->starts_at->translatedFormat('l j F Y') }}</dd>

                    <dt class="col-5">Horaire</dt>
                    <dd class="col-7">
                        {{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}
                    </dd>

                    <dt class="col-5">Durée</dt>
                    <dd class="col-7">{{ $booking->starts_at->diffInMinutes($booking->ends_at) }} minutes</dd>

                    @if ($booking->isCoaching())
                        <dt class="col-5">Coach</dt>
                        <dd class="col-7">{{ $booking->coach->full_name }}</dd>
                    @endif

                    <dt class="col-5">Montant à régler</dt>
                    <dd class="col-7">
                        <strong>
                            {{ number_format((float) $booking->rate_applied, 3, ',', ' ') }}
                            {{ __('kpc.currency') }}
                        </strong>
                    </dd>
                </dl>

                <div class="alert alert-light border mt-3 mb-0 small">
                    Le paiement s'effectue <strong>à la réception</strong>, le jour de votre venue.
                    Aucun paiement en ligne n'est demandé.
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('bookings.confirm.store', $booking) }}" class="mt-3">
            @csrf
            <button class="btn btn-kpc w-100 py-2">Confirmer la réservation</button>
        </form>

        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="mt-2">
            @csrf
            @method('DELETE')
            <button class="btn btn-link w-100 text-muted">Abandonner</button>
        </form>

    </div>
</div>

@push('scripts')
<script>
    (function () {
        const deadline = new Date(@json(optional($booking->held_until)->toIso8601String()));
        const label    = document.getElementById('countdown');

        function tick() {
            const left = Math.max(0, Math.floor((deadline - new Date()) / 1000));
            const m = String(Math.floor(left / 60)).padStart(2, '0');
            const s = String(left % 60).padStart(2, '0');
            label.textContent = m + ':' + s;

            if (left === 0) {
                label.textContent = 'expiré';
                window.location = @json(route('availability'));
            }
        }

        tick();
        setInterval(tick, 1000);
    })();
</script>
@endpush

@endsection
