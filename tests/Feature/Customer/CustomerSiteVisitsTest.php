<?php

namespace Tests\Feature\Customer;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Enums\SiteVisitStatus;
use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Province;
use App\Models\Role;
use App\Models\SiteVisit;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class CustomerSiteVisitsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        // Set CSRF token by making a GET request (needed for Laravel 13 CSRF protection)
        $this->get(route('customer.site.visits.index', ['locale' => 'en']));
    }

    public function test_guest_is_redirected_to_login_for_all_customer_site_visit_routes(): void
    {
        $owner = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $visit = $this->createSiteVisit($owner['profile'], $property);

        $this->get(route('customer.site.visits.index', ['locale' => 'en']))
            ->assertRedirect(route('login', ['locale' => 'en']));

        $this->get(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertRedirect(route('login', ['locale' => 'en']));

        $this->post(route('customer.site.visit.store', ['locale' => 'en']), [
            '_token' => csrf_token(),
        ])
            ->assertRedirect(route('login', ['locale' => 'en']));

        $this->patch(route('customer.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), [
            '_token' => csrf_token(),
        ])
            ->assertRedirect(route('login', ['locale' => 'en']));
    }

    #[TestWith(['admin'])]
    #[TestWith(['staff'])]
    public function test_non_customer_roles_receive_403_for_customer_site_visit_routes(string $roleSlug): void
    {
        $owner = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $visit = $this->createSiteVisit($owner['profile'], $property);
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('customer.site.visits.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertForbidden();
        $this->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
            'property_id' => $property->id,
            'preferred_date' => '2026-06-20',
            'preferred_time' => '10:30',
        ], ['_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('customer.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertForbidden();
    }

    public function test_customer_without_profile_receives_403_for_site_visit_routes(): void
    {
        $owner = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $visit = $this->createSiteVisit($owner['profile'], $property);
        $customerWithoutProfile = $this->createUserWithRole('customer');

        $this->actingAs($customerWithoutProfile);

        $this->get(route('customer.site.visits.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertForbidden();
        $this->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
            'property_id' => $property->id,
            'preferred_date' => '2026-06-20',
            'preferred_time' => '10:30',
        ], ['_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('customer.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertForbidden();
    }

    public function test_customer_can_submit_valid_site_visit_request_with_preferred_date_and_time(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 9, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $response = $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-20',
                'preferred_time' => '14:30',
                'notes' => 'Please meet at the main road entrance.',
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('customer.site.visits.index', ['locale' => 'en']));
        $response->assertSessionHas('success', __('ui.visit_submitted_successfully'));

        $this->assertDatabaseHas('site_visits', [
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'inquiry_id' => null,
            'assigned_staff_id' => null,
            'requested_at' => '2026-06-20 14:30:00',
            'status' => SiteVisitStatus::Requested->value,
            'notes' => 'Please meet at the main road entrance.',
        ]);
    }

    public function test_customer_can_submit_site_visit_request_linked_to_own_matching_inquiry(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 9, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $inquiry = Inquiry::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'contact_name' => $customer['user']->name,
            'contact_email' => $customer['user']->email,
            'message' => 'Interested in inspecting this plot.',
            'source' => 'website',
            'status' => 'new',
        ]);

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'inquiry_id' => $inquiry->id,
                'preferred_date' => '2026-06-21',
                'preferred_time' => '11:00',
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('customer.site.visits.index', ['locale' => 'en']));

        $this->assertDatabaseHas('site_visits', [
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'inquiry_id' => $inquiry->id,
            'status' => SiteVisitStatus::Requested->value,
        ]);
    }

    public function test_tampered_privileged_fields_are_ignored_on_submission(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 9, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $otherCustomer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff');
        $property = $this->createEligibleProperty();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-22',
                'preferred_time' => '10:00',
                'customer_profile_id' => $otherCustomer['profile']->id,
                'assigned_staff_id' => $staff->id,
                'status' => SiteVisitStatus::Confirmed->value,
            ], ['_token' => csrf_token()]))
            ->assertRedirect(route('customer.site.visits.index', ['locale' => 'en']));

        $this->assertDatabaseHas('site_visits', [
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'assigned_staff_id' => null,
            'status' => SiteVisitStatus::Requested->value,
        ]);
    }

    public function test_empty_submission_validates_required_fields_with_localized_messages(): void
    {
        $customer = $this->createCustomerWithProfile();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $response = $this->actingAs($customer['user'])
            ->from(route('customer.site.visits.index', ['locale' => 'en']))
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([], ['_token' => csrf_token()]));

        $response->assertRedirect(route('customer.site.visits.index', ['locale' => 'en']));
        $response->assertSessionHasErrors([
            'property_id' => __('ui.visit_property_required'),
            'preferred_date' => __('ui.visit_preferred_date_required'),
            'preferred_time' => __('ui.visit_preferred_time_required'),
        ]);
    }

    public function test_past_preferred_date_is_rejected(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-14',
                'preferred_time' => '15:00',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'preferred_date' => __('ui.visit_preferred_datetime_future'),
            ]);

        $this->assertSame(0, SiteVisit::query()->count());
    }

    public function test_today_with_past_time_is_rejected(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 14, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-15',
                'preferred_time' => '13:59',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'preferred_time' => __('ui.visit_preferred_datetime_future'),
            ]);

        $this->assertSame(0, SiteVisit::query()->count());
    }

    #[TestWith(['2026-02-30', '10:00', 'preferred_date'])]
    #[TestWith(['15-06-2026', '10:00', 'preferred_date'])]
    #[TestWith(['2026-06-20', '25:99', 'preferred_time'])]
    public function test_invalid_date_or_time_values_are_rejected(string $date, string $time, string $errorKey): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => $date,
                'preferred_time' => $time,
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([$errorKey]);
    }

    public function test_notes_exceeding_500_characters_are_rejected(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-20',
                'preferred_time' => '10:00',
                'notes' => str_repeat('a', 501),
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'notes' => __('ui.visit_notes_max'),
            ]);
    }

    #[TestWith(['draft'])]
    #[TestWith(['pending'])]
    #[TestWith(['rejected'])]
    #[TestWith(['archived'])]
    public function test_unpublished_properties_are_rejected_for_site_visits(string $publicationStatus): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createPropertyWithStatus(
            PublicationStatus::from($publicationStatus),
            AvailabilityStatus::Available,
        );

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-20',
                'preferred_time' => '10:00',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'property_id' => __('ui.property_not_available_for_visit'),
            ]);
    }

    #[TestWith(['reserved'])]
    #[TestWith(['sold'])]
    #[TestWith(['rented'])]
    #[TestWith(['unavailable'])]
    public function test_unavailable_properties_are_rejected_for_site_visits(string $availabilityStatus): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $property = $this->createPropertyWithStatus(
            PublicationStatus::Published,
            AvailabilityStatus::from($availabilityStatus),
        );

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'preferred_date' => '2026-06-20',
                'preferred_time' => '10:00',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'property_id' => __('ui.property_not_available_for_visit'),
            ]);
    }

    public function test_soft_deleted_and_missing_properties_are_rejected(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $deletedProperty = $this->createEligibleProperty();
        $deletedProperty->delete();

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $deletedProperty->id,
                'preferred_date' => '2026-06-20',
                'preferred_time' => '10:00',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['property_id']);

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => 999999,
                'preferred_date' => '2026-06-20',
                'preferred_time' => '10:00',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['property_id']);
    }

    public function test_customer_history_shows_only_own_visits_eligible_properties_and_hides_staff_info(): void
    {
        $customer = $this->createCustomerWithProfile();
        $otherCustomer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff', 'Secret Assigned Officer');
        $eligibleProperty = $this->createEligibleProperty('Kandy Lake View Plot');
        $draftProperty = $this->createPropertyWithStatus(
            PublicationStatus::Draft,
            AvailabilityStatus::Available,
            'Hidden Draft Land',
        );
        $otherProperty = $this->createEligibleProperty('Galle Private Estate');

        $ownVisit = $this->createSiteVisit($customer['profile'], $eligibleProperty, SiteVisitStatus::Confirmed, $staff->id);
        $othersVisit = $this->createSiteVisit($otherCustomer['profile'], $otherProperty, SiteVisitStatus::Requested);

        $response = $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $response->assertOk();
        $response->assertSee('Kandy Lake View Plot');
        $response->assertSee(__('ui.visit_status_confirmed'));
        $response->assertViewHas('siteVisits', function ($siteVisits) use ($ownVisit, $othersVisit): bool {
            $ids = $siteVisits->pluck('id')->all();

            return in_array($ownVisit->id, $ids, true)
                && ! in_array($othersVisit->id, $ids, true)
                && ! array_key_exists('assigned_staff_id', $siteVisits->first()->getAttributes());
        });
        $response->assertViewHas('properties', function ($properties) use ($eligibleProperty, $draftProperty): bool {
            $ids = $properties->pluck('id')->all();

            return in_array($eligibleProperty->id, $ids, true)
                && ! in_array($draftProperty->id, $ids, true);
        });
        $response->assertDontSee('Hidden Draft Land');
        $response->assertDontSee('Secret Assigned Officer');
        $response->assertDontSee('assigned_staff_id');
        $response->assertDontSee(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $othersVisit->id]));

        $showResponse = $this->actingAs($customer['user'])
            ->get(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $ownVisit->id]));

        $showResponse->assertOk();
        $showResponse->assertSee('Kandy Lake View Plot');
        $showResponse->assertDontSee('Secret Assigned Officer');
        $showResponse->assertDontSee('assigned_staff_id');
    }

    public function test_all_site_visit_statuses_display_localized_labels_and_escape_notes(): void
    {
        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();

        foreach (SiteVisitStatus::cases() as $status) {
            $this->createSiteVisit($customer['profile'], $property, $status);
        }

        $xssVisit = SiteVisit::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'requested_at' => Carbon::create(2026, 7, 1, 10, 0, 0, config('app.timezone')),
            'status' => SiteVisitStatus::Requested,
            'notes' => '<script>alert("xss")</script>',
        ]);

        $indexResponse = $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $indexResponse->assertOk();
        foreach (SiteVisitStatus::cases() as $status) {
            $indexResponse->assertSee(__('ui.visit_status_'.$status->value));
        }

        $showResponse = $this->actingAs($customer['user'])
            ->get(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $xssVisit->id]));

        $showResponse->assertOk();
        $showResponse->assertSee('&lt;script&gt;', false);
        $showResponse->assertDontSee('<script>alert("xss")</script>', false);
    }

    #[TestWith(['en'])]
    #[TestWith(['ta'])]
    #[TestWith(['si'])]
    public function test_site_visits_page_renders_translated_copy_in_all_supported_locales(string $locale): void
    {
        $customer = $this->createCustomerWithProfile();

        $response = $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => $locale]));

        $response->assertOk();
        $response->assertSee(trans('ui.site_visits', [], $locale));
        $response->assertSee(trans('ui.no_visits_yet', [], $locale));
        $response->assertDontSee('ui.site_visits');
        $response->assertDontSee('ui.no_visits_yet');
    }

    public function test_customer_cannot_view_or_cancel_another_customers_site_visit(): void
    {
        $owner = $this->createCustomerWithProfile();
        $intruder = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $visit = $this->createSiteVisit($owner['profile'], $property, SiteVisitStatus::Requested);

        $this->actingAs($intruder['user'])
            ->get(route('customer.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertForbidden();

        $this->actingAs($intruder['user'])
            ->patch(route('customer.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])
            ->assertForbidden();

        $this->assertDatabaseHas('site_visits', [
            'id' => $visit->id,
            'status' => SiteVisitStatus::Requested->value,
        ]);
    }

    public function test_customer_cannot_submit_visit_for_another_customers_inquiry(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 9, 0, 0, config('app.timezone')));

        $owner = $this->createCustomerWithProfile();
        $intruder = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $othersInquiry = Inquiry::query()->create([
            'customer_profile_id' => $owner['profile']->id,
            'property_id' => $property->id,
            'contact_name' => $owner['user']->name,
            'contact_email' => $owner['user']->email,
            'message' => 'Private customer inquiry',
            'source' => 'website',
            'status' => 'new',
        ]);

        $this->actingAs($intruder['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($intruder['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $property->id,
                'inquiry_id' => $othersInquiry->id,
                'preferred_date' => '2026-06-25',
                'preferred_time' => '11:00',
            ], ['_token' => csrf_token()]))
            ->assertForbidden();

        $this->assertSame(0, SiteVisit::query()->count());
    }

    public function test_customer_cannot_link_own_inquiry_for_a_different_property(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 9, 0, 0, config('app.timezone')));

        $customer = $this->createCustomerWithProfile();
        $propertyA = $this->createEligibleProperty('Property A');
        $propertyB = $this->createEligibleProperty('Property B');
        $inquiryForA = Inquiry::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $propertyA->id,
            'contact_name' => $customer['user']->name,
            'contact_email' => $customer['user']->email,
            'message' => 'Question about A',
            'source' => 'website',
            'status' => 'new',
        ]);

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $this->actingAs($customer['user'])
            ->post(route('customer.site.visit.store', ['locale' => 'en']), array_merge([
                'property_id' => $propertyB->id,
                'inquiry_id' => $inquiryForA->id,
                'preferred_date' => '2026-06-25',
                'preferred_time' => '11:00',
            ], ['_token' => csrf_token()]))
            ->assertSessionHasErrors([
                'inquiry_id' => __('ui.visit_inquiry_property_mismatch'),
            ]);
    }

    public function test_customer_can_cancel_own_pending_site_visit_request(): void
    {
        $customer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff');
        $property = $this->createEligibleProperty();
        $visit = $this->createSiteVisit($customer['profile'], $property, SiteVisitStatus::Requested);

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $response = $this->actingAs($customer['user'])
            ->patch(route('customer.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => SiteVisitStatus::Confirmed->value,
                'assigned_staff_id' => $staff->id,
            ], ['_token' => csrf_token()]));

        $response->assertRedirect(route('customer.site.visits.index', ['locale' => 'en']));
        $response->assertSessionHas('success', __('ui.visit_cancelled_successfully'));

        $this->assertDatabaseHas('site_visits', [
            'id' => $visit->id,
            'status' => SiteVisitStatus::Cancelled->value,
            'assigned_staff_id' => null,
            'deleted_at' => null,
        ]);
    }

    #[TestWith(['confirmed'])]
    #[TestWith(['completed'])]
    #[TestWith(['cancelled'])]
    #[TestWith(['no_show'])]
    public function test_customer_cannot_cancel_non_pending_site_visit_requests(string $statusValue): void
    {
        $customer = $this->createCustomerWithProfile();
        $property = $this->createEligibleProperty();
        $status = SiteVisitStatus::from($statusValue);
        $visit = $this->createSiteVisit($customer['profile'], $property, $status);

        $this->actingAs($customer['user'])
            ->get(route('customer.site.visits.index', ['locale' => 'en']));

        $response = $this->actingAs($customer['user'])
            ->patch(route('customer.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()]);

        $response->assertRedirect(route('customer.site.visits.index', ['locale' => 'en']));
        $response->assertSessionHas('error', __('ui.visit_cannot_be_cancelled'));

        $this->assertDatabaseHas('site_visits', [
            'id' => $visit->id,
            'status' => $status->value,
        ]);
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

    private function createEligibleProperty(?string $title = null): Property
    {
        return $this->createPropertyWithStatus(
            PublicationStatus::Published,
            AvailabilityStatus::Available,
            $title,
        );
    }

    private function createPropertyWithStatus(
        PublicationStatus $publicationStatus,
        AvailabilityStatus $availabilityStatus,
        ?string $title = null,
    ): Property {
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
            'publication_status' => $publicationStatus->value,
            'availability_status' => $availabilityStatus->value,
            'published_at' => $publicationStatus === PublicationStatus::Published ? now() : null,
        ]);
    }

    private function createSiteVisit(
        CustomerProfile $profile,
        Property $property,
        SiteVisitStatus $status = SiteVisitStatus::Requested,
        ?int $assignedStaffId = null,
    ): SiteVisit {
        return SiteVisit::query()->create([
            'customer_profile_id' => $profile->id,
            'property_id' => $property->id,
            'assigned_staff_id' => $assignedStaffId,
            'requested_at' => Carbon::create(2026, 6, 25, 10, 30, 0, config('app.timezone')),
            'status' => $status,
            'notes' => 'Initial visit note.',
        ]);
    }
}
