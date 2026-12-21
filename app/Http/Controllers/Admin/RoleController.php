<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Permission matrix: which role may use which admin module.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.users.roles', [
            'roles' => Role::query()->with('permissions:id')->withCount('users')->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('group')->orderBy('id')->get()->groupBy('group'),
        ]);
    }

    public function update(Request $request, Role $role, ActivityLogger $activity): RedirectResponse
    {
        // The Super Admin role always has every permission - it cannot be edited.
        abort_if($role->slug === 'super-admin', 403);

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        $activity->log('role.updated', "Permissions of role {$role->name} updated", $role);

        return back()->with('success', "Permissions of {$role->name} saved.");
    }
}
