@extends('layouts.guest')
@section('title', __('kpc.auth.reset_title'))

@section('content')
<p class="small text-muted mb-3">
    Indiquez votre adresse e-mail et nous vous enverrons un lien pour choisir un nouveau mot de passe.
</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('kpc.auth.email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror" required autofocus>
    </div>

    <button type="submit" class="btn btn-kpc w-100 py-2">{{ __('kpc.auth.reset_action') }}</button>

    <div class="text-center mt-3 small">
        <a href="{{ route('login') }}" class="text-decoration-none">{{ __('kpc.auth.back_to_login') }}</a>
    </div>
</form>
@endsection
