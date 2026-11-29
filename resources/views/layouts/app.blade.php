<!DOCTYPE html>
<html lang="fr">
<head>@include('layouts.head')</head>
<body>

<nav class="navbar navbar-expand-lg kpc-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="{{ route('dashboard') }}">{{ __('kpc.app_name') }}</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#kpcNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="kpcNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link @yield('nav-dashboard')" href="{{ route('dashboard') }}">
                        {{ __('kpc.nav.dashboard') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @yield('nav-booking')" href="{{ route('availability') }}">
                        {{ __('kpc.nav.booking') }}
                    </a>
                </li>
                @if (auth()->user()->client_id)
                    <li class="nav-item">
                        <a class="nav-link @yield('nav-mine')" href="{{ route('bookings.index') }}">
                            Mes réservations
                        </a>
                    </li>
                @endif

                @role('receptionniste|gerant')
                    <li class="nav-item">
                        <a class="nav-link @yield('nav-planning')" href="{{ route('planning') }}">
                            {{ __('kpc.nav.planning') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @yield('nav-payments')" href="{{ route('payments.index') }}">
                            Caisse
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @yield('nav-clients')" href="{{ route('clients.index') }}">
                            {{ __('kpc.nav.clients') }}
                        </a>
                    </li>
                @endrole

                @role('gerant')
                    <li class="nav-item">
                        <a class="nav-link @yield('nav-reports')" href="{{ route('reports') }}">
                            {{ __('kpc.nav.reports') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @yield('nav-admin')" href="{{ route('admin') }}">
                            {{ __('kpc.nav.admin') }}
                        </a>
                    </li>
                @endrole
            </ul>

            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        {{ auth()->user()->name }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text small text-muted">
                                {{ auth()->user()->getRoleNames()->first() }}
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item" type="submit">
                                    {{ __('kpc.nav.logout') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container-fluid px-4 py-4">
    @include('partials.flash')
    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
