<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/admin.css'])
    @else
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @endif
</head>
<body class="slm-guest-body">
<div class="slm-auth-panel">
    <div class="slm-auth-panel__head">
        <div class="slm-brand-mark d-inline-flex mb-3 mx-auto" style="width:48px;height:48px;font-size:1.35rem;">
            <i class="bi bi-shop-window"></i>
        </div>
        <h1>@yield('auth_heading', 'Shopify Logs Manager')</h1>
        <p>@yield('auth_subheading', 'Internal support console')</p>
    </div>
    <div class="slm-auth-panel__body">
        @if(session('status'))
            <div class="alert alert-info small mb-3">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger small mb-3">
                <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </div>
</div>
<p class="text-center text-white-50 small mt-4 mb-0" style="opacity:0.7">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
