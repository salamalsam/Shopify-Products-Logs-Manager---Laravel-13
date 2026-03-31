<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\InternalAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private InternalAuditService $audit
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()->with(['role', 'stores'])->orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles = Role::query()->orderBy('name')->get();
        $stores = Store::query()->where('status', 'active')->orderBy('name')->get();

        return view('admin.users.create', compact('roles', 'stores'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'store_ids' => ['nullable', 'array'],
            'store_ids.*' => ['integer', 'exists:stores,id'],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);
        if ($role->name === Role::SUPER_ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only a super admin may assign the super admin role.');
        }

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => $validated['role_id'],
            'status' => $validated['status'],
        ]);

        if (! empty($validated['store_ids'])) {
            $user->stores()->sync(
                collect($validated['store_ids'])->mapWithKeys(fn ($id) => [(int) $id => ['assigned_by' => $request->user()->id]])->all()
            );
        }

        $this->audit->log($request->user(), 'user.created', $user);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $roles = Role::query()->orderBy('name')->get();
        $stores = Store::query()->where('status', 'active')->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'roles', 'stores'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'store_ids' => ['nullable', 'array'],
            'store_ids.*' => ['integer', 'exists:stores,id'],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);
        if ($role->name === Role::SUPER_ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only a super admin may assign the super admin role.');
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'status' => $validated['status'],
        ];
        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }
        $user->update($payload);

        $user->stores()->sync(
            collect($validated['store_ids'] ?? [])->mapWithKeys(fn ($id) => [(int) $id => ['assigned_by' => $request->user()->id]])->all()
        );

        $this->audit->log($request->user(), 'user.updated', $user);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->update(['status' => User::STATUS_INACTIVE]);
        $this->audit->log($request->user(), 'user.deactivated', $user);

        return redirect()->route('users.index')->with('success', 'User deactivated.');
    }
}
