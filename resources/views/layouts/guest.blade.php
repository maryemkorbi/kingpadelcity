<!DOCTYPE html>
<html lang="fr">
<head>@include('layouts.head')</head>
<body>
<div class="kpc-auth-wrap">
    <div class="kpc-auth-card">
        <div class="text-center mb-4">
            <div class="kpc-auth-title">{{ __('kpc.app_name') }}</div>
            <div class="text-muted small">{{ __('kpc.tagline') }}</div>
        </div>

        @include('partials.flash')

        @yield('content')
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
