@extends('layouts.app')
@section('title', 'Clients')
@section('nav-clients', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h1 class="mb-0">Clients</h1>
    <form method="GET" action="{{ route('clients.index') }}" class="d-flex gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1">Rechercher</label>
            <input type="search" name="q" class="form-control" style="min-width:260px"
                   value="{{ $search }}" placeholder="Nom, téléphone ou e-mail">
        </div>
        <button class="btn btn-kpc-outline">Rechercher</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Fiches clients</div>
            <div class="display-6 kpc-display">{{ $total }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Membres</div>
            <div class="display-6 kpc-display">{{ $members }}</div>
        </div>
    </div>
</div>

<div class="kpc-card">
    <div class="kpc-card-header">
        {{ $search !== '' ? 'Résultats pour « '.$search.' »' : 'Toutes les fiches' }}
        ({{ $clients->total() }})
    </div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th class="text-center">Séances</th><th>Membre</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($clients as $client)
                <tr>
                    <td class="fw-semibold">{{ $client->full_name }}</td>
                    <td>{{ $client->telephone ?: '—' }}</td>
                    <td>{{ $client->email ?: '—' }}</td>
                    <td class="text-center">{{ $client->sessions_count }}</td>
                    <td>
                        @if ($client->isMember())
                            <span class="badge badge-kpc-gold">
                                Membre{{ $client->member_until ? ' — '.$client->member_until->format('d/m/Y') : '' }}
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('clients.show', $client) }}" class="btn btn-sm btn-kpc-outline">Fiche</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Aucune fiche ne correspond à cette recherche.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $clients->links() }}</div>

<p class="text-muted small mt-2 mb-0">
    Les doublons sont empêchés par un index unique sur l'e-mail et sur le téléphone,
    dans la base elle-même : une fiche en double ne peut pas être créée, que ce soit
    depuis l'inscription en ligne ou depuis le comptoir.
</p>

@endsection
