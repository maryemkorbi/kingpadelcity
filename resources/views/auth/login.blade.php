@extends('layouts.guest')
@section('title', __('kpc.auth.login'))

@section('content')
<form method="POST" action="{{ route('login.store') }}">
    @csrf

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('kpc.auth.email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror"
               required autofocus autocomplete="username">
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('kpc.auth.password') }}</label>
        <input id="password" name="password" type="password"
               class="form-control @error('password') is-invalid @enderror"
               required autocomplete="current-password">
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember">{{ __('kpc.auth.remember') }}</label>
    </div>

    <button type="submit" class="btn btn-kpc w-100 py-2">{{ __('kpc.auth.login_action') }}</button>

    <div class="d-flex justify-content-between mt-3 small">
        <a href="{{ route('password.request') }}" class="text-decoration-none">
            {{ __('kpc.auth.forgot') }}
        </a>
        <a href="{{ route('register') }}" class="text-decoration-none">
            {{ __('kpc.auth.no_account') }}
        </a>
    </div>
</form>
@endsection
