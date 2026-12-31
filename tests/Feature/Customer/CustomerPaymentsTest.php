<?php

namespace Tests\Feature\Customer;

use App\Enums\PaymentStatus;
use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class CustomerPaymentsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->get(route('customer.payments.index', ['locale' => 'en']));
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('customer.payments.index', ['locale' => 'en']))
            ->assertRedirect(route('login', ['locale' => 'en']));
    }

    public function test_non_customer_receives_403(): void
    {
        $staff = $this->createUserWithRole('staff');
        $this->actingAs($staff);
        $this->get(route('customer.payments.index', ['locale' => 'en']))->assertForbidden();
    }

    public function test_customer_without_profile_receives_403(): void
    {
        $user = $this->createUserWithRole('customer');
        $this->actingAs($user);
        $this->get(route('customer.payments.index', ['locale' => 'en']))->assertForbidden();
    }

    public function test_successful_payment_submission(): void
    {
        $customer = $this->createCustomerWithProfile();
        $property = $this->createProperty();

        $this->actingAs($customer['user'])
            ->post(route('customer.payments.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'amount' => '1500.50',
                'currency' => 'LKR',
                'notes' => 'Test payment',
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('customer.payments.index', ['locale' => 'en']));

        $this->assertDatabaseHas('payments', [
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'amount' => '1500.50',
            'currency' => 'LKR',
            'status' => PaymentStatus::Pending->value,
            'notes' => 'Test payment',
        ]);
    }

    public function test_payment_history_shows_only_own(): void
    {
        $customer = $this->createCustomerWithProfile();
        $other = $this->createCustomerWithProfile();
        $own = Payment::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'amount' => 100,
            'currency' => 'LKR',
            'status' => PaymentStatus::Pending,
            'reference_number' => 'PAY-OWN',
        ]);
        $others = Payment::query()->create([
            'customer_profile_id' => $other['profile']->id,
            'amount' => 200,
            'currency' => 'LKR',
            'status' => PaymentStatus::Pending,
            'reference_number' => 'PAY-OTHER',
        ]);

        $response = $this->actingAs($customer['user'])
            ->get(route('customer.payments.index', ['locale' => 'en']));

        $response->assertOk();
        $response->assertSee('PAY-OWN');
        $response->assertDontSee('PAY-OTHER');
    }

    public function test_payment_detail_ownership(): void
    {
        $customer = $this->createCustomerWithProfile();
        $payment = Payment::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'amount' => 100,
            'currency' => 'LKR',
            'status' => PaymentStatus::Pending,
            'reference_number' => 'PAY-SHOW',
        ]);

        $this->actingAs($customer['user'])
            ->get(route('customer.payments.show', ['locale' => 'en', 'payment' => $payment->id]))
            ->assertOk()
            ->assertSee('PAY-SHOW');
    }

    public function test_cannot_access_other_customers_payment(): void
    {
        $owner = $this->createCustomerWithProfile();
        $intruder = $this->createCustomerWithProfile();
        $payment = Payment::query()->create([
            'customer_profile_id' => $owner['profile']->id,
            'amount' => 100,
            'currency' => 'LKR',
            'status' => PaymentStatus::Pending,
            'reference_number' => 'PAY-IDOR',
        ]);

        $this->actingAs($intruder['user'])
            ->get(route('customer.payments.show', ['locale' => 'en', 'payment' => $payment->id]))
            ->assertForbidden();
    }

    public function test_validation_failures(): void
    {
        $customer = $this->createCustomerWithProfile();
        $this->actingAs($customer['user'])
            ->from(route('customer.payments.index', ['locale' => 'en']))
            ->post(route('customer.payments.store', ['locale' => 'en']), array_merge([], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['amount', 'currency']);
    }

    public function test_tampering_customer_profile_id_ignored(): void
    {
        $customer = $this->createCustomerWithProfile();
        $other = $this->createCustomerWithProfile();
        $property = $this->createProperty();

        $this->actingAs($customer['user'])
            ->post(route('customer.payments.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'amount' => '50',
                'currency' => 'LKR',
                'customer_profile_id' => $other['profile']->id,
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('customer.payments.index', ['locale' => 'en']));

        $this->assertDatabaseHas('payments', [
            'customer_profile_id' => $customer['profile']->id,
            'amount' => '50.00',
        ]);
        $this->assertDatabaseMissing('payments', [
            'customer_profile_id' => $other['profile']->id,
            'amount' => '50.00',
        ]);
    }

    public function test_tampering_privileged_fields_ignored(): void
    {
        $customer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff');

        $this->actingAs($customer['user'])
            ->post(route('customer.payments.store', ['locale' => 'en']), array_merge([
                'amount' => '75',
                'currency' => 'LKR',
                'status' => PaymentStatus::Paid->value,
                'verified_by' => $staff->id,
                'approved_at' => '2026-01-01 00:00:00',
                'paid_at' => '2026-01-02',
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('customer.payments.index', ['locale' => 'en']));

        $this->assertDatabaseHas('payments', [
            'customer_profile_id' => $customer['profile']->id,
            'amount' => '75.00',
            'status' => PaymentStatus::Pending->value,
        ]);
    }

    public function test_locales_render(): void
    {
        $customer = $this->createCustomerWithProfile();
        foreach (['en', 'ta', 'si'] as $locale) {
            $this->actingAs($customer['user'])
                ->get(route('customer.payments.index', ['locale' => $locale]))
                ->assertOk();
        }
    }

    public function test_customer_can_view_payment_receipt(): void
    {
        $customer = $this->createCustomerWithProfile();
        $payment = Payment::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'amount' => 1500.50,
            'currency' => 'LKR',
            'status' => PaymentStatus::Paid,
            'reference_number' => 'PAY-RECEIPT',
            'paid_at' => '2026-01-15 10:30:00',
        ]);

        $response = $this->actingAs($customer['user'])
            ->get(route('customer.payments.receipt', ['locale' => 'en', 'payment' => $payment->id]))
            ->assertOk();

        $response->assertSee('PAY-RECEIPT');
        $response->assertSee('REC-');
        $response->assertSee(__('ui.receipt_title'));
        $response->assertSee(__('ui.receipt_number'));
        $response->assertSee(__('ui.receipt_date'));
        $response->assertSee(__('ui.paid_by'));
        $response->assertSee('1,500.50');
    }

    public function test_cannot_access_other_customers_receipt(): void
    {
        $owner = $this->createCustomerWithProfile();
        $intruder = $this->createCustomerWithProfile();
        $payment = Payment::query()->create([
            'customer_profile_id' => $owner['profile']->id,
            'amount' => 100,
            'currency' => 'LKR',
            'status' => PaymentStatus::Pending,
            'reference_number' => 'PAY-IDOR-REC',
        ]);

        $this->actingAs($intruder['user'])
            ->get(route('customer.payments.receipt', ['locale' => 'en', 'payment' => $payment->id]))
            ->assertForbidden();
    }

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

    private function createUserWithRole(string $roleSlug): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create([
            'name' => ucfirst($roleSlug).' '.Str::random(6),
            'email' => $roleSlug.'-'.Str::uuid().'@example.com',
            'password' => 'password123',
            'role' => $roleSlug,
            'role_id' => $role->id,
        ]);
    }

    private function createProperty(): Property
    {
        $category = PropertyCategory::query()->create([
            'slug' => Str::uuid()->toString(),
            'name' => 'Residential land',
        ]);
        $province = Province::query()->create(['name' => 'P '.Str::uuid(), 'slug' => Str::uuid()->toString()]);
        $district = District::query()->create(['province_id' => $province->id, 'name' => 'D '.Str::random(4), 'slug' => Str::uuid()->toString()]);
        $city = City::query()->create(['district_id' => $district->id, 'name' => 'Colombo '.Str::random(4)]);

        return Property::query()->create([
            'reference_number' => Str::upper(Str::random(12)),
            'property_category_id' => $category->id,
            'city_id' => $city->id,
            'title' => 'Test Land '.Str::random(6),
            'description' => 'desc',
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
