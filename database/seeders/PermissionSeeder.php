<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions for api guard
        $permissions = [
            'manage-users',
            'manage-roles',
            'view-dashboard'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'api'
            ]);
        }

        // Get roles
        $admin = Role::where('name', 'admin')->where('guard_name', 'api')->first();
        $moderator = Role::where('name', 'moderator')->where('guard_name', 'api')->first();
        $user = Role::where('name', 'user')->where('guard_name', 'api')->first();

        if ($admin) {
            $admin->givePermissionTo(Permission::where('guard_name', 'api')->get());
            $this->command->info('Permisos asignados a admin: todos');
        }

        if ($moderator) {
            $moderator->givePermissionTo(['manage-users', 'view-dashboard']);
            $this->command->info('Permisos asignados a moderator: manage-users, view-dashboard');
        }

        if ($user) {
            $user->givePermissionTo(['view-dashboard']);
            $this->command->info('Permisos asignados a user: view-dashboard');
        }

        $this->command->info('Permisos creados y asignados correctamente (guard: api)');
    }
}