@extends('layouts.app')

@section('title', 'Profile')

@section('page_meta')
    Your name, email, and password.
@endsection

@section('content')
<div class="slm-card" style="max-width: 28rem">
    <div class="slm-card-header">Account</div>
    <div class="p-4">
        <form method="post" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="name">Name</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password</label>
                <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" placeholder="Leave blank to keep">
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
            </div>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>
    </div>
</div>
@endsection
