<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's database with default roles.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles for the 'api' guard (used by Passport)
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        $user = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'api']);
        $moderator = Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'api']);

        $this->command->info('Roles creados: admin, user, moderator (guard: api)');
    }
}
