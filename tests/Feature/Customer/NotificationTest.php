<?php

namespace Tests\Feature\Customer;

use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class NotificationTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_authenticated_user_can_view_notifications(): void
    {
        $user = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inquiry.new',
            'data' => [
                'inquiry_id' => 1,
                'title' => 'New Inquiry',
                'message' => 'You have a new inquiry.',
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('notifications.index', ['locale' => 'en']))
            ->assertOk();

        $response->assertSee('New Inquiry');
        $response->assertSee('You have a new inquiry.');
    }

    public function test_unread_notification_count(): void
    {
        $user = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'Unread Notification',
                'message' => 'This is unread.',
            ],
            'read_at' => null,
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'Read Notification',
                'message' => 'This is read.',
            ],
            'read_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('notifications.unread-count', ['locale' => 'en']))
            ->assertOk()
            ->assertJson(['unread_count' => 1]);
    }

    public function test_mark_individual_notification_as_read(): void
    {
        $user = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $notification = Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'To Be Read',
                'message' => 'Mark me as read.',
            ],
            'read_at' => null,
        ]);

        $this->actingAs($user)
            ->put(route('notifications.mark', ['locale' => 'en', 'notification' => $notification->id]))
            ->assertRedirect(route('notifications.index', ['locale' => 'en']));

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
            'notifiable_id' => $user->id,
            'read_at' => null,
        ]);

        $this->assertNotNull(Notification::query()->find($notification->id)->read_at);
    }

    public function test_mark_all_notifications_as_read(): void
    {
        $user = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'Notification 1',
                'message' => 'First.',
            ],
            'read_at' => null,
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'Notification 2',
                'message' => 'Second.',
            ],
            'read_at' => null,
        ]);

        $this->actingAs($user)
            ->put(route('notifications.mark-all', ['locale' => 'en']))
            ->assertRedirect(route('notifications.index', ['locale' => 'en']));

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $user->id,
            'read_at' => null,
        ]);
    }

    public function test_user_cannot_access_another_users_notification(): void
    {
        $owner = $this->createUserWithRole('customer');
        $ownerProfile = CustomerProfile::query()->create([
            'user_id' => $owner->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $intruder = $this->createUserWithRole('customer');
        $intruderProfile = CustomerProfile::query()->create([
            'user_id' => $intruder->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $notification = Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'Private Notification',
                'message' => 'This belongs to the owner.',
            ],
            'read_at' => null,
        ]);

        $this->actingAs($intruder)
            ->put(route('notifications.mark', ['locale' => 'en', 'notification' => $notification->id]))
            ->assertForbidden();
    }

    public function test_notification_listing_is_paginated(): void
    {
        $user = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $user->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        for ($i = 0; $i < 20; $i++) {
            Notification::query()->create([
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'type' => 'inquiry.new',
                'data' => [
                    'title' => "Notification $i",
                    'message' => "Message $i",
                ],
                'read_at' => null,
            ]);
        }

        $response = $this->actingAs($user)
            ->get(route('notifications.index', ['locale' => 'en']))
            ->assertOk();

        $response->assertSee('Notification 0');
        $response->assertSee('Notification 14');
    }

    public function test_users_see_only_their_own_notifications(): void
    {
        $user1 = $this->createUserWithRole('customer');
        $profile1 = CustomerProfile::query()->create([
            'user_id' => $user1->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $user2 = $this->createUserWithRole('customer');
        $profile2 = CustomerProfile::query()->create([
            'user_id' => $user2->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user1->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'User 1 Notification',
                'message' => 'Belongs to user 1.',
            ],
            'read_at' => null,
        ]);

        Notification::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $user2->id,
            'type' => 'inquiry.new',
            'data' => [
                'title' => 'User 2 Notification',
                'message' => 'Belongs to user 2.',
            ],
            'read_at' => null,
        ]);

        $response = $this->actingAs($user1)
            ->get(route('notifications.index', ['locale' => 'en']))
            ->assertOk();

        $response->assertSee('User 1 Notification');
        $response->assertDontSee('User 2 Notification');
    }

    public function test_notification_service_creates_inquiry_notification(): void
    {
        $admin = $this->createUserWithRole('admin');
        $customer = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $customer->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $property = $this->createProperty();
        $inquiry = Inquiry::query()->create([
            'customer_profile_id' => $profile->id,
            'property_id' => $property->id,
            'contact_name' => 'John Doe',
            'contact_email' => 'john@example.com',
            'message' => 'Interested in this property.',
            'status' => 'new',
        ]);

        app(NotificationService::class)->notifyInquiryNew($inquiry);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->id,
            'type' => 'inquiry.new',
        ]);
    }

    public function test_notification_service_creates_payment_notification(): void
    {
        $customer = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $customer->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $property = $this->createProperty();
        $payment = Payment::query()->create([
            'customer_profile_id' => $profile->id,
            'property_id' => $property->id,
            'reference_number' => 'PAY-TEST',
            'amount' => 1500.00,
            'currency' => 'LKR',
            'status' => 'paid',
        ]);

        app(NotificationService::class)->notifyPaymentStatusChanged($payment);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $customer->id,
            'type' => 'payment.status_changed',
        ]);
    }

    public function test_notification_service_avoids_duplicates(): void
    {
        $admin = $this->createUserWithRole('admin');
        $customer = $this->createUserWithRole('customer');
        $profile = CustomerProfile::query()->create([
            'user_id' => $customer->id,
            'phone' => '+9477'.rand(1000000, 9999999),
            'preferred_locale' => 'en',
        ]);

        $property = $this->createProperty();
        $inquiry = Inquiry::query()->create([
            'customer_profile_id' => $profile->id,
            'property_id' => $property->id,
            'contact_name' => 'John Doe',
            'contact_email' => 'john@example.com',
            'message' => 'Interested in this property.',
            'status' => 'new',
        ]);

        $notificationService = app(NotificationService::class);
        $notificationService->notifyInquiryNew($inquiry);
        $notificationService->notifyInquiryNew($inquiry);

        $count = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $admin->id)
            ->where('type', 'inquiry.new')
            ->count();

        $this->assertSame(1, $count);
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
