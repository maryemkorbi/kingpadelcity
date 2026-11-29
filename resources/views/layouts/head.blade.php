<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', __('kpc.app_name')) — {{ __('kpc.app_name') }}</title>
{{-- Served by the platform itself, so the interface works without Internet access. --}}
<link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('css/kpc.css') }}" rel="stylesheet">
