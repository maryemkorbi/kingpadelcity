@extends('layouts.guest')
@section('title', 'Accès refusé')

@section('content')
<div class="text-center">
    <div class="kpc-display display-1 mb-0">403</div>
    <h1 class="h4 mb-3">Accès refusé</h1>

    <p class="text-muted mb-4">
        Cette page est réservée au personnel du club. Votre compte n'a pas le rôle
        nécessaire pour y accéder.
    </p>

    <a href="{{ url('/tableau-de-bord') }}" class="btn btn-kpc w-100">
        Retour au tableau de bord
    </a>
</div>
@endsection
