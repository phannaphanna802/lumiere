<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Admin panel users (Super Admin / Admin / Staff).
 */
class UserController extends Controller
{
    public function __construct(protected ActivityLogger $activity)
    {
    }

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->staff()->with('roles')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => Role::orderBy('id')->get()]);
    }

    public function store(StaffUserRequest $request): RedirectResponse
    {
        $role = $this->assignableRole($request);

        $user = DB::transaction(function () use ($request, $role) {
            $user = new User($request->safe()->only(['name', 'email', 'password']));
            $user->is_active = $request->boolean('is_active');
            $user->email_verified_at = now(); // created by a trusted administrator
            $user->save();
            $user->roles()->sync([$role->id]);

            return $user;
        });

        $this->activity->log('user.created', "Admin user {$user->email} created as {$role->name}", $user);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->isStaffMember(), 404);
        $this->authorize('update', $user);

        return view('admin.users.form', ['user' => $user->load('roles'), 'roles' => Role::orderBy('id')->get()]);
    }

    public function update(StaffUserRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaffMember(), 404);
        $this->authorize('update', $user);

        $role = $this->assignableRole($request);
        $isSelf = $request->user()->is($user);

        // Never leave the store without an active super admin.
        if ($user->isSuperAdmin() && ($role->slug !== 'super-admin' || ! $request->boolean('is_active')) && $this->isLastSuperAdmin($user)) {
            return back()->withInput()->with('error', 'This is the last active Super Admin - their role and status cannot be changed.');
        }

        DB::transaction(function () use ($request, $user, $role, $isSelf) {
            $user->fill($request->safe()->only(['name', 'email']));

            if ($request->filled('password')) {
                $user->password = $request->validated('password');
            }

            if (! $isSelf) {
                $user->is_active = $request->boolean('is_active');
            }

            $user->save();
            $user->roles()->sync([$role->id]);
        });

        $this->activity->log('user.updated', "Admin user {$user->email} updated ({$role->name})", $user);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isStaffMember(), 404);
        $this->authorize('delete', $user);

        if ($user->isSuperAdmin() && $this->isLastSuperAdmin($user)) {
            return back()->with('error', 'The last active Super Admin cannot be deleted.');
        }

        DB::transaction(function () use ($user) {
            $user->roles()->detach();
            $user->delete();
        });

        $this->activity->log('user.deleted', "Admin user {$user->email} deleted", $user);

        return back()->with('success', 'User deleted.');
    }

    protected function assignableRole(Request $request): Role
    {
        $role = Role::findOrFail($request->integer('role_id'));

        // UserPolicy::assignSuperAdmin - an Admin cannot promote anyone to Super Admin.
        if ($role->slug === 'super-admin') {
            $this->authorize('assignSuperAdmin', User::class);
        }

        return $role;
    }

    protected function isLastSuperAdmin(User $user): bool
    {
        return User::query()->where('is_active', true)->whereKeyNot($user->id)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))->doesntExist();
    }
}
