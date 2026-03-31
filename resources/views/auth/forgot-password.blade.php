@extends('layouts.guest')

@section('title', 'Reset password')

@section('auth_heading', 'Reset password')
@section('auth_subheading', 'We will email you a link if an account exists')

@section('content')
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" name="email" id="email" value="{{ old('email') }}" required>
    </div>
    <button class="btn btn-primary w-100 mb-3" type="submit">Send reset link</button>
    <div class="text-center">
        <a href="{{ route('login') }}" class="small text-decoration-none text-muted">← Back to sign in</a>
    </div>
</form>
@endsection
