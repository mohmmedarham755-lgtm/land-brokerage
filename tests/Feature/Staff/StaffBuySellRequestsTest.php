<?php

namespace Tests\Feature\Staff;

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

class StaffBuySellRequestsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    #[TestWith(['customer'])]
    #[TestWith(['admin'])]
    public function test_non_staff_roles_receive_403_for_staff_request_routes(string $roleSlug): void
    {
        $staff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();
        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::New, $staff->id);
        $sell = $this->createSellRequest($customer['profile'], RequestStatus::New, $staff->id);
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('staff.buy.requests.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('staff.buy.request.show', ['locale' => 'en', 'buyRequest' => $buy->id]))->assertForbidden();
        $this->patch(route('staff.buy.request.status', ['locale' => 'en', 'buyRequest' => $buy->id]), ['status' => RequestStatus::Reviewing->value, '_token' => csrf_token()])->assertForbidden();
        $this->post(route('staff.buy.request.notes.store', ['locale' => 'en', 'buyRequest' => $buy->id]), ['note' => 'Blocked', '_token' => csrf_token()])->assertForbidden();

        $this->get(route('staff.sell.requests.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('staff.sell.request.show', ['locale' => 'en', 'sellRequest' => $sell->id]))->assertForbidden();
        $this->patch(route('staff.sell.request.status', ['locale' => 'en', 'sellRequest' => $sell->id]), ['status' => RequestStatus::Reviewing->value, '_token' => csrf_token()])->assertForbidden();
        $this->post(route('staff.sell.request.notes.store', ['locale' => 'en', 'sellRequest' => $sell->id]), ['note' => 'Blocked', '_token' => csrf_token()])->assertForbidden();
    }

    public function test_staff_without_requests_manage_permission_receives_403(): void
    {
        $staff = $this->createUserWithRole('staff');
        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $permission = Permission::query()->where('slug', 'requests.manage')->firstOrFail();
        $staffRole->permissions()->detach($permission->id);

        $this->actingAs($staff)
            ->get(route('staff.buy.requests.index', ['locale' => 'en']))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('staff.sell.requests.index', ['locale' => 'en']))
            ->assertForbidden();
    }

    public function test_staff_can_only_access_assigned_buy_and_sell_requests(): void
    {
        $staff = $this->createUserWithRole('staff');
        $otherStaff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();

        $myBuy = $this->createBuyRequest($customer['profile'], RequestStatus::New, $staff->id);
        $otherBuy = $this->createBuyRequest($customer['profile'], RequestStatus::New, $otherStaff->id);
        $unassignedBuy = $this->createBuyRequest($customer['profile'], RequestStatus::New, null);

        $mySell = $this->createSellRequest($customer['profile'], RequestStatus::New, $staff->id);
        $otherSell = $this->createSellRequest($customer['profile'], RequestStatus::New, $otherStaff->id);
        $unassignedSell = $this->createSellRequest($customer['profile'], RequestStatus::New, null);

        $this->actingAs($staff)
            ->get(route('staff.buy.requests.index', ['locale' => 'en']))
            ->assertOk()
            ->assertViewHas('buyRequests', fn ($p): bool => $p->pluck('id')->all() === [$myBuy->id]);

        $this->actingAs($staff)
            ->get(route('staff.sell.requests.index', ['locale' => 'en']))
            ->assertOk()
            ->assertViewHas('sellRequests', fn ($p): bool => $p->pluck('id')->all() === [$mySell->id]);

        foreach ([$otherBuy, $unassignedBuy] as $blockedBuy) {
            $this->actingAs($staff)->get(route('staff.buy.request.show', ['locale' => 'en', 'buyRequest' => $blockedBuy->id]))->assertForbidden();
            $this->actingAs($staff)->patch(route('staff.buy.request.status', ['locale' => 'en', 'buyRequest' => $blockedBuy->id]), ['status' => RequestStatus::Reviewing->value, '_token' => csrf_token()])->assertForbidden();
            $this->actingAs($staff)->post(route('staff.buy.request.notes.store', ['locale' => 'en', 'buyRequest' => $blockedBuy->id]), ['note' => 'Nope', '_token' => csrf_token()])->assertForbidden();
        }

        foreach ([$otherSell, $unassignedSell] as $blockedSell) {
            $this->actingAs($staff)->get(route('staff.sell.request.show', ['locale' => 'en', 'sellRequest' => $blockedSell->id]))->assertForbidden();
            $this->actingAs($staff)->patch(route('staff.sell.request.status', ['locale' => 'en', 'sellRequest' => $blockedSell->id]), ['status' => RequestStatus::Reviewing->value, '_token' => csrf_token()])->assertForbidden();
            $this->actingAs($staff)->post(route('staff.sell.request.notes.store', ['locale' => 'en', 'sellRequest' => $blockedSell->id]), ['note' => 'Nope', '_token' => csrf_token()])->assertForbidden();
        }
    }

    #[TestWith(['new', 'reviewing'])]
    #[TestWith(['reviewing', 'matched'])]
    #[TestWith(['reviewing', 'closed'])]
    public function test_staff_can_execute_permitted_transitions_and_ignores_tampered_fields(string $from, string $to): void
    {
        $staff = $this->createUserWithRole('staff', 'Agent Perera');
        $otherStaff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();

        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::from($from), $staff->id, 'Customer requirement.');
        $sell = $this->createSellRequest($customer['profile'], RequestStatus::from($from), $staff->id, 'Customer description.');

        $this->actingAs($staff)
            ->get(route('staff.buy.requests.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->patch(route('staff.buy.request.status', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'status' => $to,
                'note' => 'Moved buy request.',
                'assigned_staff_id' => $otherStaff->id,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_status_updated_successfully'));

        $freshBuy = $buy->fresh();
        $this->assertSame($to, $freshBuy->status->value);
        $this->assertSame($staff->id, $freshBuy->assigned_staff_id);
        $this->assertSame('Customer requirement.', $freshBuy->additional_requirements);
        $this->assertStringContainsString('Moved buy request.', (string) $freshBuy->internal_notes);

        $this->actingAs($staff)
            ->patch(route('staff.sell.request.status', ['locale' => 'en', 'sellRequest' => $sell->id]), array_merge([
                'status' => $to,
                'note' => 'Moved sell request.',
                'assigned_staff_id' => $otherStaff->id,
                'verification_status' => VerificationStatus::Verified->value,
                'verified_by' => $staff->id,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('success', __('ui.request_status_updated_successfully'));

        $freshSell = $sell->fresh();
        $this->assertSame($to, $freshSell->status->value);
        $this->assertSame($staff->id, $freshSell->assigned_staff_id);
        $this->assertSame(VerificationStatus::Pending, $freshSell->verification_status);
        $this->assertNull($freshSell->verified_by);
        $this->assertSame('Customer description.', $freshSell->description);
        $this->assertStringContainsString('Moved sell request.', (string) $freshSell->internal_notes);
    }

    #[TestWith(['new', 'matched'])]
    #[TestWith(['new', 'closed'])]
    #[TestWith(['new', 'rejected'])]
    #[TestWith(['reviewing', 'rejected'])]
    #[TestWith(['matched', 'closed'])]
    #[TestWith(['matched', 'rejected'])]
    #[TestWith(['closed', 'reviewing'])]
    #[TestWith(['rejected', 'reviewing'])]
    public function test_staff_cannot_execute_disallowed_or_admin_only_transitions(string $from, string $to): void
    {
        $staff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();

        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::from($from), $staff->id);
        $sell = $this->createSellRequest($customer['profile'], RequestStatus::from($from), $staff->id);

        $this->actingAs($staff)
            ->get(route('staff.buy.requests.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->patch(route('staff.buy.request.status', ['locale' => 'en', 'buyRequest' => $buy->id]), array_merge([
                'status' => $to,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('error', __('ui.staff_request_invalid_transition'));

        $this->actingAs($staff)
            ->patch(route('staff.sell.request.status', ['locale' => 'en', 'sellRequest' => $sell->id]), array_merge([
                'status' => $to,
            ], ['_token' => csrf_token()]))
            ->assertSessionHas('error', __('ui.staff_request_invalid_transition'));

        $this->assertSame($from, $buy->fresh()->status->value);
        $this->assertSame($from, $sell->fresh()->status->value);
    }

    #[TestWith(['en'])]
    #[TestWith(['ta'])]
    #[TestWith(['si'])]
    public function test_staff_request_pages_render_translated_copy_in_all_locales(string $locale): void
    {
        $staff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();
        $buy = $this->createBuyRequest($customer['profile'], RequestStatus::New, $staff->id);
        $sell = $this->createSellRequest($customer['profile'], RequestStatus::New, $staff->id);

        $this->actingAs($staff)
            ->get(route('staff.buy.requests.index', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.staff_buy_requests_title', [], $locale))
            ->assertDontSee('ui.staff_buy_requests_title');

        $this->actingAs($staff)
            ->get(route('staff.buy.request.show', ['locale' => $locale, 'buyRequest' => $buy->id]))
            ->assertOk()
            ->assertSee(trans('ui.request_internal_notes', [], $locale))
            ->assertDontSee('ui.request_internal_notes');

        $this->actingAs($staff)
            ->get(route('staff.sell.requests.index', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.staff_sell_requests_title', [], $locale))
            ->assertDontSee('ui.staff_sell_requests_title');

        $this->actingAs($staff)
            ->get(route('staff.sell.request.show', ['locale' => $locale, 'sellRequest' => $sell->id]))
            ->assertOk()
            ->assertSee(trans('ui.request_internal_notes', [], $locale))
            ->assertDontSee('ui.request_internal_notes');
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
            'purpose' => 'Investment',
            'additional_requirements' => $requirements,
            'status' => $status,
            'assigned_staff_id' => $assignedStaffId,
        ]);
    }

    private function createSellRequest(
        CustomerProfile $profile,
        RequestStatus $status = RequestStatus::New,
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
            'verification_status' => VerificationStatus::Pending,
            'assigned_staff_id' => $assignedStaffId,
        ]);
    }
}
