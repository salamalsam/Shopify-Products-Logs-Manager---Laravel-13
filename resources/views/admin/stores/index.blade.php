@extends('layouts.app')

@section('title', 'Stores')

@section('page_meta')
    Connected Shopify shops and assignment overview.
@endsection

@section('page_actions')
    @can('create', \App\Models\Store::class)
        <a class="btn btn-primary btn-sm" href="{{ route('stores.create') }}"><i class="bi bi-plus-lg me-1"></i>Add store</a>
    @endcan
@endsection

@section('content')
<div class="slm-card">
    <div class="slm-table-wrap">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th>Store</th>
                <th>Domain</th>
                <th>Status</th>
                <th>Team</th>
                <th class="text-end">Products</th>
                <th class="text-end">Activity</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach($stores as $store)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('stores.show', $store) }}" class="text-decoration-none" style="color:#0f172a">{{ $store->name }}</a></td>
                    <td class="small text-muted font-monospace">{{ $store->myshopify_domain }}</td>
                    <td>
                        @if($store->status === 'active')
                            <span class="badge rounded-pill" style="background:#d1fae5;color:#065f46">Active</span>
                        @else
                            <span class="badge bg-secondary rounded-pill">Inactive</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $store->users->pluck('name')->take(3)->join(', ') }}{{ $store->users->count() > 3 ? '…' : ($store->users->isEmpty() ? '—' : '') }}</td>
                    <td class="text-end small">{{ number_format($store->products_count) }}</td>
                    <td class="text-end small">{{ number_format($store->activity_logs_count) }}</td>
                    <td class="text-end text-nowrap">
                        @can('update', $store)
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('stores.edit', $store) }}">Edit</a>
                        @endcan
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $stores->links() }}</div>
@endsection
