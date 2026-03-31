<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Console') — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/admin.css'])
    @else
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @endif
</head>
<body class="slm-app">
@auth
<div class="slm-shell d-flex">
    {{-- Desktop sidebar --}}
    <aside class="slm-sidebar d-none d-lg-flex flex-column">
        <div class="slm-brand">
            <div class="d-flex align-items-center gap-3">
                <div class="slm-brand-mark flex-shrink-0">
                    <i class="bi bi-shop-window"></i>
                </div>
                <div>
                    <div class="slm-brand-title">Shopify Logs</div>
                    <div class="slm-brand-sub">Internal console</div>
                </div>
            </div>
        </div>
        <nav class="slm-nav nav flex-column">
            <a class="nav-link @if(request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
            <a class="nav-link @if(request()->routeIs('activity.*')) active @endif" href="{{ route('activity.index') }}">
                <i class="bi bi-clock-history"></i> Product activity
            </a>
            @can('viewAny', \App\Models\Store::class)
                <a class="nav-link @if(request()->routeIs('stores.*')) active @endif" href="{{ route('stores.index') }}">
                    <i class="bi bi-bag-check"></i> Stores
                </a>
            @endcan
            @can('viewAny', \App\Models\User::class)
                <a class="nav-link @if(request()->routeIs('users.*')) active @endif" href="{{ route('users.index') }}">
                    <i class="bi bi-people"></i> Team
                </a>
            @endcan
            <a class="nav-link @if(request()->routeIs('profile.*')) active @endif" href="{{ route('profile.edit') }}">
                <i class="bi bi-person-circle"></i> Profile
            </a>
        </nav>
        <div class="slm-sidebar-footer mt-auto">
            <div class="slm-user-pill">
                <div class="slm-user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="min-w-0">
                    <div class="text-white small fw-semibold text-truncate">{{ auth()->user()->name }}</div>
                    <div class="slm-user-email" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</div>
                </div>
            </div>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="slm-btn-logout" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="slm-main">
        <header class="slm-topbar d-lg-none">
            <button class="slm-menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#slmNavMobile" aria-controls="slmNavMobile">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <div class="fw-bold text-truncate" style="max-width: 60vw">@yield('title', 'Console')</div>
                @hasSection('page_meta')
                    <div class="small text-muted text-truncate" style="max-width: 70vw">@yield('page_meta')</div>
                @endif
            </div>
            <div class="w-100"></div>
        </header>
        @hasSection('page_actions')
            <div class="d-lg-none px-3 py-2 bg-white border-bottom slm-actions" style="border-color: var(--slm-border, #e2e8f0)">@yield('page_actions')</div>
        @endif

        <div class="offcanvas offcanvas-start slm-offcanvas-sidebar d-lg-none" tabindex="-1" id="slmNavMobile">
            <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
                <div class="text-white fw-bold">Menu</div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-0">
                <nav class="slm-nav nav flex-column px-2 py-3">
                    <a class="nav-link @if(request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                    <a class="nav-link @if(request()->routeIs('activity.*')) active @endif" href="{{ route('activity.index') }}"><i class="bi bi-clock-history"></i> Activity</a>
                    @can('viewAny', \App\Models\Store::class)
                        <a class="nav-link @if(request()->routeIs('stores.*')) active @endif" href="{{ route('stores.index') }}"><i class="bi bi-bag-check"></i> Stores</a>
                    @endcan
                    @can('viewAny', \App\Models\User::class)
                        <a class="nav-link @if(request()->routeIs('users.*')) active @endif" href="{{ route('users.index') }}"><i class="bi bi-people"></i> Team</a>
                    @endcan
                    <a class="nav-link @if(request()->routeIs('profile.*')) active @endif" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i> Profile</a>
                </nav>
                <div class="slm-sidebar-footer border-0">
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="slm-btn-logout" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </div>

        <header class="slm-topbar d-none d-lg-flex">
            <div>
                <h1 class="slm-page-title">@yield('title', 'Console')</h1>
                @hasSection('page_meta')
                    <div class="slm-page-meta">@yield('page_meta')</div>
                @endif
            </div>
            <div class="slm-actions">
                @yield('page_actions')
            </div>
        </header>

        <div class="slm-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('status'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>
@else
    {{-- Fallback if layout used without auth --}}
    <main class="slm-content">
        @yield('content')
    </main>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
