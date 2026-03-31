@extends('layouts.guest')

@section('title', 'New password')

@section('auth_heading', 'Choose a new password')
@section('auth_subheading', 'Use a strong password for your account')

@section('content')
<form method="post" action="{{ route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" name="email" id="email" value="{{ old('email', $request->email) }}" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">New password</label>
        <input class="form-control" type="password" name="password" id="password" required>
    </div>
    <div class="mb-4">
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <input class="form-control" type="password" name="password_confirmation" id="password_confirmation" required>
    </div>
    <button class="btn btn-primary w-100" type="submit">Update password</button>
</form>
@endsection
