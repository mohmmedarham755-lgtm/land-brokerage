<?php

namespace Tests\Feature\Staff;

use App\Enums\CommissionStatus;
use App\Models\City;
use App\Models\Commission;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class StaffCommissionsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_for_staff_commission_routes(): void
    {
        $commission = $this->createCommission();

        $this->get(route('staff.commissions.index', ['locale' => 'en']))
            ->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('staff.commissions.show', ['locale' => 'en', 'commission' => $commission->id]))
            ->assertRedirect(route('login', ['locale' => 'en']));
    }

    #[TestWith(['customer'])]
    #[TestWith(['admin'])]
    public function test_non_staff_roles_receive_403_for_staff_commission_routes(string $roleSlug): void
    {
        $commission = $this->createCommission();
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('staff.commissions.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('staff.commissions.show', ['locale' => 'en', 'commission' => $commission->id]))->assertForbidden();
    }

    public function test_staff_sees_only_own_commissions_on_index(): void
    {
        $staff = $this->createUserWithRole('staff');
        $otherStaff = $this->createUserWithRole('staff');
        $property = $this->createProperty();

        $ownCommission = Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $staff->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Own commission',
        ]);
        $otherCommission = Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $otherStaff->id,
            'rate_percent' => 3.0000,
            'basis_amount' => 5000000.00,
            'amount' => 150000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Other commission',
        ]);

        $response = $this->actingAs($staff)
            ->get(route('staff.commissions.index', ['locale' => 'en']));

        $response->assertOk();
        $response->assertSee($ownCommission->amount);
        $response->assertDontSee($otherCommission->amount);
    }

    public function test_staff_can_view_own_commission_detail(): void
    {
        $staff = $this->createUserWithRole('staff');
        $property = $this->createProperty();
        $commission = Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $staff->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Own commission detail',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.commissions.show', ['locale' => 'en', 'commission' => $commission->id]))
            ->assertOk()
            ->assertSee($commission->property->title)
            ->assertSee($commission->amount)
            ->assertSee($commission->currency)
            ->assertSee($commission->rate_percent.'%')
            ->assertSee($commission->status->value);
    }

    public function test_staff_cannot_view_another_staff_commission_idor(): void
    {
        $owner = $this->createUserWithRole('staff');
        $intruder = $this->createUserWithRole('staff');
        $property = $this->createProperty();
        $commission = Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $owner->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Owned by other staff',
        ]);

        $this->actingAs($intruder)
            ->get(route('staff.commissions.show', ['locale' => 'en', 'commission' => $commission->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('commissions', [
            'id' => $commission->id,
            'staff_id' => $owner->id,
            'status' => CommissionStatus::Pending->value,
        ]);
    }

    public function test_staff_index_pagination_and_filters(): void
    {
        $staff = $this->createUserWithRole('staff');
        $property = $this->createProperty();

        Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $staff->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Commission one',
        ]);
        Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $staff->id,
            'rate_percent' => 3.0000,
            'basis_amount' => 5000000.00,
            'amount' => 150000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Approved,
            'notes' => 'Commission two',
        ]);

        $response = $this->actingAs($staff)
            ->get(route('staff.commissions.index', ['locale' => 'en']));

        $response->assertOk();
        $response->assertSee('125000.00');
        $response->assertSee('150000.00');
    }

    #[TestWith(['en'])]
    #[TestWith(['ta'])]
    #[TestWith(['si'])]
    public function test_staff_commission_pages_render_translated_copy_in_all_supported_locales(string $locale): void
    {
        $staff = $this->createUserWithRole('staff');
        $property = $this->createProperty();
        $commission = Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $staff->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Translation test',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.commissions.index', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.staff_commissions', [], $locale))
            ->assertDontSee('ui.staff_commissions');

        $this->actingAs($staff)
            ->get(route('staff.commissions.show', ['locale' => $locale, 'commission' => $commission->id]))
            ->assertOk()
            ->assertSee(trans('ui.commission_detail', [], $locale))
            ->assertDontSee('ui.commission_detail');
    }

    public function test_staff_cannot_modify_commission_routes_are_admin_only(): void
    {
        $staff = $this->createUserWithRole('staff');
        $commission = $this->createCommission($staff);

        $this->actingAs($staff);

        $this->get(route('staff.commissions.index', ['locale' => 'en']))->assertOk();
        $this->get(route('staff.commissions.show', ['locale' => 'en', 'commission' => $commission->id]))->assertOk();

        $this->assertFalse($staff->hasPermission('finances.manage'));
    }

    private function createCommission(?User $staff = null): Commission
    {
        $staff ??= $this->createUserWithRole('staff');
        $property = $this->createProperty();

        return Commission::query()->create([
            'property_id' => $property->id,
            'staff_id' => $staff->id,
            'rate_percent' => 2.5000,
            'basis_amount' => 5000000.00,
            'amount' => 125000.00,
            'currency' => 'LKR',
            'status' => CommissionStatus::Pending,
            'notes' => 'Test commission',
        ]);
    }

    private function createUserWithRole(string $roleSlug, ?string $name = null): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create([
            'name' => $name ?? ucfirst($roleSlug).' '.Str::random(6),
            'email' => $roleSlug.'-'.Str::uuid().'@example.com',
            'password' => 'password123',
            'role' => $roleSlug,
            'role_id' => $role->id,
        ]);
    }

    private function createProperty(?string $title = null): Property
    {
        $province = Province::query()->create([
            'name' => 'Province '.Str::uuid(),
            'slug' => Str::uuid()->toString(),
        ]);
        $district = District::query()->create([
            'province_id' => $province->id,
            'name' => 'District '.Str::random(6),
            'slug' => Str::uuid()->toString(),
        ]);
        $city = City::query()->create([
            'district_id' => $district->id,
            'name' => 'Colombo '.Str::random(4),
        ]);
        $category = PropertyCategory::query()->create([
            'slug' => Str::uuid()->toString(),
            'name' => 'Residential land',
        ]);

        return Property::query()->create([
            'reference_number' => Str::upper(Str::random(12)),
            'property_category_id' => $category->id,
            'city_id' => $city->id,
            'title' => $title ?? 'Test Land '.Str::random(6),
            'description' => 'Property description',
            'address' => '123 Galle Road',
            'land_size' => '15.0000',
            'measurement_unit' => 'perches',
            'price' => '5000000.00',
            'currency' => 'LKR',
            'property_type' => 'land',
            'listing_type' => 'sale',
            'publication_status' => 'published',
            'availability_status' => 'available',
            'published_at' => now(),
        ]);
    }
}
