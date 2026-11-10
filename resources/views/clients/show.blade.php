@extends('layouts.app')
@section('title', $client->full_name)
@section('nav-clients', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <div>
        <h1 class="mb-0">{{ $client->full_name }}</h1>
        <div class="text-muted small">Fiche client n° {{ $client->id }}</div>
    </div>
    <a href="{{ route('clients.index') }}" class="btn btn-kpc-outline">Retour à la liste</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="kpc-card p-3 h-100">
            <div class="fw-semibold mb-3">Coordonnées</div>
            <dl class="row mb-0 small">
                <dt class="col-5 text-muted fw-normal">Téléphone</dt><dd class="col-7">{{ $client->telephone ?: '—' }}</dd>
                <dt class="col-5 text-muted fw-normal">E-mail</dt><dd class="col-7">{{ $client->email ?: '—' }}</dd>
                <dt class="col-5 text-muted fw-normal">Compte en ligne</dt>
                <dd class="col-7">{{ $client->account ? 'Oui' : 'Non — fiche créée au comptoir' }}</dd>
                <dt class="col-5 text-muted fw-normal">Créée le</dt><dd class="col-7">{{ $client->created_at->format('d/m/Y') }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="kpc-card p-3 h-100">
            <div class="fw-semibold mb-3">Adhésion</div>
            <form method="POST" action="{{ route('clients.membership', $client) }}" class="row g-2 align-items-end">
                @csrf @method('PATCH')
                <div class="col-12 col-sm-5">
                    <div class="form-check">
                        <input type="checkbox" name="is_member" value="1" class="form-check-input"
                               id="is_member" @checked($client->is_member)>
                        <label class="form-check-label" for="is_member">Client membre</label>
                    </div>
                </div>
                <div class="col-12 col-sm-4">
                    <label class="form-label small mb-1">Valable jusqu'au</label>
                    <input type="date" name="member_until" class="form-control"
                           value="{{ $client->member_until?->toDateString() }}">
                </div>
                <div class="col-12 col-sm-3 d-grid">
                    <button class="btn btn-kpc">Enregistrer</button>
                </div>
            </form>
            <p class="text-muted small mt-3 mb-0">
                L'adhésion change le tarif appliqué aux réservations futures. Les réservations
                déjà vendues gardent le montant qui leur a été appliqué.
            </p>
        </div>
    </div>
</div>

<div class="kpc-card mb-4">
    <div class="kpc-card-header">Réservations à venir ({{ $upcoming->count() }})</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Date</th><th>Horaire</th><th>Terrain</th><th>Coach</th><th>État</th><th class="text-end">Montant</th></tr></thead>
            <tbody>
            @forelse ($upcoming as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D j M Y') }}</td>
                    <td>{{ $booking->starts_at->format('H:i') }} — {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ $booking->coach?->full_name ?: '—' }}</td>
                    <td><span class="badge badge-kpc-green">{{ __('kpc.states.'.$booking->state) }}</span></td>
                    <td class="text-end">{{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucune réservation à venir.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="kpc-card">
    <div class="kpc-card-header">Historique ({{ $past->count() }})</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Date</th><th>Horaire</th><th>Terrain</th><th>État</th><th>Reçu</th><th class="text-end">Montant</th></tr></thead>
            <tbody>
            @forelse ($past as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D j M Y') }}</td>
                    <td>{{ $booking->starts_at->format('H:i') }} — {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ __('kpc.states.'.$booking->state) }}</td>
                    <td>
                        @if ($booking->payment)
                            <span class="badge badge-kpc-gold">{{ $booking->payment->receipt_reference }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-end">{{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucun historique.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
