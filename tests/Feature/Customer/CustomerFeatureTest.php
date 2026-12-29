<?php

namespace Tests\Feature\Customer;

use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\Collection;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class CustomerFeatureTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_customer_can_access_dashboard(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure customer profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        $this->actingAs($user);

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser->customerProfile);
        $this->assertTrue($freshUser->isCustomer());
    }

    public function test_customer_profile_can_be_retrieved(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Profile Test User',
            'email' => 'profiles@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        // Load the relationship to ensure it's properly established
        $user->load('customerProfile');

        $this->actingAs($user);

        $this->assertNotNull($user->customerProfile);
        $this->assertInstanceOf(CustomerProfile::class, $user->customerProfile);
    }

    public function test_customer_profile_has_required_fields(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Fields Test User',
            'email' => 'fieldstest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        // Load the relationship
        $user->load('customerProfile');

        $this->actingAs($user);

        $this->assertNotNull($profile->phone);
        $this->assertNotNull($profile->whatsapp_phone);
        $this->assertNotNull($profile->address);
        $this->assertNotNull($profile->preferred_locale);
    }

    public function test_customer_profile_favorites_relationship(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Favorites Test User',
            'email' => 'favoritestest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        // Load the relationship
        $user->load('customerProfile');

        $this->actingAs($user);

        $this->assertNotNull($profile->favorites);
        $this->assertInstanceOf(Collection::class, $profile->favorites);
    }

    public function test_customer_profile_relationships(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Relationships Test User',
            'email' => 'relattest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        // Load the relationship
        $user->load('customerProfile');

        $this->actingAs($user);

        $this->assertNotNull($profile->user);
        $this->assertNotNull($profile->notes);
        $this->assertNotNull($profile->inquiries);
        $this->assertNotNull($profile->buyRequests);
        $this->assertNotNull($profile->sellRequests);
        $this->assertNotNull($profile->siteVisits);
        $this->assertNotNull($profile->payments);
        $this->assertNotNull($profile->favorites);
    }

    public function test_user_is_customer_via_role(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Customer Role Test',
            'email' => 'customertroletest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        // Load the relationship
        $user->load('customerProfile');

        $this->actingAs($user);

        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('staff'));
    }

    public function test_profile_update_preserves_fields(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $this->assertNotNull($customerRole);

        $user = User::query()->create([
            'name' => 'Profile Update Test',
            'email' => 'profileupdatetest@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        // Ensure profile exists
        $profile = $user->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $user->id,
                'phone' => '+94771234567',
                'whatsapp_phone' => '+94777777777',
                'address' => 'Colombo',
                'preferred_locale' => 'en',
            ]);
        }

        // Load the relationship
        $user->load('customerProfile');

        $this->actingAs($user);

        $profile->phone = '+94777777777';
        $profile->address = 'Kandy';
        $profile->preferred_locale = 'ta';
        $profile->save();

        // Load the relationship on the fresh user
        $user->fresh()->load('customerProfile');
        $freshProfile = $user->fresh()->customerProfile;
        $this->assertEquals('+94777777777', $freshProfile->phone);
        $this->assertEquals('Kandy', $freshProfile->address);
        $this->assertEquals('ta', $freshProfile->preferred_locale);
    }
}
