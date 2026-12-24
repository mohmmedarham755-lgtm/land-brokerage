<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $roleNames = [
                'admin' => 'Administrator',
                'staff' => 'Staff',
                'customer' => 'Customer',
            ];

            foreach ($roleNames as $slug => $name) {
                Role::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name],
                );
            }

            $permissions = [
                'users.manage' => 'Manage users',
                'roles.manage' => 'Manage roles and permissions',
                'properties.manage' => 'Manage properties',
                'properties.review' => 'Review property listings',
                'inquiries.manage' => 'Manage inquiries',
                'customers.manage' => 'Manage customers',
                'requests.manage' => 'Manage buyer and seller requests',
                'site_visits.manage' => 'Manage site visits',
                'finances.manage' => 'Manage financial records',
                'settings.manage' => 'Manage website settings',
            ];

            foreach ($permissions as $slug => $name) {
                Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name],
                );
            }

            $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
            $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
            $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

            $adminRole->permissions()->syncWithoutDetaching(
                Permission::query()->pluck('id'),
            );
            $staffRole->permissions()->syncWithoutDetaching(
                Permission::query()->whereIn('slug', [
                    'properties.manage',
                    'inquiries.manage',
                    'customers.manage',
                    'requests.manage',
                    'site_visits.manage',
                ])->pluck('id'),
            );

            User::query()
                ->whereNull('role_id')
                ->whereIn('role', array_keys($roleNames))
                ->get()
                ->each(function (User $user) use ($adminRole, $staffRole, $customerRole): void {
                    $role = match ($user->getRawOriginal('role')) {
                        'admin' => $adminRole,
                        'staff' => $staffRole,
                        default => $customerRole,
                    };

                    $user->forceFill(['role_id' => $role->id])->save();
                });

            $adminEmail = config('app.dev_admin_email');
            $adminPassword = config('app.dev_admin_password');

            if (is_string($adminEmail) && $adminEmail !== '' && is_string($adminPassword) && $adminPassword !== '') {
                $admin = User::query()->firstOrCreate(
                    ['email' => $adminEmail],
                    [
                        'name' => config('app.dev_admin_name', 'Development Administrator'),
                        'password' => $adminPassword,
                        'role' => 'admin',
                        'role_id' => $adminRole->id,
                    ],
                );

                if ($admin->wasRecentlyCreated) {
                    $admin->forceFill(['role_id' => $adminRole->id])->save();
                }
            }
        });
    }
}
