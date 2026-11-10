@extends('layouts.app')
@section('title', 'Administration')
@section('nav-admin', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h1 class="mb-0">Administration</h1>
    <div class="text-muted small">Données de référence du club — accès réservé au gérant</div>
</div>

<ul class="nav nav-tabs mb-3" id="adminTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-courts" type="button">Terrains</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-rates" type="button">Tarifs</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-hours" type="button">Horaires</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-staff" type="button">Personnel</button></li>
</ul>

<div class="tab-content">

    {{-- ---------------------------------------------------------- Terrains --}}
    <div class="tab-pane fade show active" id="tab-courts">
        <div class="kpc-card">
            <div class="kpc-card-header">Terrains ({{ $courts->count() }})</div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr><th>Ordre</th><th>Nom</th><th>Surface</th><th>Couvert</th><th>Actif</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($courts as $court)
                        <tr>
                            <form method="POST" action="{{ route('admin.courts.update', $court) }}">
                                @csrf @method('PATCH')
                                <td style="width:90px">
                                    <input type="number" name="display_order" class="form-control form-control-sm"
                                           value="{{ $court->display_order }}" min="1" max="99">
                                </td>
                                <td><input type="text" name="name" class="form-control form-control-sm" value="{{ $court->name }}"></td>
                                <td><input type="text" name="surface" class="form-control form-control-sm" value="{{ $court->surface }}"></td>
                                <td class="text-center">
                                    <input type="checkbox" name="is_covered" value="1" class="form-check-input" @checked($court->is_covered)>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($court->is_active)>
                                </td>
                                <td class="text-end"><button class="btn btn-sm btn-kpc-outline">Enregistrer</button></td>
                            </form>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="text-muted small mt-2 mb-0">
            Un terrain désactivé disparaît de la grille de disponibilités mais conserve son historique de réservations.
        </p>
    </div>

    {{-- ------------------------------------------------------------ Tarifs --}}
    <div class="tab-pane fade" id="tab-rates">
        <div class="row g-3">
            <div class="col-12 col-xl-7">
                <div class="kpc-card">
                    <div class="kpc-card-header">Bandes tarifaires ({{ $rates->count() }})</div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr><th>Libellé</th><th>Plage horaire</th><th class="text-end">Standard</th><th class="text-end">Membre</th><th>En vigueur depuis</th></tr>
                            </thead>
                            <tbody>
                            @foreach ($rates as $rate)
                                <tr>
                                    <td>{{ $rate->label }}</td>
                                    <td>{{ \Illuminate\Support\Str::of($rate->applies_from)->substr(0, 5) }}
                                        — {{ \Illuminate\Support\Str::of($rate->applies_to)->substr(0, 5) }}</td>
                                    <td class="text-end">{{ number_format((float) $rate->standard_amount, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                                    <td class="text-end">{{ number_format((float) $rate->member_amount, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                                    <td>{{ $rate->valid_from?->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-5">
                <div class="kpc-card p-3">
                    <div class="fw-semibold mb-2">Nouveau tarif</div>
                    <p class="text-muted small">
                        Un prix n'est jamais modifié sur place. Un changement crée une nouvelle bande
                        à partir d'une date choisie : les réservations déjà vendues gardent le prix
                        qui leur a été appliqué.
                    </p>
                    <form method="POST" action="{{ route('admin.rates.store') }}" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <label class="form-label small mb-1">Libellé</label>
                            <input type="text" name="label" class="form-control" placeholder="Heures creuses" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">De</label>
                            <input type="time" name="applies_from" class="form-control" value="08:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">À</label>
                            <input type="time" name="applies_to" class="form-control" value="17:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Standard ({{ __('kpc.currency') }})</label>
                            <input type="number" step="0.001" name="standard_amount" class="form-control" value="60.000" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Membre ({{ __('kpc.currency') }})</label>
                            <input type="number" step="0.001" name="member_amount" class="form-control" value="50.000" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">En vigueur à partir du</label>
                            <input type="date" name="valid_from" class="form-control" value="{{ now()->addDay()->toDateString() }}" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button class="btn btn-kpc">Enregistrer le tarif</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ---------------------------------------------------------- Horaires --}}
    <div class="tab-pane fade" id="tab-hours">
        <form method="POST" action="{{ route('admin.hours.update') }}">
            @csrf @method('PATCH')
            <div class="kpc-card">
                <div class="kpc-card-header">Horaires d'ouverture</div>
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead><tr><th>Jour</th><th>Ouverture</th><th>Fermeture</th><th class="text-center">Fermé</th></tr></thead>
                        <tbody>
                        @foreach ($hours as $hour)
                            <tr>
                                <td style="width:160px">{{ $days[$hour->day_of_week] ?? $hour->day_of_week }}</td>
                                <td style="width:180px">
                                    <input type="time" name="hours[{{ $hour->id }}][opens_at]" class="form-control form-control-sm"
                                           value="{{ \Illuminate\Support\Str::of($hour->opens_at)->substr(0, 5) }}">
                                </td>
                                <td style="width:180px">
                                    <input type="time" name="hours[{{ $hour->id }}][closes_at]" class="form-control form-control-sm"
                                           value="{{ \Illuminate\Support\Str::of($hour->closes_at)->substr(0, 5) }}">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" name="hours[{{ $hour->id }}][is_closed]" value="1"
                                           class="form-check-input" @checked($hour->is_closed)>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-3"><button class="btn btn-kpc">Enregistrer les horaires</button></div>
        </form>
        <p class="text-muted small mt-2 mb-0">
            La grille de disponibilités et la vérification effectuée par le serveur lisent toutes
            les deux ces horaires : un créneau hors ouverture est refusé même si la requête ne
            vient pas de la grille.
        </p>
    </div>

    {{-- --------------------------------------------------------- Personnel --}}
    <div class="tab-pane fade" id="tab-staff">
        <div class="kpc-card">
            <div class="kpc-card-header">Personnel ({{ $staff->count() }})</div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>Nom</th><th>Rôle</th><th>Spécialité</th><th class="text-end">Tarif séance</th><th>État</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($staff as $member)
                        <tr>
                            <td>{{ $member->full_name }}</td>
                            <td class="text-capitalize">{{ $member->role }}</td>
                            <td>{{ $member->coach?->speciality ?? '—' }}</td>
                            <td class="text-end">
                                @if ($member->coach)
                                    {{ number_format((float) $member->coach->session_fee, 3, ',', ' ') }} {{ __('kpc.currency') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $member->active ? 'badge-kpc-green' : 'bg-secondary' }}">
                                    {{ $member->active ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.staff.toggle', $member) }}" class="m-0">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-kpc-outline">
                                        {{ $member->active ? 'Désactiver' : 'Réactiver' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@endsection
