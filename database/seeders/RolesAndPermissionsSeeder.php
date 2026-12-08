<?php

namespace Database\Seeders;

use App\Models\RoleMenu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (array_keys(RoleMenu::DEFAULT_ROLE_MENUS) as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // Seed default menu matrix if empty for a role
        foreach (RoleMenu::DEFAULT_ROLE_MENUS as $roleName => $menus) {
            if (! RoleMenu::where('role_name', $roleName)->exists()) {
                foreach ($menus as $idx => $menuKey) {
                    RoleMenu::create([
                        'role_name' => $roleName,
                        'menu_key' => $menuKey,
                        'sort_order' => $idx + 1,
                    ]);
                }
            }
        }

        // Default CRM demo/initial users (password: password)
        $users = [
            ['username' => 'admin1', 'first_name' => 'System', 'last_name' => 'Admin', 'email' => 'admin@bdtickets.com', 'role' => 'Admin'],
            ['username' => 'tl1', 'first_name' => 'Sadia', 'last_name' => 'Akter', 'email' => 'tl@bdtickets.com', 'role' => 'TL'],
            ['username' => 'be1', 'first_name' => 'Nabil', 'last_name' => 'Backend', 'email' => 'backend@bdtickets.com', 'role' => 'Backend'],
            ['username' => 'agent1', 'first_name' => 'Rahim', 'last_name' => 'Uddin', 'email' => 'agent1@bdtickets.com', 'role' => 'Agent'],
            ['username' => 'agent2', 'first_name' => 'Karim', 'last_name' => 'Hasan', 'email' => 'agent2@bdtickets.com', 'role' => 'Agent'],
            ['username' => 'client1', 'first_name' => 'Client', 'last_name' => 'User', 'email' => 'client@bdtickets.com', 'role' => 'Client'],
        ];

        foreach ($users as $u) {
            $user = User::firstOrCreate(
                ['username' => $u['username']],
                [
                    'name' => trim($u['first_name'].' '.$u['last_name']),
                    'first_name' => $u['first_name'],
                    'last_name' => $u['last_name'],
                    'email' => $u['email'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'is_online' => false,
                ]
            );

            if (! $user->hasRole($u['role'])) {
                $user->syncRoles([$u['role']]);
            }
        }
    }
}
