<?php

namespace Tests\Feature\Customer;

use App\Enums\MeasurementUnit;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Models\BuyRequest;
use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\Role;
use App\Models\SellRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class CustomerBuySellRequestsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_for_customer_buy_and_sell_request_routes(): void
    {
        $customer = $this->createCustomerWithProfile();
        $buyRequest = $this->createBuyRequest($customer['profile']);
        $sellRequest = $this->createSellRequest($customer['profile']);

        $this->get(route('customer.buy.requests.index', ['locale' => 'en']))->assertRedirect(route('login', ['locale' => 'en']));
        $this->post(route('customer.buy.request.store', ['locale' => 'en']), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('customer.buy.request.show', ['locale' => 'en', 'buyRequest' => $buyRequest->id]))->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('customer.buy.request.close', ['locale' => 'en', 'buyRequest' => $buyRequest->id]), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));

        $this->get(route('customer.sell.requests.index', ['locale' => 'en']))->assertRedirect(route('login', ['locale' => 'en']));
        $this->post(route('customer.sell.request.store', ['locale' => 'en']), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('customer.sell.request.show', ['locale' => 'en', 'sellRequest' => $sellRequest->id]))->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('customer.sell.request.close', ['locale' => 'en', 'sellRequest' => $sellRequest->id]), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
    }

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_non_customer_roles_receive_403_for_customer_request_routes(string $roleSlug): void
    {
        $customer = $this->createCustomerWithProfile();
        $buyRequest = $this->createBuyRequest($customer['profile']);
        $sellRequest = $this->createSellRequest($customer['profile']);
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('customer.buy.requests.index', ['locale' => 'en']))->assertForbidden();
        $this->post(route('customer.buy.request.store', ['locale' => 'en']), ['currency' => 'LKR', '_token' => csrf_token()])->assertForbidden();
        $this->get(route('customer.buy.request.show', ['locale' => 'en', 'buyRequest' => $buyRequest->id]))->assertForbidden();
        $this->patch(route('customer.buy.request.close', ['locale' => 'en', 'buyRequest' => $buyRequest->id]), ['_token' => csrf_token()])->assertForbidden();

        $this->get(route('customer.sell.requests.index', ['locale' => 'en']))->assertForbidden();
        $this->post(route('customer.sell.request.store', ['locale' => 'en']), ['currency' => 'LKR', '_token' => csrf_token()])->assertForbidden();
        $this->get(route('customer.sell.request.show', ['locale' => 'en', 'sellRequest' => $sellRequest->id]))->assertForbidden();
        $this->patch(route('customer.sell.request.close', ['locale' => 'en', 'sellRequest' => $sellRequest->id]), ['_token' => csrf_token()])->assertForbidden();
    }

    public function test_customer_can_submit_buy_request_and_ignores_privileged_fields(): void
    {
        $customer = $this->createCustomerWithProfile();
        $otherCustomer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff');
        $location = $this->createLocationHierarchy();
        $category = $this->createCategory();

        $this->get(route('customer.buy.requests.index', ['locale' => 'en']));

        $response = $this->actingAs($customer['user'])
            ->post(route('customer.buy.request.store', ['locale' => 'en']), array_merge([
                'preferred_province_id' => $location['province']->id,
                'preferred_district_id' => $location['district']->id,
                'preferred_city_id' => $location['city']->id,
                'property_category_id' => $category->id,
                'budget_min' => '2500000',
                'budget_max' => '6000000',
                'currency' => 'LKR',
                'land_size_min' => '10',
                'land_size_max' => '20',
                'measurement_unit' => 'perches',
                'purpose' => 'Residential',
                'additional_requirements' => 'Near main road with water.',
                // Tampered privileged fields must be ignored.
                'customer_profile_id' => $otherCustomer['profile']->id,
                'status' => RequestStatus::Matched->value,
                'assigned_staff_id' => $staff->id,
                'internal_notes' => 'Injected admin note.',
            ], ['_token' => csrf_token()]));

        $response->assertRedirect(route('customer.buy.requests.index', ['locale' => 'en']));
        $response->assertSessionHas('success', __('ui.buy_request_submitted_successfully'));

        $created = BuyRequest::query()->latest('id')->firstOrFail();
        $this->assertSame($customer['profile']->id, $created->customer_profile_id);
        $this->assertSame(RequestStatus::New, $created->status);
        $this->assertSame(MeasurementUnit::Perches, $created->measurement_unit);
        $this->assertNull($created->assigned_staff_id);
        $this->assertNull($created->internal_notes);
    }

    public function test_buy_request_validates_province_district_city_hierarchy_and_ranges(): void
    {
        $customer = $this->createCustomerWithProfile();
        $locA = $this->createLocationHierarchy();
        $locB = $this->createLocationHierarchy();

        $this->get(route('customer.buy.requests.index', ['locale' => 'en']));

        // District does not belong to province.
        $this->actingAs($customer['user'])
            ->post(route('customer.buy.request.store', ['locale' => 'en']), array_merge([
                'preferred_province_id' => $locA['province']->id,
                'preferred_district_id' => $locB['district']->id,
                'currency' => 'LKR',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['preferred_district_id' => __('ui.request_location_hierarchy_invalid')]);

        // City does not belong to district.
        $this->actingAs($customer['user'])
            ->post(route('customer.buy.request.store', ['locale' => 'en']), array_merge([
                'preferred_province_id' => $locA['province']->id,
                'preferred_district_id' => $locA['district']->id,
                'preferred_city_id' => $locB['city']->id,
                'currency' => 'LKR',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['preferred_city_id' => __('ui.request_location_hierarchy_invalid')]);

        // City does not belong to province when district omitted.
        $this->actingAs($customer['user'])
            ->post(route('customer.buy.request.store', ['locale' => 'en']), array_merge([
                'preferred_province_id' => $locA['province']->id,
                'preferred_city_id' => $locB['city']->id,
                'currency' => 'LKR',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['preferred_city_id' => __('ui.request_location_hierarchy_invalid')]);

        // Invalid budget range, land size range, and missing measurement unit.
        $this->actingAs($customer['user'])
            ->post(route('customer.buy.request.store', ['locale' => 'en']), array_merge([
                'currency' => 'LKR',
                'budget_min' => '5000000',
                'budget_max' => '1000000',
                'land_size_min' => '25',
                'land_size_max' => '10',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['budget_max', 'land_size_max', 'measurement_unit']);
    }

    public function test_customer_can_submit_sell_request_and_ignores_privileged_fields(): void
    {
        $customer = $this->createCustomerWithProfile();
        $otherCustomer = $this->createCustomerWithProfile();
        $admin = $this->createUserWithRole('admin');
        $staff = $this->createUserWithRole('staff');
        $location = $this->createLocationHierarchy();

        $this->get(route('customer.sell.requests.index', ['locale' => 'en']));

        $response = $this->actingAs($customer['user'])
            ->post(route('customer.sell.request.store', ['locale' => 'en']), array_merge([
                'owner_name' => 'Amaya Perera',
                'contact_phone' => '+94771234567',
                'contact_email' => 'amaya@example.com',
                'city_id' => $location['city']->id,
                'property_address' => '45 Temple Road',
                'land_size' => '18.5',
                'measurement_unit' => 'perches',
                'expected_price' => '8500000',
                'currency' => 'LKR',
                'description' => 'Clear deed residential land.',
                // Tampered privileged fields must be ignored.
                'customer_profile_id' => $otherCustomer['profile']->id,
                'status' => RequestStatus::Matched->value,
                'verification_status' => VerificationStatus::Verified->value,
                'verified_by' => $admin->id,
                'assigned_staff_id' => $staff->id,
                'internal_notes' => 'Injected note.',
            ], ['_token' => csrf_token()]));

        $response->assertRedirect(route('customer.sell.requests.index', ['locale' => 'en']));
        $response->assertSessionHas('success', __('ui.sell_request_submitted_successfully'));

        $created = SellRequest::query()->latest('id')->firstOrFail();
        $this->assertSame($customer['profile']->id, $created->customer_profile_id);
        $this->assertSame(RequestStatus::New, $created->status);
        $this->assertSame(VerificationStatus::Pending, $created->verification_status);
        $this->assertSame(MeasurementUnit::Perches, $created->measurement_unit);
        $this->assertNull($created->verified_by);
        $this->assertNull($created->assigned_staff_id);
        $this->assertNull($created->internal_notes);
    }

    public function test_customer_history_isolates_own_records_and_hides_internal_notes(): void
    {
        $customer = $this->createCustomerWithProfile();
        $otherCustomer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff', 'Hidden Agent Name');

        $myBuy = $this->createBuyRequest($customer['profile'], RequestStatus::Reviewing, $staff->id, 'SECRET BUY INTERNAL NOTE');
        $otherBuy = $this->createBuyRequest($otherCustomer['profile'], RequestStatus::New, null, null, 'Other Customer Buy Purpose');

        $mySell = $this->createSellRequest($customer['profile'], RequestStatus::Reviewing, VerificationStatus::Pending, $staff->id, 'SECRET SELL INTERNAL NOTE');
        $otherSell = $this->createSellRequest($otherCustomer['profile'], RequestStatus::New, VerificationStatus::Pending, null, null, 'Other Owner Name');

        $buyIndex = $this->actingAs($customer['user'])->get(route('customer.buy.requests.index', ['locale' => 'en']));
        $buyIndex->assertOk();
        $buyIndex->assertViewHas('buyRequests', fn ($p): bool => $p->pluck('id')->all() === [$myBuy->id]);
        $buyIndex->assertDontSee('Other Customer Buy Purpose');
        $buyIndex->assertDontSee('SECRET BUY INTERNAL NOTE');
        $buyIndex->assertDontSee('Hidden Agent Name');

        $buyShow = $this->actingAs($customer['user'])->get(route('customer.buy.request.show', ['locale' => 'en', 'buyRequest' => $myBuy->id]));
        $buyShow->assertOk();
        $buyShow->assertDontSee('SECRET BUY INTERNAL NOTE');
        $buyShow->assertDontSee('Hidden Agent Name');

        $sellIndex = $this->actingAs($customer['user'])->get(route('customer.sell.requests.index', ['locale' => 'en']));
        $sellIndex->assertOk();
        $sellIndex->assertViewHas('sellRequests', fn ($p): bool => $p->pluck('id')->all() === [$mySell->id]);
        $sellIndex->assertDontSee('Other Owner Name');
        $sellIndex->assertDontSee('SECRET SELL INTERNAL NOTE');
        $sellIndex->assertDontSee('Hidden Agent Name');

        $sellShow = $this->actingAs($customer['user'])->get(route('customer.sell.request.show', ['locale' => 'en', 'sellRequest' => $mySell->id]));
        $sellShow->assertOk();
        $sellShow->assertDontSee('SECRET SELL INTERNAL NOTE');
        $sellShow->assertDontSee('Hidden Agent Name');

        $this->assertNotSame($otherBuy->id, $myBuy->id);
        $this->assertNotSame($otherSell->id, $mySell->id);
    }

    public function test_customer_cannot_view_or_close_another_customers_requests(): void
    {
        $customer = $this->createCustomerWithProfile();
        $otherCustomer = $this->createCustomerWithProfile();
        $otherBuy = $this->createBuyRequest($otherCustomer['profile']);
        $otherSell = $this->createSellRequest($otherCustomer['profile']);

        $this->actingAs($customer['user']);
        $this->get(route('customer.buy.requests.index', ['locale' => 'en']));

        $this->get(route('customer.buy.request.show', ['locale' => 'en', 'buyRequest' => $otherBuy->id]))->assertForbidden();
        $this->patch(route('customer.buy.request.close', ['locale' => 'en', 'buyRequest' => $otherBuy->id]), ['_token' => csrf_token()])->assertForbidden();
        $this->get(route('customer.sell.request.show', ['locale' => 'en', 'sellRequest' => $otherSell->id]))->assertForbidden();
        $this->patch(route('customer.sell.request.close', ['locale' => 'en', 'sellRequest' => $otherSell->id]), ['_token' => csrf_token()])->assertForbidden();

        $this->assertSame(RequestStatus::New, $otherBuy->fresh()->status);
        $this->assertSame(RequestStatus::New, $otherSell->fresh()->status);
    }

    public function test_customer_can_close_only_new_own_requests(): void
    {
        $customer = $this->createCustomerWithProfile();
        $newBuy = $this->createBuyRequest($customer['profile'], RequestStatus::New);
        $reviewingBuy = $this->createBuyRequest($customer['profile'], RequestStatus::Reviewing);
        $newSell = $this->createSellRequest($customer['profile'], RequestStatus::New);
        $reviewingSell = $this->createSellRequest($customer['profile'], RequestStatus::Reviewing);

        $this->actingAs($customer['user']);
        $this->get(route('customer.buy.requests.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->patch(route('customer.buy.request.close', ['locale' => 'en', 'buyRequest' => $newBuy->id]), ['_token' => csrf_token()])
            ->assertRedirect(route('customer.buy.requests.index', ['locale' => 'en']))
            ->assertSessionHas('success', __('ui.request_closed_successfully'));

        $this->actingAs($customer['user'])
            ->patch(route('customer.buy.request.close', ['locale' => 'en', 'buyRequest' => $reviewingBuy->id]), ['_token' => csrf_token()])
            ->assertSessionHas('error', __('ui.request_cannot_be_closed'));

        $this->actingAs($customer['user'])
            ->patch(route('customer.sell.request.close', ['locale' => 'en', 'sellRequest' => $newSell->id]), ['_token' => csrf_token()])
            ->assertRedirect(route('customer.sell.requests.index', ['locale' => 'en']))
            ->assertSessionHas('success', __('ui.request_closed_successfully'));

        $this->actingAs($customer['user'])
            ->patch(route('customer.sell.request.close', ['locale' => 'en', 'sellRequest' => $reviewingSell->id]), ['_token' => csrf_token()])
            ->assertSessionHas('error', __('ui.request_cannot_be_closed'));

        $this->assertSame(RequestStatus::Closed, $newBuy->fresh()->status);
        $this->assertSame(RequestStatus::Reviewing, $reviewingBuy->fresh()->status);
        $this->assertSame(RequestStatus::Closed, $newSell->fresh()->status);
        $this->assertSame(RequestStatus::Reviewing, $reviewingSell->fresh()->status);
    }

    #[TestWith(['en'])]
    #[TestWith(['ta'])]
    #[TestWith(['si'])]
    public function test_customer_request_pages_render_translated_copy_in_all_locales(string $locale): void
    {
        $customer = $this->createCustomerWithProfile();

        $this->actingAs($customer['user'])
            ->get(route('customer.buy.requests.index', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.buy_requests', [], $locale))
            ->assertDontSee('ui.buy_requests')
            ->assertDontSee('ui.submit_buy_request');

        $this->actingAs($customer['user'])
            ->get(route('customer.sell.requests.index', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.sell_requests', [], $locale))
            ->assertDontSee('ui.sell_requests')
            ->assertDontSee('ui.submit_sell_request');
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

    /**
     * @return array{province: Province, district: District, city: City}
     */
    private function createLocationHierarchy(): array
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
            'name' => 'City '.Str::random(6),
        ]);

        return ['province' => $province, 'district' => $district, 'city' => $city];
    }

    private function createCategory(): PropertyCategory
    {
        return PropertyCategory::query()->create([
            'slug' => Str::uuid()->toString(),
            'name' => 'Residential Land',
            'is_active' => true,
        ]);
    }

    private function createBuyRequest(
        CustomerProfile $profile,
        RequestStatus $status = RequestStatus::New,
        ?int $assignedStaffId = null,
        ?string $internalNotes = null,
        string $purpose = 'Investment',
    ): BuyRequest {
        return BuyRequest::query()->create([
            'customer_profile_id' => $profile->id,
            'currency' => 'LKR',
            'purpose' => $purpose,
            'status' => $status,
            'assigned_staff_id' => $assignedStaffId,
            'internal_notes' => $internalNotes,
        ]);
    }

    private function createSellRequest(
        CustomerProfile $profile,
        RequestStatus $status = RequestStatus::New,
        VerificationStatus $verificationStatus = VerificationStatus::Pending,
        ?int $assignedStaffId = null,
        ?string $internalNotes = null,
        string $ownerName = 'Land Owner',
    ): SellRequest {
        return SellRequest::query()->create([
            'customer_profile_id' => $profile->id,
            'owner_name' => $ownerName,
            'contact_phone' => '+94771112222',
            'land_size' => '15.0000',
            'measurement_unit' => 'perches',
            'expected_price' => '4500000.00',
            'currency' => 'LKR',
            'status' => $status,
            'verification_status' => $verificationStatus,
            'assigned_staff_id' => $assignedStaffId,
            'internal_notes' => $internalNotes,
        ]);
    }
}
