<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreNoteRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\CustomerNote;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with('roles')->withCount('orders')->withSum('orders as lifetime_spend', 'grand_total');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            });
        }

        if ($request->filled('role')) {
            $slug = $request->string('role')->toString();
            $query->whereHas('roles', fn ($r) => $r->where('slug', $slug));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        match ($request->string('sort')->toString()) {
            'name' => $query->orderBy('name')->orderBy('id'),
            'orders' => $query->orderByDesc('orders_count')->orderByDesc('id'),
            'spend' => $query->orderByDesc('lifetime_spend')->orderByDesc('id'),
            'oldest' => $query->oldest(),
            default => $query->latest(),
        };

        $users = $query->paginate(20)->withQueryString();
        $roles = Role::query()->orderBy('name')->get(['id', 'name', 'slug']);

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function show(mixed $user)
    {
        /** @var User $user */
        $user = $this->resolve(User::class, $user);
        $this->authorize('view', $user);

        $user->load(['roles', 'addresses', 'orders' => fn ($q) => $q->latest()->limit(20)]);
        $notes = CustomerNote::query()->with('author')->where('user_id', $user->id)->latest()->get();
        $lifetimeSpend = (float) $user->orders()->whereIn('status', ['paid', 'processing', 'shipped', 'delivered'])->sum('grand_total');

        return view('admin.users.show', compact('user', 'notes', 'lifetimeSpend'));
    }

    public function edit(mixed $user)
    {
        /** @var User $user */
        $user = $this->resolve(User::class, $user);
        $this->authorize('update', $user);
        $user->load('roles');
        $roles = Role::query()->orderBy('name')->get(['id', 'name', 'slug']);

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, mixed $user): RedirectResponse
    {
        /** @var User $user */
        $user = $this->resolve(User::class, $user);
        $this->authorize('update', $user);

        $data = $request->validated();
        $oldRoleIds = $user->roles()->pluck('roles.id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();
        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles()->pluck('slug')->all(),
        ];

        $isSelf = (int) $user->id === (int) Auth::id();
        $nextActive = $isSelf ? true : $request->boolean('is_active');
        $changingRoles = false;
        $requestedRoleIds = $oldRoleIds;

        if ($request->has('roles') && $request->boolean('confirm_role_change')) {
            $requestedRoleIds = collect((array) ($data['roles'] ?? []))
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();
            $changingRoles = $requestedRoleIds !== $oldRoleIds;
        }

        if ($changingRoles) {
            $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
            $timeout = (int) config('auth.password_timeout', 900);

            if ($confirmedAt <= 0 || (time() - $confirmedAt) > $timeout) {
                $request->session()->put('url.intended', route('admin.users.edit', $user));

                return redirect()->route('password.confirm')
                    ->with('status', 'Please confirm your password before changing user roles.');
            }
        }

        $user->update([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'is_active' => $nextActive,
        ]);

        if (! $user->is_active) {
            $user->tokens()->delete();
            UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('logged_out_at')
                ->update(['logged_out_at' => now()]);
        }

        if ($changingRoles) {
            $user->roles()->sync($requestedRoleIds);
            $this->audit('user_roles_changed', $user, $old, ['roles' => $user->roles()->pluck('slug')->all()]);
        } else {
            $this->audit('user_updated', $user, $old, ['name' => $user->name, 'is_active' => $user->is_active]);
        }

        if ($isSelf && ! $request->boolean('is_active')) {
            return redirect()->route('admin.users.index')->with('error', 'Profile updated, but you cannot suspend your own account.');
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        $next = ! $user->is_active;
        $user->update(['is_active' => $next]);
        if (! $next) {
            $user->tokens()->delete();
            UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('logged_out_at')
                ->update(['logged_out_at' => now()]);
        }

        $this->audit($next ? 'user_reactivated' : 'user_suspended', $user, ['is_active' => ! $next], ['is_active' => $next]);

        return back()->with('success', $next ? 'Customer reactivated.' : 'Customer suspended.');
    }

    public function addNote(StoreNoteRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        CustomerNote::query()->create([
            'user_id' => $user->id,
            'author_id' => Auth::id(),
            'note' => trim($data['note']),
        ]);
        $this->audit('customer_note_added', $user, null, ['note_length' => strlen($data['note'])]);

        return back()->with('success', 'Support note added.');
    }

    public function destroy(Request $request, mixed $user): RedirectResponse
    {
        /** @var User $user */
        $user = $this->resolve(User::class, $user);
        $this->authorize('delete', $user);

        if ((int) $user->getKey() === (int) $request->user()->getKey()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account.');
        }

        $user->tokens()->delete();
        $this->audit('user_deleted', $user, ['email' => $user->email], null);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
