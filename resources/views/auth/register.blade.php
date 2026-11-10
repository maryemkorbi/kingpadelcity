@extends('layouts.guest')
@section('title', __('kpc.auth.register'))

@section('content')
<form method="POST" action="{{ route('register.store') }}">
    @csrf

    <div class="row g-2 mb-3">
        <div class="col-6">
            <label for="forename" class="form-label">{{ __('kpc.auth.forename') }}</label>
            <input id="forename" name="forename" type="text" value="{{ old('forename') }}"
                   class="form-control @error('forename') is-invalid @enderror" required autofocus>
        </div>
        <div class="col-6">
            <label for="surname" class="form-label">{{ __('kpc.auth.surname') }}</label>
            <input id="surname" name="surname" type="text" value="{{ old('surname') }}"
                   class="form-control @error('surname') is-invalid @enderror" required>
        </div>
    </div>

    <div class="mb-3">
        <label for="telephone" class="form-label">{{ __('kpc.auth.telephone') }}</label>
        <input id="telephone" name="telephone" type="tel" value="{{ old('telephone') }}"
               class="form-control @error('telephone') is-invalid @enderror" required>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('kpc.auth.email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('kpc.auth.password') }}</label>
        <input id="password" name="password" type="password"
               class="form-control @error('password') is-invalid @enderror"
               required autocomplete="new-password">
    </div>

    <div class="mb-3">
        <label for="password_confirmation" class="form-label">{{ __('kpc.auth.password_confirm') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password"
               class="form-control" required autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-kpc w-100 py-2">{{ __('kpc.auth.register_action') }}</button>

    <div class="text-center mt-3 small">
        <a href="{{ route('login') }}" class="text-decoration-none">{{ __('kpc.auth.have_account') }}</a>
    </div>
</form>
@endsection
