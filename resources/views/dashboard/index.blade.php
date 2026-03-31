@extends('layouts.app')

@section('title', 'Dashboard')

@section('page_meta')
    Overview of stores, webhooks, and recent product changes in your access scope.
@endsection

@section('content')
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-md-4">
        <div class="slm-stat">
            <div class="slm-stat-label">Stores in scope</div>
            <div class="slm-stat-value">{{ $stats['stores'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="slm-stat">
            <div class="slm-stat-label">Active users</div>
            <div class="slm-stat-value">{{ $stats['users'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="slm-stat">
            <div class="slm-stat-label">Failed webhooks (7d)</div>
            <div class="slm-stat-value danger">{{ $stats['failed_webhooks'] }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="slm-card">
            <div class="slm-card-header">Recent product changes</div>
            <div class="slm-card-body slm-table-wrap">
                <table class="table table-hover">
                    <thead><tr><th>When</th><th>Store</th><th>Product</th><th>Field</th></tr></thead>
                    <tbody>
                    @forelse($recentActivity as $log)
                        <tr>
                            <td class="text-nowrap small text-muted">{{ $log->changed_at->format('M j, H:i') }}</td>
                            <td class="small">{{ $log->store?->name }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($log->product?->title ?? '—', 40) }}</td>
                            <td class="small"><code>{{ \Illuminate\Support\Str::limit($log->field_path, 32) }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="slm-empty">No activity yet. Connect a store and receive webhooks.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="slm-card-footer">
                <a href="{{ route('activity.index') }}" class="text-decoration-none fw-semibold" style="color:#0d9488">View all activity <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="slm-card mb-4">
            <div class="slm-card-header">Stores with recent changes (7d)</div>
            <ul class="list-group list-group-flush">
                @forelse($storesWithChanges as $s)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('stores.show', $s) }}">{{ $s->name }}</a>
                        <span class="badge bg-secondary rounded-pill">{{ $s->recent_changes_count }}</span>
                    </li>
                @empty
                    <li class="list-group-item"><div class="slm-empty py-3">No recent changes.</div></li>
                @endforelse
            </ul>
        </div>
        <div class="slm-card">
            <div class="slm-card-header">Top changed fields (7d)</div>
            <ul class="list-group list-group-flush">
                @forelse($changeSummary as $row)
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <code class="small mb-0">{{ \Illuminate\Support\Str::limit($row->field_path, 48) }}</code>
                        <span class="badge bg-light text-dark border flex-shrink-0">{{ $row->c }}</span>
                    </li>
                @empty
                    <li class="list-group-item"><div class="slm-empty py-3">No data.</div></li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

@if($webhookFailures->isNotEmpty())
    <div class="slm-card slm-card--danger mt-4">
        <div class="slm-card-header"><i class="bi bi-exclamation-triangle-fill me-2"></i>Recent webhook failures</div>
        <div class="slm-card-body slm-table-wrap">
            <table class="table table-sm mb-0">
                <thead><tr><th>Time</th><th>Store</th><th>Topic</th><th>Error</th></tr></thead>
                <tbody>
                @foreach($webhookFailures as $w)
                    <tr>
                        <td class="text-nowrap small">{{ $w->created_at->format('Y-m-d H:i') }}</td>
                        <td class="small">{{ $w->store?->name ?? '—' }}</td>
                        <td class="small"><code>{{ $w->topic }}</code></td>
                        <td class="small text-danger">{{ \Illuminate\Support\Str::limit($w->error_message, 120) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
