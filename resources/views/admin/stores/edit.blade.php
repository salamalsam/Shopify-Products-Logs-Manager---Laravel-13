@extends('layouts.app')

@section('title', 'Edit store')

@section('page_meta')
    {{ $store->myshopify_domain }}
@endsection

@section('page_actions')
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('stores.show', $store) }}">View</a>
@endsection

@section('content')
<div class="slm-card" style="max-width: 48rem">
    <div class="slm-card-header">Store settings</div>
    <div class="p-4">
        <form method="post" action="{{ route('stores.update', $store) }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Display name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name', $store->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="myshopify_domain">Myshopify domain</label>
                    <input class="form-control font-monospace" id="myshopify_domain" name="myshopify_domain" value="{{ old('myshopify_domain', $store->myshopify_domain) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="access_token">New access token</label>
                    <input class="form-control font-monospace" id="access_token" name="access_token" type="password" autocomplete="off" placeholder="Leave blank to keep current">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="api_client_secret">New API secret</label>
                    <input class="form-control font-monospace" id="api_client_secret" name="api_client_secret" type="password" autocomplete="off" placeholder="Leave blank to keep current">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" @selected(old('status', $store->status)==='active')>Active</option>
                        <option value="inactive" @selected(old('status', $store->status)==='inactive')>Inactive</option>
                    </select>
                </div>
                @can('assignUsers', $store)
                    <div class="col-12">
                        <label class="form-label">Assigned users</label>
                        <select class="form-select" name="user_ids[]" multiple size="6">
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected($store->users->contains('id', $u->id))>{{ $u->name }} — {{ $u->role?->label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endcan
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                <button class="btn btn-primary" type="submit">Save changes</button>
                <a class="btn btn-outline-secondary" href="{{ route('stores.show', $store) }}">Cancel</a>
            </div>
        </form>
        @can('delete', $store)
            <div class="mt-4 pt-4 border-top">
                <p class="small text-danger mb-2">Danger zone</p>
                <form method="post" action="{{ route('stores.destroy', $store) }}" onsubmit="return confirm('Delete this store and all related audit data? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete store</button>
                </form>
            </div>
        @endcan
    </div>
</div>
@endsection
