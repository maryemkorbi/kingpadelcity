@extends('layouts.guest')
@section('title', __('kpc.auth.new_password'))

@section('content')
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('kpc.auth.email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
               class="form-control @error('email') is-invalid @enderror" required readonly>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('kpc.auth.new_password') }}</label>
        <input id="password" name="password" type="password"
               class="form-control @error('password') is-invalid @enderror"
               required autofocus autocomplete="new-password">
    </div>

    <div class="mb-3">
        <label for="password_confirmation" class="form-label">{{ __('kpc.auth.password_confirm') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password"
               class="form-control" required autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-kpc w-100 py-2">{{ __('kpc.auth.new_password') }}</button>
</form>
@endsection
