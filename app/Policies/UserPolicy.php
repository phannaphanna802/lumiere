<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin > Users & Roles. Only holders of "users.manage" get here (route
 * middleware); these rules add the finer points.
 */
class UserPolicy
{
    /** Only a super admin may edit another super admin. */
    public function update(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.manage') && (! $target->isSuperAdmin() || $actor->isSuperAdmin());
    }

    /** Nobody can delete themselves; super admins are deleted only by super admins. */
    public function delete(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $this->update($actor, $target);
    }

    /** Only a super admin can hand out the super-admin role. */
    public function assignSuperAdmin(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }
}
