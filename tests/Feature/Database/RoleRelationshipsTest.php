<?php

namespace Tests\Feature\Database;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

class RoleRelationshipsTest extends MySqlDatabaseTestCase
{
    public function test_users_belong_to_roles_and_roles_have_permissions(): void
    {
        $role = Role::query()->create([
            'slug' => 'staff',
            'name' => 'Staff',
        ]);
        $permission = Permission::query()->create([
            'slug' => 'properties.manage',
            'name' => 'Manage properties',
        ]);
        $role->permissions()->attach($permission);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertSame($role->id, $user->assignedRole->id);
        $this->assertSame($user->id, $role->users->sole()->id);
        $this->assertSame($permission->id, $role->permissions->sole()->id);
    }
}
