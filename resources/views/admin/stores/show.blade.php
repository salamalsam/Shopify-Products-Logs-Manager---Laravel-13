@extends('layouts.app')

@section('title', $store->name)

@section('page_meta')
    {{ $store->myshopify_domain }}
@endsection

@section('page_actions')
    @can('update', $store)
        <a class="btn btn-primary btn-sm" href="{{ route('stores.edit', $store) }}"><i class="bi bi-pencil me-1"></i>Edit</a>
    @endcan
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('activity.index', ['store_id' => $store->id]) }}"><i class="bi bi-clock-history me-1"></i>Activity</a>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    @if($store->status === 'active')
        <span class="badge rounded-pill px-3 py-2" style="background:#d1fae5;color:#065f46;font-size:0.8rem">Active</span>
    @else
        <span class="badge bg-secondary rounded-pill px-3 py-2">Inactive</span>
    @endif
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-6 col-md-3">
        <div class="slm-stat">
            <div class="slm-stat-label">Products</div>
            <div class="slm-stat-value" style="font-size:1.75rem">{{ number_format($store->products_count) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="slm-stat">
            <div class="slm-stat-label">Activity rows</div>
            <div class="slm-stat-value" style="font-size:1.75rem">{{ number_format($store->activity_logs_count) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="slm-stat">
            <div class="slm-stat-label">Webhooks failed (7d)</div>
            <div class="slm-stat-value danger" style="font-size:1.75rem">{{ $webhookStats['failed_7d'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="slm-stat">
            <div class="slm-stat-label">Webhooks OK (7d)</div>
            <div class="slm-stat-value" style="font-size:1.75rem;color:#059669">{{ $webhookStats['processed_7d'] }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="slm-card h-100">
            <div class="slm-card-header">Connected users</div>
            <ul class="list-group list-group-flush">
                @forelse($store->users as $u)
                    <li class="list-group-item py-3">
                        <div class="fw-semibold">{{ $u->name }}</div>
                        <div class="small text-muted">{{ $u->email }} · {{ $u->role?->label }}</div>
                    </li>
                @empty
                    <li class="list-group-item"><div class="slm-empty">No direct assignments. Admins still have access.</div></li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="slm-card mb-4">
            <div class="slm-card-header">Webhook endpoint</div>
            <div class="p-4">
                <p class="small text-muted mb-2">Register this URL in Shopify for <code>products/create</code>, <code>products/update</code>, <code>products/delete</code>:</p>
                <div class="p-3 rounded font-monospace small mb-0" style="background:#f1f5f9;border:1px solid #e2e8f0;word-break:break-all">{{ url('/webhooks/shopify') }}</div>
            </div>
        </div>
        <div class="slm-card">
            <div class="slm-card-header">Latest product activity</div>
            <div class="slm-card-body slm-table-wrap">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>When</th><th>Product</th><th>Field</th></tr></thead>
                    <tbody>
                    @forelse($recentActivity as $log)
                        <tr>
                            <td class="text-nowrap small text-muted">{{ $log->changed_at->format('M j H:i') }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($log->product?->title ?? '—', 36) }}</td>
                            <td class="small"><code>{{ \Illuminate\Support\Str::limit($log->field_path, 28) }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="slm-empty">No activity yet.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
