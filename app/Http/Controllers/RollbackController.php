<?php

namespace App\Http\Controllers;

use App\Models\ProductSnapshot;
use App\Services\ProductRollbackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RollbackController extends Controller
{
    public function store(Request $request, ProductRollbackService $rollback): RedirectResponse
    {
        $request->validate([
            'snapshot_id' => ['required', 'integer', 'exists:product_snapshots,id'],
        ]);

        if (! $request->user()->canExecuteRollback()) {
            abort(403);
        }

        $snapshot = ProductSnapshot::query()->with('store')->findOrFail($request->integer('snapshot_id'));
        $this->authorize('view', $snapshot->store);

        $rollback->rollback($snapshot, $request->user());

        return redirect()
            ->route('activity.index', ['store_id' => $snapshot->store_id, 'product_id' => $snapshot->product_id])
            ->with('success', 'Product rollback completed. A new snapshot and activity entries were recorded.');
    }
}
