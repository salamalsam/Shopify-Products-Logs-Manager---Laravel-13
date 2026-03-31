<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductActivityLog;
use App\Models\ProductSnapshot;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stores = Store::query()->orderBy('name');
        $accessible = $user->accessibleStoreIds();
        if ($accessible !== null) {
            if ($accessible->isEmpty()) {
                $stores->whereRaw('0 = 1');
            } else {
                $stores->whereIn('id', $accessible);
            }
        }
        $stores = $stores->get();

        $validated = array_merge([
            'store_id' => null,
            'product_id' => null,
            'field_path' => null,
            'date_from' => null,
            'date_to' => null,
        ], $request->validate([
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'field_path' => ['nullable', 'string', 'max:512'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]));

        $query = ProductActivityLog::query()->with(['store', 'product', 'snapshot']);

        $query = $user->constrainActivityByAssignedStores($query);

        if (! empty($validated['store_id'])) {
            $store = Store::query()->findOrFail($validated['store_id']);
            $this->authorize('view', $store);
            $query->where('store_id', $validated['store_id']);
        }

        if (! empty($validated['product_id'])) {
            $product = Product::query()->findOrFail($validated['product_id']);
            $this->authorize('view', $product->store);
            $query->where('product_id', $validated['product_id']);
        }

        if (! empty($validated['field_path'])) {
            $query->where('field_path', 'like', '%'.$validated['field_path'].'%');
        }

        if (! empty($validated['date_from'])) {
            $query->where('changed_at', '>=', $validated['date_from']);
        }
        if (! empty($validated['date_to'])) {
            $query->where('changed_at', '<=', $validated['date_to'].' 23:59:59');
        }

        $logs = $query->orderByDesc('changed_at')->paginate(40)->withQueryString();

        $products = collect();
        if (! empty($validated['store_id'])) {
            $products = Product::query()
                ->withTrashed()
                ->where('store_id', $validated['store_id'])
                ->orderBy('title')
                ->limit(500)
                ->get();
        }

        $snapshots = collect();
        if (! empty($validated['product_id'])) {
            $snapshots = ProductSnapshot::query()
                ->where('product_id', $validated['product_id'])
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
        }

        return view('activity.index', compact('logs', 'stores', 'products', 'snapshots', 'validated'));
    }
}
