<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Services\InternalAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function __construct(
        private InternalAuditService $audit
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Store::class);

        $query = Store::query()->with(['users', 'creator'])->orderBy('name');
        $accessible = $request->user()->accessibleStoreIds();
        if ($accessible !== null) {
            if ($accessible->isEmpty()) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('id', $accessible);
            }
        }

        $stores = $query->withCount(['products', 'activityLogs'])->paginate(20);

        return view('admin.stores.index', compact('stores'));
    }

    public function create(): View
    {
        $this->authorize('create', Store::class);

        $users = User::query()->with('role')->where('status', User::STATUS_ACTIVE)->orderBy('name')->get();

        return view('admin.stores.create', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Store::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'myshopify_domain' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9\-]*\.myshopify\.com$/i'],
            'access_token' => ['required', 'string'],
            'api_client_secret' => ['required', 'string'],
            'status' => ['required', 'in:active,inactive'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $store = Store::query()->create([
            'name' => $validated['name'],
            'myshopify_domain' => strtolower($validated['myshopify_domain']),
            'access_token' => $validated['access_token'],
            'api_client_secret' => $validated['api_client_secret'],
            'status' => $validated['status'],
            'created_by' => $request->user()->id,
        ]);

        if (! empty($validated['user_ids'])) {
            $store->users()->sync(
                collect($validated['user_ids'])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $request->user()->id]])->all()
            );
        }

        $this->audit->log($request->user(), 'store.created', $store);

        return redirect()->route('stores.show', $store)->with('success', 'Store connected.');
    }

    public function show(Request $request, Store $store): View
    {
        $this->authorize('view', $store);

        $store->load(['users.role', 'creator']);
        $store->loadCount(['products', 'activityLogs']);
        $recentActivity = $store->activityLogs()
            ->with('product')
            ->orderByDesc('changed_at')
            ->limit(20)
            ->get();

        $webhookStats = [
            'failed_7d' => $store->webhookLogs()->where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count(),
            'processed_7d' => $store->webhookLogs()->where('status', 'processed')->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        return view('admin.stores.show', compact('store', 'recentActivity', 'webhookStats'));
    }

    public function edit(Store $store): View
    {
        $this->authorize('update', $store);

        $users = User::query()->with('role')->where('status', User::STATUS_ACTIVE)->orderBy('name')->get();

        return view('admin.stores.edit', compact('store', 'users'));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        $this->authorize('update', $store);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'myshopify_domain' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9\-]*\.myshopify\.com$/i'],
            'access_token' => ['nullable', 'string'],
            'api_client_secret' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'myshopify_domain' => strtolower($validated['myshopify_domain']),
            'status' => $validated['status'],
        ];
        if (! empty($validated['access_token'])) {
            $payload['access_token'] = $validated['access_token'];
        }
        if (! empty($validated['api_client_secret'])) {
            $payload['api_client_secret'] = $validated['api_client_secret'];
        }

        $store->update($payload);

        if ($request->user()->can('assignUsers', $store)) {
            $store->users()->sync(
                collect($validated['user_ids'] ?? [])->mapWithKeys(fn ($id) => [(int) $id => ['assigned_by' => $request->user()->id]])->all()
            );
        }

        $this->audit->log($request->user(), 'store.updated', $store);

        return redirect()->route('stores.show', $store)->with('success', 'Store updated.');
    }

    public function destroy(Request $request, Store $store): RedirectResponse
    {
        $this->authorize('delete', $store);

        $store->delete();
        $this->audit->log($request->user(), 'store.deleted', $store);

        return redirect()->route('stores.index')->with('success', 'Store removed.');
    }
}
