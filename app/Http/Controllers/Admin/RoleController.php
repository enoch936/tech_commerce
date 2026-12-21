<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class RoleController extends AdminController
{
    private const FIELDS = ['name', 'slug', 'description'];

    public function index()
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->when($this->hasColumn('roles', 'created_at'), fn ($query) => $query->latest())
            ->paginate(15);

        $permissions = Schema::hasTable('permissions') ? Permission::orderBy('name')->get(['id', 'name']) : collect();

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function create()
    {
        $this->authorize('create', Role::class);

        return view('admin.roles.create', [
            'role' => new Role(),
            'permissions' => $this->permissions(),
        ]);
    }

    public function store(StoreRoleRequest $request)
    {
        $this->authorize('create', Role::class);

        $role = Role::create($this->attributes($request, 'roles', self::FIELDS));
        $this->syncPermissions($request, $role);

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(mixed $role)
    {
        $role = $this->resolve(Role::class, $role);
        $this->authorize('update', $role);

        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => $this->permissions(),
        ]);
    }

    public function update(UpdateRoleRequest $request, mixed $role)
    {
        $role = $this->resolve(Role::class, $role);
        $this->authorize('update', $role);

        $role->update($this->attributes($request, 'roles', self::FIELDS));
        $this->syncPermissions($request, $role);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(mixed $role)
    {
        $role = $this->resolve(Role::class, $role);
        $this->authorize('delete', $role);

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }

    private function permissions()
    {
        return Schema::hasTable('permissions') ? Permission::orderBy('name')->get(['id', 'name']) : collect();
    }

    private function syncPermissions(Request $request, Role $role): void
    {
        if (! method_exists($role, 'permissions') || ! Schema::hasTable('permissions')) {
            return;
        }

        $ids = Permission::whereIn('id', (array) $request->input('permissions', []))->pluck('id')->all();
        $role->permissions()->sync($ids);
    }
}
