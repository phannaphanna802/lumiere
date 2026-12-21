<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Roles and permissions come from config/permissions.php.
 * Safe to run again: existing rows are updated, nothing is duplicated.
 * Role => permission assignments are only written when a role is first
 * created, so changes made in Admin > Users & Roles are not overwritten.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = collect(config('permissions.permissions'))->map(
            fn (array $meta, string $slug) => Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $meta['name'], 'group' => $meta['group']]
            )
        );

        foreach (config('permissions.roles') as $slug => $meta) {
            $role = Role::firstOrNew(['slug' => $slug]);
            $isNew = ! $role->exists;
            $role->fill(['name' => $meta['name'], 'description' => $meta['description']])->save();

            if ($isNew || $slug === 'super-admin') {
                $ids = in_array('*', $meta['permissions'], true)
                    ? $permissions->pluck('id')
                    : $permissions->only($meta['permissions'])->pluck('id');

                $role->permissions()->sync($ids->all());
            }
        }
    }
}
