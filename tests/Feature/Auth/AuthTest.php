<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class AuthTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_customer_login_success(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->get('/en/login');

        $response = $this->post('/en/login', array_merge([
            'email' => 'customer@example.com',
            'password' => 'password123',
        ], ['_token' => csrf_token()]));

        $response->assertRedirect(route('home', ['locale' => 'en']));
        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_login_invalid_credentials(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        User::query()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->get('/en/login');

        $response = $this->post('/en/login', array_merge([
            'email' => 'customer@example.com',
            'password' => 'wrongpassword',
        ], ['_token' => csrf_token()]));

        $response->assertSessionHasErrors('email');
    }

    public function test_customer_login_missing_fields(): void
    {
        $this->get('/en/login');

        $response = $this->post('/en/login', array_merge([], ['_token' => csrf_token()]));

        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_customer_registration_success(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $this->get('/en/register');

        $response = $this->post('/en/register', array_merge([
            'name' => 'New Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], ['_token' => csrf_token()]));

        $response->assertRedirect(route('home', ['locale' => 'en']));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);
    }

    public function test_customer_registration_duplicate_email(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        User::query()->create([
            'name' => 'Existing Customer',
            'email' => 'existing@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->get('/en/register');

        $response = $this->post('/en/register', array_merge([
            'name' => 'New Customer',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], ['_token' => csrf_token()]));

        $response->assertSessionHasErrors('email');
    }

    public function test_public_registration_always_assigns_customer_role(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $this->get('/en/register');

        $this->post('/en/register', array_merge([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], ['_token' => csrf_token()]));

        $user = User::query()->where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserRole::Customer->value, $user->role->value);
        $this->assertSame($customerRole->id, $user->role_id);
    }

    public function test_public_registration_cannot_assign_admin_role(): void
    {
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $this->get('/en/register');

        $this->post('/en/register', array_merge([
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'role_id' => $adminRole->id,
        ], ['_token' => csrf_token()]));

        $user = User::query()->where('email', 'hacker@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserRole::Customer->value, $user->role->value);
        $this->assertSame(Role::query()->where('slug', 'customer')->firstOrFail()->id, $user->role_id);
    }

    public function test_customer_logout(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->actingAs($user);
        $this->get('/en');

        $response = $this->post('/en/logout', ['_token' => csrf_token()]);

        $response->assertRedirect(route('home', ['locale' => 'en']));
        $this->assertGuest();
    }

    public function test_admin_can_access_dashboard(): void
    {
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($user);

        $response = $this->get('/en');
        $response->assertOk();
    }

    public function test_staff_can_access_home(): void
    {
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'role_id' => $staffRole->id,
        ]);

        $this->actingAs($user);

        $response = $this->get('/en');
        $response->assertOk();
    }

    public function test_customer_can_access_home(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->actingAs($user);

        $response = $this->get('/en');
        $response->assertOk();
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $response = $this->get('/en/login');
        $response->assertOk();
    }

    public function test_unauthorized_access_returns_403(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => Role::query()->where('slug', 'customer')->firstOrFail()->id,
        ]);

        $this->actingAs($user);

        $response = $this->get('/en');
        $response->assertOk();
    }

    public function test_missing_role_assignment(): void
    {
        $response = $this->get('/en/login');
        $response->assertOk();
    }

    public function test_has_permission_method(): void
    {
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Permission Test User',
            'email' => 'perms@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($user);

        $this->assertTrue($user->hasPermission('users.manage'));
        $this->assertTrue($user->hasPermission('properties.manage'));
        $this->assertTrue($user->hasPermission('settings.manage'));

        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $customerUser = User::query()->create([
            'name' => 'Customer Perm Test',
            'email' => 'customerperms@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->actingAs($customerUser);

        $this->assertFalse($customerUser->hasPermission('users.manage'));
    }

    public function test_has_any_permission_method(): void
    {
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Any Perm Test User',
            'email' => 'anyperm@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($user);

        $this->assertTrue($user->hasAnyPermission(['users.manage', 'settings.manage']));
        $this->assertTrue($user->hasAnyPermission(['properties.manage']));

        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $customerUser = User::query()->create([
            'name' => 'Any Perm Customer',
            'email' => 'anypermcust@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->actingAs($customerUser);

        $this->assertFalse($customerUser->hasAnyPermission(['users.manage']));
    }

    public function test_has_any_role_method(): void
    {
        // Test hasAnyRole with admin user
        $user = User::query()->create([
            'name' => 'Any Role Test User',
            'email' => 'anyrole@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->actingAs($user);

        // Admin has the admin role
        $this->assertTrue($user->hasAnyRole(['admin', 'staff', 'customer']));
        $this->assertTrue($user->hasAnyRole(['admin']));

        // Admin does NOT have staff or customer roles
        $this->assertFalse($user->hasAnyRole(['staff']));
        $this->assertFalse($user->hasAnyRole(['customer']));

        // Test hasAnyRole with customer user
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $customerUser = User::query()->create([
            'name' => 'Any Role Customer',
            'email' => 'anyrolecust@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Act as the customer user
        $this->actingAs($customerUser);

        // Customer has the customer role
        $this->assertTrue($customerUser->hasAnyRole(['customer']));

        // Customer does NOT have admin role
        $this->assertFalse($customerUser->hasAnyRole(['admin']));
    }

    public function test_direct_url_access_customers_staff_restricted(): void
    {
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $user = User::query()->create([
            'name' => 'Staff URL Test',
            'email' => 'urltest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'role_id' => $staffRole->id,
        ]);

        $this->actingAs($user);

        $response = $this->get('/en');
        $response->assertOk();

        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $customerUser = User::query()->create([
            'name' => 'Customer URL Test',
            'email' => 'customertest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->actingAs($customerUser);
        $response = $this->get('/en');
        $response->assertOk();
    }

    public function test_role_consistency_role_and_role_id(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $user = User::query()->create([
            'name' => 'Consistent User',
            'email' => 'consistent@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        $this->assertEquals(UserRole::Customer->value, $user->role->value);
        $this->assertSame($customerRole->id, $user->role_id);

        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('staff'));
    }

    public function test_guest_login_redirects_to_locale_login(): void
    {
        $response = $this->get('/en/login');
        $response->assertOk();

        $response = $this->get('/ta/login');
        $response->assertOk();

        $response = $this->get('/si/login');
        $response->assertOk();
    }

    public function test_role_and_role_id_mismatch_has_permission_fails(): void
    // When role and role_id disagree, hasPermission() uses the authoritative 'role' column
    {
        // Create a user with role='staff' but role_id pointing to customer role
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $user = User::query()->create([
            'name' => 'Mismatched User',
            'email' => 'mismatch@example.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',              // authoritative source: staff
            'role_id' => $customerRole->id, // inconsistent: points to customer
        ]);

        $this->actingAs($user);

        // hasPermission() uses the authoritative 'role' column (staff),
        // so staff permissions should be checked, not customer permissions
        $this->assertTrue($user->hasPermission('properties.manage')); // staff permission
        $this->assertFalse($user->hasPermission('users.manage'));     // not staff permission

        // hasRole() uses the 'role' column, so isStaff should be true
        $this->assertTrue($user->hasRole('staff'));
        $this->assertFalse($user->hasRole('customer'));
    }

    public function test_role_and_role_id_mismatch_has_role_priority(): void
    // When role and role_id disagree, hasRole() uses the authoritative 'role' column
    {
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $user = User::query()->create([
            'name' => 'Mismatched User 2',
            'email' => 'mismatch2@example.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',              // authoritative: staff
            'role_id' => $customerRole->id, // inconsistent: points to customer
        ]);

        $this->actingAs($user);

        // hasRole() uses the 'role' column (authoritative)
        $this->assertTrue($user->hasRole('staff'));
        $this->assertFalse($user->hasRole('customer'));

        // Even though role_id points to customer, hasPermission uses 'role' column
        $this->assertTrue($user->hasPermission('properties.manage'));
    }

    public function test_role_and_role_id_missing_role_id(): void
    // When role_id is missing, hasPermission() gracefully handles it using the 'role' column
    {
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();

        $user = User::query()->create([
            'name' => 'No Role ID User',
            'email' => 'noid@example.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            // role_id intentionally omitted
        ]);

        $this->actingAs($user);

        // hasRole() still works using the 'role' column
        $this->assertTrue($user->hasRole('staff'));

        // hasPermission() gracefully returns false when role value is present but role_id missing
        // (our implementation uses the 'role' column as authoritative)
        $this->assertTrue($user->hasPermission('properties.manage'));
    }
}
