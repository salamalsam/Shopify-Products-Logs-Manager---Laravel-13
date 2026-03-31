@extends('layouts.app')

@section('title', 'Team')

@section('page_meta')
    Internal accounts and store access.
@endsection

@section('page_actions')
    @can('create', \App\Models\User::class)
        <a class="btn btn-primary btn-sm" href="{{ route('users.create') }}"><i class="bi bi-person-plus me-1"></i>Add user</a>
    @endcan
@endsection

@section('content')
<div class="slm-card">
    <div class="slm-table-wrap">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th>User</th>
                <th>Role</th>
                <th>Status</th>
                <th>Stores</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $user->name }}</div>
                        <div class="small text-muted">{{ $user->email }}</div>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $user->role?->label }}</span></td>
                    <td>
                        @if($user->status === \App\Models\User::STATUS_ACTIVE)
                            <span class="badge rounded-pill" style="background:#d1fae5;color:#065f46">Active</span>
                        @else
                            <span class="badge bg-secondary rounded-pill">Inactive</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $user->stores->pluck('name')->take(2)->join(', ') }}{{ $user->stores->count() > 2 ? '…' : ($user->stores->isEmpty() ? '—' : '') }}</td>
                    <td class="text-end text-nowrap">
                        @can('update', $user)
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('users.edit', $user) }}">Edit</a>
                        @endcan
                        @can('delete', $user)
                            @if($user->id !== auth()->id())
                                <form class="d-inline" method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Deactivate this user?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-warning btn-sm" type="submit">Deactivate</button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
