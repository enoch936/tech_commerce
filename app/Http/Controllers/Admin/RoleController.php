<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends AdminController
{
    public function index()
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()->with('permissions')->withCount('users')->orderBy('id')->paginate(15);
        $permissions = Permission::query()->orderBy('group')->orderBy('name')->get(['id', 'name', 'group', 'slug']);

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function create()
    {
        $this->authorize('create', Role::class);

        return view('admin.roles.create', [
            'role' => new Role,
            'permissions' => Permission::query()->orderBy('group')->orderBy('name')->get(['id', 'name', 'group', 'slug']),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->authorize('create', Role::class);
        $data = $request->validated();

        $role = Role::query()->create([
            'name' => trim($data['name']),
            'slug' => ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_default' => $request->boolean('is_default'),
        ]);

        $ids = Permission::query()->whereIn('id', (array) $request->input('permissions', []))->pluck('id')->all();
        $role->permissions()->sync($ids);
        $this->audit('role_created', $role, null, ['slug' => $role->slug, 'permissions_count' => count($ids)]);

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(mixed $role)
    {
        /** @var Role $role */
        $role = $this->resolve(Role::class, $role);
        $this->authorize('update', $role);
        $role->load('permissions');

        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => Permission::query()->orderBy('group')->orderBy('name')->get(['id', 'name', 'group', 'slug']),
        ]);
    }

    public function update(UpdateRoleRequest $request, mixed $role): RedirectResponse
    {
        /** @var Role $role */
        $role = $this->resolve(Role::class, $role);
        $this->authorize('update', $role);
        $data = $request->validated();

        $role->update([
            'name' => trim($data['name']),
            'slug' => ! empty($data['slug']) ? Str::slug($data['slug']) : $role->slug,
            'description' => $data['description'] ?? null,
            'is_default' => $request->boolean('is_default'),
        ]);

        $ids = Permission::query()->whereIn('id', (array) $request->input('permissions', []))->pluck('id')->all();
        $role->permissions()->sync($ids);
        $this->audit('role_permissions_updated', $role, null, ['slug' => $role->slug, 'permissions_count' => count($ids)]);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(mixed $role): RedirectResponse
    {
        /** @var Role $role */
        $role = $this->resolve(Role::class, $role);
        $this->authorize('delete', $role);

        if (in_array($role->slug, ['admin', 'customer'], true)) {
            return redirect()->route('admin.roles.index')->with('error', 'Core system roles cannot be deleted.');
        }

        $this->audit('role_deleted', $role, ['slug' => $role->slug], null);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
}
