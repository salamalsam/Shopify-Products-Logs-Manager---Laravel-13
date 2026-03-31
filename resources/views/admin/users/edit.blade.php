@extends('layouts.app')

@section('title', 'Edit user')

@section('page_meta')
    {{ $user->email }}
@endsection

@section('page_actions')
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('users.index') }}">Back to team</a>
@endsection

@section('content')
<div class="slm-card" style="max-width: 44rem">
    <div class="slm-card-header">{{ $user->name }}</div>
    <div class="p-4">
        <form method="post" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">New password</label>
                    <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" placeholder="Optional">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Confirm new password</label>
                    <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role_id">Role</label>
                    <select class="form-select" id="role_id" name="role_id" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id)==$role->id)>{{ $role->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="{{ \App\Models\User::STATUS_ACTIVE }}" @selected(old('status', $user->status)===\App\Models\User::STATUS_ACTIVE)>Active</option>
                        <option value="{{ \App\Models\User::STATUS_INACTIVE }}" @selected(old('status', $user->status)===\App\Models\User::STATUS_INACTIVE)>Inactive</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Store access</label>
                    <select class="form-select" name="store_ids[]" multiple size="8">
                        @foreach($stores as $s)
                            <option value="{{ $s->id }}" @selected($user->stores->contains('id', $s->id))>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button class="btn btn-primary" type="submit">Save</button>
                <a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
