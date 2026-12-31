<?php

namespace Tests\Feature\Staff;

use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class StaffPropertyTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createStaff(string $email): User
    {
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();

        return User::query()->create([
            'name' => 'Staff User',
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'role_id' => $staffRole->id,
        ]);
    }

    private function validPropertyPayload(Property $property): array
    {
        return [
            'reference_number' => 'STAFF-'.uniqid(),
            'property_category_id' => $property->property_category_id,
            'city_id' => $property->city_id,
            'title' => 'Staff managed property',
            'description' => 'A valid staff property submission.',
            'address' => 'Colombo',
            'land_size' => 12.5000,
            'measurement_unit' => 'perches',
            'price' => 2500000,
            'currency' => 'LKR',
            'property_type' => 'land',
            'listing_type' => 'sale',
            'latitude' => 6.9271,
            'longitude' => 79.8612,
            'road_access' => true,
            'water_available' => true,
            'electricity_available' => true,
        ];
    }

    public function test_staff_can_access_only_assigned_property_index(): void
    {
        $staff = $this->createStaff('staff-index@example.com');
        $ownedProperty = $this->createProperty();
        $ownedProperty->assigned_staff_id = $staff->id;
        $ownedProperty->save();

        $this->actingAs($staff);

        $response = $this->get('/en/staff/properties');

        $response->assertOk();
        $response->assertSee($ownedProperty->title);
    }

    public function test_staff_cannot_view_another_staff_property(): void
    {
        $owner = $this->createStaff('staff-owner@example.com');
        $otherStaff = $this->createStaff('staff-other@example.com');
        $property = $this->createProperty();
        $property->assigned_staff_id = $owner->id;
        $property->save();

        $this->actingAs($otherStaff);

        $this->get("/en/staff/properties/{$property->id}")
            ->assertForbidden();
    }

    public function test_staff_can_create_a_draft_submission(): void
    {
        $staff = $this->createStaff('staff-create@example.com');
        $template = $this->createProperty();

        $this->actingAs($staff);
        $this->get('/en/staff/properties');

        $response = $this->post('/en/staff/properties', array_merge($this->validPropertyPayload($template), ['_token' => csrf_token()]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('properties', [
            'title' => 'Staff managed property',
            'publication_status' => 'draft',
            'ownership_verification_status' => 'pending',
            'availability_status' => 'available',
            'assigned_staff_id' => $staff->id,
            'created_by' => $staff->id,
        ]);
    }

    public function test_staff_create_rejects_invalid_listing_and_property_values(): void
    {
        $staff = $this->createStaff('staff-invalid@example.com');
        $template = $this->createProperty();
        $payload = $this->validPropertyPayload($template);
        $payload['listing_type'] = 'lease';
        $payload['property_type'] = 'unknown';
        $payload['measurement_unit'] = 'square feet';

        $this->actingAs($staff);
        $this->get('/en/staff/properties/create');

        $this->from('/en/staff/properties/create')
            ->post('/en/staff/properties', array_merge($payload, ['_token' => csrf_token()]))
            ->assertRedirect('/en/staff/properties/create')
            ->assertSessionHasErrors(['listing_type', 'property_type', 'measurement_unit']);
    }

    public function test_staff_can_edit_owned_property_without_changing_protected_fields(): void
    {
        $staff = $this->createStaff('staff-edit@example.com');
        $property = $this->createProperty();
        $property->assigned_staff_id = $staff->id;
        $property->created_by = $staff->id;
        $property->publication_status = 'pending';
        $property->ownership_verification_status = 'verified';
        $property->save();

        $payload = $this->validPropertyPayload($property);
        $payload['title'] = 'Updated by staff';
        $payload['publication_status'] = 'published';
        $payload['ownership_verification_status'] = 'rejected';
        $payload['assigned_staff_id'] = null;
        $payload['created_by'] = null;

        $this->actingAs($staff);
        $this->get('/en/staff/properties/'.$property->id.'/edit');

        $response = $this->from('/en/staff/properties/'.$property->id.'/edit')
            ->put("/en/staff/properties/{$property->id}", array_merge($payload, ['_token' => csrf_token()]));

        $response->assertSessionHasNoErrors();
        $property->refresh();
        $this->assertSame('Updated by staff', $property->title);
        $this->assertSame('pending', $property->publication_status->value);
        $this->assertSame('verified', $property->ownership_verification_status->value);
        $this->assertSame($staff->id, $property->assigned_staff_id);
        $this->assertSame($staff->id, $property->created_by);
    }

    public function test_staff_cannot_edit_another_staff_property(): void
    {
        $owner = $this->createStaff('staff-owner-edit@example.com');
        $otherStaff = $this->createStaff('staff-other-edit@example.com');
        $property = $this->createProperty();
        $property->assigned_staff_id = $owner->id;
        $property->save();

        $this->actingAs($otherStaff);
        $this->get('/en/staff/properties');

        $this->put("/en/staff/properties/{$property->id}", array_merge([
            'title' => 'IDOR attempt',
            '_token' => csrf_token(),
        ]))->assertForbidden();
    }

    public function test_staff_can_submit_owned_property_for_admin_approval(): void
    {
        $staff = $this->createStaff('staff-submit@example.com');
        $property = $this->createProperty();
        $property->assigned_staff_id = $staff->id;
        $property->publication_status = 'draft';
        $property->save();

        $this->actingAs($staff);
        $this->get('/en/staff/properties');

        $this->post("/en/staff/properties/{$property->id}/submit-for-approval", ['_token' => csrf_token()])
            ->assertSessionHas('success');

        $property->refresh();
        $this->assertSame('pending', $property->publication_status->value);
    }

    public function test_staff_cannot_publish_property(): void
    {
        $staff = $this->createStaff('staff-publish@example.com');
        $property = $this->createProperty();
        $property->assigned_staff_id = $staff->id;
        $property->publication_status = 'draft';
        $property->save();

        $this->actingAs($staff);
        $this->get('/en/staff/properties');

        $this->post("/en/staff/properties/{$property->id}/publish", ['_token' => csrf_token()])
            ->assertSessionHas('error');

        $property->refresh();
        $this->assertSame('draft', $property->publication_status->value);
    }

    public function test_admin_and_customer_cannot_access_staff_property_routes(): void
    {
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'customer-access@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-access@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'role_id' => $adminRole->id,
        ]);

        $this->actingAs($customer)
            ->get('/en/staff/properties')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/en/staff/properties')
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_locale_login(): void
    {
        $this->get('/en/staff/properties')
            ->assertRedirect('/en/login');
    }

    public function test_staff_create_rejects_empty_required_payload(): void
    {
        $staff = $this->createStaff('staff-empty@example.com');

        $this->actingAs($staff);
        $this->get('/en/staff/properties/create');

        $this->post('/en/staff/properties', array_merge([], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'reference_number',
                'property_category_id',
                'city_id',
                'title',
                'description',
                'address',
                'land_size',
                'measurement_unit',
                'price',
                'property_type',
                'listing_type',
            ]);
    }
}
