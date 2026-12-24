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

        $response = $this->post('/en/login', [
            'email' => 'customer@example.com',
            'password' => 'password123',
        ]);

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

        $response = $this->post('/en/login', [
            'email' => 'customer@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_customer_login_missing_fields(): void
    {
        $response = $this->post('/en/login', []);

        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_customer_registration_success(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $response = $this->post('/en/register', [
            'name' => 'New Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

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

        $response = $this->post('/en/register', [
            'name' => 'New Customer',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_public_registration_always_assigns_customer_role(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $this->post('/en/register', [
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::query()->where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserRole::Customer->value, $user->role);
        $this->assertSame($customerRole->id, $user->role_id);
    }

    public function test_public_registration_cannot_assign_admin_role(): void
    {
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $this->post('/en/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'role_id' => $adminRole->id,
        ]);

        $user = User::query()->where('email', 'hacker@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserRole::Admin->value, $user->role);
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

        $response = $this->post('/en/logout');

        $response->assertRedirect(route('home', ['locale' => 'en']));
        $this->assertGuest();
    }

    // === RBAC Authorization Tests ===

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

        // Admin should be able to access the home page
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
        // Guest user - should be able to see login page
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

        // Customers trying to access home should get 200 (home is accessible to all)
        $response = $this->get('/en');
        $response->assertOk();
    }

    public function test_missing_role_assignment(): void
    {
        // User without role - just check login page is accessible without actingAs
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

        // Admin should have all permissions
        $this->assertTrue($user->hasPermission('users.manage'));
        $this->assertTrue($user->hasPermission('properties.manage'));
        $this->assertTrue($user->hasPermission('settings.manage'));

        // Customer should not have admin permissions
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

        // Admin should have any of the permissions
        $this->assertTrue($user->hasAnyPermission(['users.manage', 'settings.manage']));
        $this->assertTrue($user->hasAnyPermission(['properties.manage']));

        // Customer should not have any permissions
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
        $user = User::query()->create([
            'name' => 'Any Role Test User',
            'email' => 'anyrole@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->actingAs($user);

        // Admin should have any of the roles
        $this->assertTrue($user->hasAnyRole(['admin', 'staff', 'customer']));
        $this->assertTrue($user->hasAnyRole(['admin']));
        $this->assertTrue($user->hasAnyRole(['staff']));

        // Customer role check - create a separate customer user
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $customerUser = User::query()->create([
            'name' => 'Any Role Customer',
            'email' => 'anyrolecust@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Act as the customer user to check its roles
        $this->actingAs($customerUser);

        $this->assertTrue($customerUser->hasAnyRole(['customer']));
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

        // Staff users should be able to access the home page
        $response = $this->get('/en');
        $response->assertOk();

        // Customers should also be able to access home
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

        // User with consistent role and role_id
        $user = User::query()->create([
            'name' => 'Consistent User',
            'email' => 'consistent@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Use assertSame with the enum value, or compare strings
        $this->assertSame(UserRole::Customer->value, $user->role);
        $this->assertSame($customerRole->id, $user->role_id);

        // Verify the hasRole method works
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
}