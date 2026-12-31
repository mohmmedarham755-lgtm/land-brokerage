<?php

namespace Tests\Feature\Admin;

use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Models\BuyRequest;
use App\Models\CustomerProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SellRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class AdminBuySellRequestsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    #[TestWith(['customer'])]
    #[TestWith(['staff'])]
    public function test_non_admin_roles_receive_403_for_admin_buy_and_sell_request_routes(string $roleSlug): void
    {
        $staff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();
        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::New, $staff->id);
        $sell = $this->createSellRequest($customer['profile'], RequestStatus::New, VerificationStatus::Pending, $staff->id);
        $actor = $roleSlug === 'staff' ? $staff : $customer['user'];

        $this->actingAs($actor);

        $this->get(route('admin.buy.requests.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('admin.buy.request.show', ['locale' => 'en', 'buyRequest' => $buy->id]))->assertForbidden();
        $this->patch(route('admin.buy.request.status', ['locale' => 'en', 'buyRequest' => $buy->id]), ['status' => RequestStatus::Rejected->value, '_token' => csrf_token()])->assertForbidden();
        $this->patch(route('admin.buy.request.assign', ['locale' => 'en', 'buyRequest' => $buy->id]), ['assigned_staff_id' => $staff->id, '_token' => csrf_token()])->assertForbidden();
        $this->post(route('admin.buy.request.notes.store', ['locale' => 'en', 'buyRequest' => $buy->id]), ['note' => 'Blocked', '_token' => csrf_token()])->assertForbidden();

        $this->get(route('admin.sell.requests.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('admin.sell.request.show', ['locale' => 'en', 'sellRequest' => $sell->id]))->assertForbidden();
        $this->patch(route('admin.sell.request.status', ['locale' => 'en', 'sellRequest' => $sell->id]), ['status' => RequestStatus::Rejected->value, '_token' => csrf_token()])->assertForbidden();
        $this->patch(route('admin.sell.request.verify', ['locale' => 'en', 'sellRequest' => $sell->id]), ['verification_status' => VerificationStatus::Verified->value, '_token' => csrf_token()])->assertForbidden();
        $this->patch(route('admin.sell.request.assign', ['locale' => 'en', 'sellRequest' => $sell->id]), ['assigned_staff_id' => $staff->id, '_token' => csrf_token()])->assertForbidden();
        $this->post(route('admin.sell.request.notes.store', ['locale' => 'en', 'sellRequest' => $sell->id]), ['note' => 'Blocked', '_token' => csrf_token()])->assertForbidden();
    }

    public function test_admin_without_requests_manage_permission_receives_403(): void
    {
        $admin = $this->createUserWithRole('admin');
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $permission = Permission::query()->where('slug', 'requests.manage')->firstOrFail();
        $adminRole->permissions()->detach($permission->id);

        $this->actingAs($admin)
            ->get(route('admin.buy.requests.index', ['locale' => 'en']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.sell.requests.index', ['locale' => 'en']))
            ->assertForbidden();
    }

    public function test_admin_can_list_filter_assign_update_status_and_verify_requests(): void
    {
        $admin = $this->createUserWithRole('admin', 'Admin Reviewer');
        $staff = $this->createUserWithRole('staff', 'Assigned Agent');
        $customer = $this->createCustomerWithProfile();

        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::New, null, 'Customer original requirement.');
        $sell = $this->createSellRequest($customer['profile'], RequestStatus::New, VerificationStatus::Pending, null, 'Customer original description.');

        // Filter unassigned
        $this->actingAs($admin)
            ->get(route('admin.buy.requests.index', ['locale' => 'en', 'assigned_staff_id' => 'unassigned']))
            ->assertOk()
            ->assertViewHas('buyRequests', fn ($p): bool => $p->pluck('id')->all() === [$buy->id]);

        // Assign valid staff
        $this->actingAs($admin)
            ->patch(route('admin.buy.request.assign', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'assigned_staff_id' => $staff->id,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_staff_assigned_successfully'));

        $this->assertSame($staff->id, $buy->fresh()->assigned_staff_id);

        // Reject ineligible staff assignment (customer)
        $this->actingAs($admin)
            ->patch(route('admin.buy.request.assign', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'assigned_staff_id' => $customer['user']->id,
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['assigned_staff_id']);

        // Admin status transition to rejected with internal note (preserving customer requirements)
        $this->actingAs($admin)
            ->patch(route('admin.buy.request.status', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'status' => RequestStatus::Rejected->value,
                'note' => 'Budget outside current inventory.',
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_status_updated_successfully'));

        $freshBuy = $buy->fresh();
        $this->assertSame(RequestStatus::Rejected, $freshBuy->status);
        $this->assertSame('Customer original requirement.', $freshBuy->additional_requirements);
        $this->assertStringContainsString('Budget outside current inventory.', (string) $freshBuy->internal_notes);

        // Cannot assign on terminal buy request
        $this->actingAs($admin)
            ->patch(route('admin.buy.request.assign', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'assigned_staff_id' => null,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('error', __('ui.request_cannot_assign_terminal'));

        // Admin verifies sell request and records verified_by + internal_notes without altering description
        $this->actingAs($admin)
            ->patch(route('admin.sell.request.verify', ['locale' => 'en', 'sellRequest' => $sell->id]), array_merge([
                'verification_status' => VerificationStatus::Verified->value,
                'note' => 'Deed checked at registry.',
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_verification_updated_successfully'));

        $freshSell = $sell->fresh();
        $this->assertSame(VerificationStatus::Verified, $freshSell->verification_status);
        $this->assertSame($admin->id, $freshSell->verified_by);
        $this->assertSame('Customer original description.', $freshSell->description);
        $this->assertStringContainsString('Deed checked at registry.', (string) $freshSell->internal_notes);

        // Cannot re-transition terminal verification status
        $this->actingAs($admin)
            ->patch(route('admin.sell.request.verify', ['locale' => 'en', 'sellRequest' => $sell->id]), array_merge([
                'verification_status' => VerificationStatus::Rejected->value,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('error', __('ui.request_invalid_verification_transition'));

        $this->assertSame(VerificationStatus::Verified, $sell->fresh()->verification_status);
    }

    public function test_admin_internal_notes_append_without_overwriting_existing_notes(): void
    {
        $admin = $this->createUserWithRole('admin', 'Admin Kamal');
        $customer = $this->createCustomerWithProfile();
        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::New, null, 'Customer requirements intact.');

        $this->actingAs($admin)
            ->get(route('admin.buy.requests.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->post(route('admin.buy.request.notes.store', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'note' => 'First internal review note.',
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_note_added_successfully'));

        $this->actingAs($admin)
            ->post(route('admin.buy.request.notes.store', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'note' => 'Second internal review note.',
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_note_added_successfully'));

        $fresh = $buy->fresh();
        $this->assertSame('Customer requirements intact.', $fresh->additional_requirements);
        $this->assertStringContainsString('First internal review note.', (string) $fresh->internal_notes);
        $this->assertStringContainsString('Second internal review note.', (string) $fresh->internal_notes);
    }

    /**
     * @return array{user: User, profile: CustomerProfile}
     */
    private function createCustomerWithProfile(): array
    {
        $user = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        return ['user' => $user, 'profile' => $profile];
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

    private function createBuyRequest(
        CustomerProfile $profile,
        RequestStatus $status = RequestStatus::New,
        ?int $assignedStaffId = null,
        ?string $requirements = null,
    ): BuyRequest {
        return BuyRequest::query()->create([
            'customer_profile_id' => $profile->id,
            'currency' => 'LKR',
            'purpose' => 'Residential',
            'additional_requirements' => $requirements,
            'status' => $status,
            'assigned_staff_id' => $assignedStaffId,
        ]);
    }

    private function createSellRequest(
        CustomerProfile $profile,
        RequestStatus $status = RequestStatus::New,
        VerificationStatus $verificationStatus = VerificationStatus::Pending,
        ?int $assignedStaffId = null,
        ?string $description = null,
    ): SellRequest {
        return SellRequest::query()->create([
            'customer_profile_id' => $profile->id,
            'owner_name' => 'Seller Owner',
            'contact_phone' => '+94771112222',
            'land_size' => '15.0000',
            'measurement_unit' => 'perches',
            'expected_price' => '4500000.00',
            'currency' => 'LKR',
            'description' => $description,
            'status' => $status,
            'verification_status' => $verificationStatus,
            'assigned_staff_id' => $assignedStaffId,
        ]);
    }
}
