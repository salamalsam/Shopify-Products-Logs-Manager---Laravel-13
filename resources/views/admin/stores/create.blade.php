@extends('layouts.app')

@section('title', 'Add store')

@section('page_meta')
    Encrypted credentials · same webhook URL for every shop
@endsection

@section('page_actions')
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('stores.index') }}">Cancel</a>
@endsection

@section('content')
<p class="text-muted small mb-4" style="max-width: 42rem">Use the Admin API access token and the app <strong>API client secret</strong> (used to verify webhook HMAC). Values are encrypted at rest.</p>

<div class="slm-card" style="max-width: 48rem">
    <div class="slm-card-header">Store details</div>
    <div class="p-4">
        <form method="post" action="{{ route('stores.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Display name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name') }}" required placeholder="Client — Main shop">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="myshopify_domain">Myshopify domain</label>
                    <input class="form-control font-monospace" id="myshopify_domain" name="myshopify_domain" placeholder="store.myshopify.com" value="{{ old('myshopify_domain') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="access_token">Admin API access token</label>
                    <input class="form-control font-monospace" id="access_token" name="access_token" type="password" autocomplete="off" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="api_client_secret">API client secret</label>
                    <input class="form-control font-monospace" id="api_client_secret" name="api_client_secret" type="password" autocomplete="off" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" @selected(old('status','active')==='active')>Active</option>
                        <option value="inactive" @selected(old('status')==='inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Assign team members</label>
                    <select class="form-select" name="user_ids[]" multiple size="6">
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected(collect(old('user_ids'))->contains($u->id))>{{ $u->name }} — {{ $u->role?->label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Hold <kbd class="small">Ctrl</kbd> / <kbd class="small">⌘</kbd> to select multiple.</div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button class="btn btn-primary" type="submit">Save store</button>
                <a class="btn btn-outline-secondary" href="{{ route('stores.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
