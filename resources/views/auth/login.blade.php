@extends('layouts.guest')

@section('title', 'Sign in')

@section('auth_heading', 'Welcome back')
@section('auth_subheading', 'Sign in to the internal console')

@section('content')
<form method="post" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" name="password" id="password" required autocomplete="current-password">
    </div>
    <div class="mb-4 form-check">
        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
        <label class="form-check-label small" for="remember">Keep me signed in</label>
    </div>
    <button class="btn btn-primary w-100" type="submit">Sign in</button>
</form>
<p class="mt-4 mb-0 text-center small text-muted">
    <a href="{{ route('password.request') }}" class="text-decoration-none fw-medium" style="color:#0d9488">Forgot password?</a>
</p>
@endsection
