<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $query = User::query();

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';

            $query->where(function ($query) use ($term) {
                $query->orWhere('name', 'like', $term);
                $query->orWhere('email', 'like', $term);
            });
        }

        $users = $query
            ->when($this->hasColumn('users', 'created_at'), fn ($query) => $query->latest())
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function edit(mixed $user)
    {
        $user = $this->resolve(User::class, $user);
        $this->authorize('update', $user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, mixed $user)
    {
        $user = $this->resolve(User::class, $user);
        $this->authorize('update', $user);

        $user->update($this->attributes($request, 'users', ['name', 'email', 'status', 'role'], ['is_active']));

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, mixed $user)
    {
        $user = $this->resolve(User::class, $user);
        $this->authorize('delete', $user);

        if ((int) $user->getKey() === (int) $request->user()->getKey()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
