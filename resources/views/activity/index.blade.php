@extends('layouts.app')

@section('title', 'Product activity')

@section('page_meta')
    Audit trail with before / after values. Filter by store, product, field, or date.
@endsection

@section('content')
<div class="slm-card mb-4">
    <div class="slm-card-header"><i class="bi bi-funnel me-2"></i>Filters</div>
    <div class="p-4">
        <form class="row g-3 align-items-end" method="get" action="{{ route('activity.index') }}">
            <div class="col-md-3">
                <label class="form-label" for="f_store">Store</label>
                <select class="form-select" id="f_store" name="store_id">
                    <option value="">All (in scope)</option>
                    @foreach($stores as $s)
                        <option value="{{ $s->id }}" @selected(($validated['store_id'] ?? null) == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="f_product">Product</label>
                <select class="form-select" id="f_product" name="product_id">
                    <option value="">Any</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" @selected(($validated['product_id'] ?? null) == $p->id)>{{ \Illuminate\Support\Str::limit($p->title ?? ('#'.$p->shopify_product_id), 50) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="f_field">Field contains</label>
                <input class="form-control" id="f_field" name="field_path" value="{{ $validated['field_path'] ?? '' }}" placeholder="variants, tags…">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="f_from">From</label>
                <input class="form-control" type="date" id="f_from" name="date_from" value="{{ $validated['date_from'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="f_to">To</label>
                <input class="form-control" type="date" id="f_to" name="date_to" value="{{ $validated['date_to'] ?? '' }}">
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline-secondary" href="{{ route('activity.index') }}">Clear</a>
            </div>
        </form>
    </div>
</div>

@if(isset($validated['product_id']) && $validated['product_id'] && $snapshots->isNotEmpty())
    <div class="slm-card mb-4">
        <div class="slm-card-header"><i class="bi bi-arrow-counterclockwise me-2"></i>Snapshots · rollback</div>
        <div class="p-3 p-md-0">
            <div class="slm-table-wrap">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Time</th><th>Event</th><th>Title</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @foreach($snapshots as $snap)
                        <tr>
                            <td class="text-nowrap small text-muted">{{ $snap->created_at->format('Y-m-d H:i') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $snap->source_event }}</span></td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($snap->title ?? '—', 40) }}</td>
                            <td class="text-end">
                                @if($snap->isRollbackable() && auth()->user()->canExecuteRollback())
                                    <form class="d-inline" method="post" action="{{ route('rollback.store') }}" onsubmit="return confirm('Rollback this product in Shopify from this snapshot?');">
                                        @csrf
                                        <input type="hidden" name="snapshot_id" value="{{ $snap->id }}">
                                        <button class="btn btn-outline-danger btn-sm" type="submit">Rollback</button>
                                    </form>
                                @elseif(!$snap->isRollbackable())
                                    <span class="small text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="slm-card-footer small text-muted">
            Rollback sends a filtered payload to the Admin API. Metafields, inventory, and channels may not match the snapshot.
        </div>
    </div>
@endif

<div class="slm-card">
    <div class="slm-card-header">Change log</div>
    <div class="slm-table-wrap">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Changed</th>
                <th>Store</th>
                <th>Product</th>
                <th>Field</th>
                <th>Type</th>
                <th>Previous</th>
                <th>New</th>
            </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap small text-muted">{{ $log->changed_at->format('M j, H:i:s') }}</td>
                    <td class="small">{{ $log->store?->name }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($log->product?->title ?? '—', 28) }}</td>
                    <td class="small"><code>{{ $log->field_path }}</code></td>
                    <td class="small">
                        {{ $log->change_type }}
                        @if($log->is_rollback)<span class="badge text-dark ms-1" style="background:#fde68a">rollback</span>@endif
                    </td>
                    <td class="small text-break" style="max-width:200px"><pre class="small mb-0 slm-pre">{{ \Illuminate\Support\Str::limit($log->old_value ?? '—', 500) }}</pre></td>
                    <td class="small text-break" style="max-width:200px"><pre class="small mb-0 slm-pre">{{ \Illuminate\Support\Str::limit($log->new_value ?? '—', 500) }}</pre></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="slm-empty">No rows match your filters.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
