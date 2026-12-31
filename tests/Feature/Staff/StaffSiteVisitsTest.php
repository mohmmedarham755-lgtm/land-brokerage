<?php

namespace Tests\Feature\Staff;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Enums\SiteVisitStatus;
use App\Models\City;
use App\Models\CustomerProfile;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Permission;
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

class StaffSiteVisitsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_for_staff_dashboard_and_site_visit_routes(): void
    {
        $visit = $this->createSiteVisit();

        $this->get(route('staff.dashboard', ['locale' => 'en']))->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('staff.site.visits.index', ['locale' => 'en']))->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['status' => SiteVisitStatus::Completed->value, '_token' => csrf_token()]))->assertRedirect(route('login', ['locale' => 'en']));
        $this->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['note' => 'Blocked', '_token' => csrf_token()]))->assertRedirect(route('login', ['locale' => 'en']));
    }

    #[TestWith(['customer'])]
    #[TestWith(['admin'])]
    public function test_non_staff_roles_receive_403_for_staff_dashboard_and_site_visit_routes(string $roleSlug): void
    {
        $visit = $this->createSiteVisit();
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('staff.dashboard', ['locale' => 'en']))->assertForbidden();
        $this->get(route('staff.site.visits.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertForbidden();
        $this->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['status' => SiteVisitStatus::Completed->value, '_token' => csrf_token()]))->assertForbidden();
        $this->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['note' => 'Blocked', '_token' => csrf_token()]))->assertForbidden();
    }

    public function test_staff_without_site_visits_manage_permission_receives_403(): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, $staff->id);

        $staffRole = Role::query()->where('slug', 'staff')->firstOrFail();
        $permission = Permission::query()->where('slug', 'site_visits.manage')->firstOrFail();
        $staffRole->permissions()->detach($permission->id);

        $this->actingAs($staff);

        $this->get(route('staff.site.visits.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertForbidden();
        $this->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['status' => SiteVisitStatus::Completed->value, '_token' => csrf_token()]))->assertForbidden();
        $this->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['note' => 'Blocked', '_token' => csrf_token()]))->assertForbidden();
    }

    public function test_staff_dashboard_shows_only_own_site_visit_stats_and_upcoming_visits(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $staff = $this->createUserWithRole('staff', 'Kamal Staff');
        $otherStaff = $this->createUserWithRole('staff', 'Other Staff');

        $upcomingConfirmed = $this->createSiteVisit(
            null,
            $this->createProperty('Upcoming Confirmed Plot'),
            SiteVisitStatus::Confirmed,
            $staff->id,
            Carbon::create(2026, 6, 20, 14, 0, 0, config('app.timezone')),
        );
        $upcomingRequested = $this->createSiteVisit(
            null,
            $this->createProperty('Upcoming Pending Plot'),
            SiteVisitStatus::Requested,
            $staff->id,
            Carbon::create(2026, 6, 22, 9, 30, 0, config('app.timezone')),
        );
        $pastCompleted = $this->createSiteVisit(
            null,
            $this->createProperty('Past Completed Plot'),
            SiteVisitStatus::Completed,
            $staff->id,
            Carbon::create(2026, 6, 10, 9, 0, 0, config('app.timezone')),
        );
        $noShowVisit = $this->createSiteVisit(
            null,
            $this->createProperty('No Show Plot'),
            SiteVisitStatus::NoShow,
            $staff->id,
            Carbon::create(2026, 6, 12, 11, 0, 0, config('app.timezone')),
        );
        $otherStaffVisit = $this->createSiteVisit(
            null,
            $this->createProperty('Other Staff Secret Plot'),
            SiteVisitStatus::Confirmed,
            $otherStaff->id,
            Carbon::create(2026, 6, 19, 15, 0, 0, config('app.timezone')),
        );

        $response = $this->actingAs($staff)->get(route('staff.dashboard', ['locale' => 'en']));

        $response->assertOk();
        $response->assertViewHas('visitStats', [
            'total' => 4,
            'pending' => 1,
            'confirmed' => 1,
            'completed' => 1,
            'no_show' => 1,
        ]);
        $response->assertViewHas('upcomingVisits', fn ($visits): bool => $visits->pluck('id')->all() === [
            $upcomingConfirmed->id,
            $upcomingRequested->id,
        ]);
        $response->assertSee('Upcoming Confirmed Plot');
        $response->assertSee('Upcoming Pending Plot');
        $response->assertDontSee('Other Staff Secret Plot');
        $response->assertDontSee('Past Completed Plot');
        $this->assertNotSame($otherStaffVisit->id, $noShowVisit->id);
        $this->assertNotSame($pastCompleted->id, $upcomingConfirmed->id);
    }

    public function test_staff_index_lists_only_assigned_visits_and_scopes_property_filter_options(): void
    {
        $staff = $this->createUserWithRole('staff');
        $otherStaff = $this->createUserWithRole('staff');

        $myProperty = $this->createProperty('My Assigned Land');
        $otherProperty = $this->createProperty('Other Staff Land');

        $myVisit = $this->createSiteVisit(null, $myProperty, SiteVisitStatus::Confirmed, $staff->id);
        $this->createSiteVisit(null, $otherProperty, SiteVisitStatus::Confirmed, $otherStaff->id);
        $this->createSiteVisit(null, $otherProperty, SiteVisitStatus::Requested, null);

        $response = $this->actingAs($staff)->get(route('staff.site.visits.index', ['locale' => 'en']));

        $response->assertOk();
        $response->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$myVisit->id]);
        $response->assertViewHas('properties', fn ($properties): bool => $properties->pluck('id')->all() === [$myProperty->id]);
        $response->assertViewHas('summaryCounts', [
            'total' => 1,
            'pending' => 0,
            'confirmed' => 1,
            'completed' => 0,
            'no_show' => 0,
        ]);
        $response->assertSee('My Assigned Land');
        $response->assertDontSee('Other Staff Land');
    }

    public function test_staff_index_paginates_assigned_visits_at_15_per_page(): void
    {
        $staff = $this->createUserWithRole('staff');
        $customer = $this->createCustomerWithProfile();
        $property = $this->createProperty();

        for ($i = 0; $i < 17; $i++) {
            $this->createSiteVisit($customer['profile'], $property, SiteVisitStatus::Confirmed, $staff->id);
        }

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->count() === 15 && $paginator->total() === 17);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->count() === 2);
    }

    public function test_staff_can_filter_assigned_visits_by_status_property_and_visit_date(): void
    {
        $staff = $this->createUserWithRole('staff');
        $otherStaff = $this->createUserWithRole('staff');
        $propertyA = $this->createProperty('Galle Beach Plot');
        $propertyB = $this->createProperty('Matara Green Estate');

        $visitA = $this->createSiteVisit(
            null,
            $propertyA,
            SiteVisitStatus::Confirmed,
            $staff->id,
            Carbon::create(2026, 7, 10, 10, 0, 0, config('app.timezone')),
        );
        $visitB = $this->createSiteVisit(
            null,
            $propertyB,
            SiteVisitStatus::Completed,
            $staff->id,
            Carbon::create(2026, 7, 12, 15, 0, 0, config('app.timezone')),
        );
        // Same date & property as visitA, but belongs to another staff member.
        $this->createSiteVisit(
            null,
            $propertyA,
            SiteVisitStatus::Confirmed,
            $otherStaff->id,
            Carbon::create(2026, 7, 10, 11, 0, 0, config('app.timezone')),
        );

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en', 'status' => 'completed']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitB->id]);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en', 'property_id' => $propertyA->id]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en', 'visit_date' => '2026-07-10']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', [
                'locale' => 'en',
                'status' => 'confirmed',
                'property_id' => $propertyB->id,
            ]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->total() === 0);
    }

    #[TestWith(['status', 'invalid_status'])]
    #[TestWith(['property_id', '999999'])]
    #[TestWith(['visit_date', '2026-02-30'])]
    #[TestWith(['visit_date', 'not-a-date'])]
    public function test_staff_index_rejects_invalid_filter_inputs(string $field, string $value): void
    {
        $staff = $this->createUserWithRole('staff');

        $this->actingAs($staff)
            ->from(route('staff.site.visits.index', ['locale' => 'en']))
            ->get(route('staff.site.visits.index', ['locale' => 'en', $field => $value]))
            ->assertSessionHasErrors([$field]);
    }

    public function test_staff_show_displays_complete_details_and_escapes_notes(): void
    {
        $staff = $this->createUserWithRole('staff', 'Assigned Field Agent');
        $customer = $this->createCustomerWithProfile('Dilani Perera');
        $property = $this->createProperty('Negombo Sunset Land');
        $inquiry = Inquiry::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'contact_name' => $customer['user']->name,
            'contact_email' => $customer['user']->email,
            'message' => 'Please bring survey plan copy.',
            'source' => 'website',
            'status' => 'new',
        ]);

        $visit = SiteVisit::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'inquiry_id' => $inquiry->id,
            'assigned_staff_id' => $staff->id,
            'requested_at' => Carbon::create(2026, 7, 10, 10, 0, 0, config('app.timezone')),
            'status' => SiteVisitStatus::Confirmed,
            'notes' => '<script>alert("xss")</script>',
        ]);

        $response = $this->actingAs($staff)
            ->get(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]));

        $response->assertOk();
        $response->assertSee('Negombo Sunset Land');
        $response->assertSee('Dilani Perera');
        $response->assertSee($customer['user']->email);
        $response->assertSee($customer['profile']->phone);
        $response->assertSee('Please bring survey plan copy.');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_staff_cannot_access_or_modify_another_staff_visit_or_unassigned_visit(): void
    {
        $staff = $this->createUserWithRole('staff');
        $otherStaff = $this->createUserWithRole('staff');

        $otherVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, $otherStaff->id, null, 'Other note.');
        $unassignedVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, null, null, 'Unassigned note.');

        $this->actingAs($staff);

        foreach ([$otherVisit, $unassignedVisit] as $targetVisit) {
            $originalNotes = $targetVisit->notes;
            $originalStaffId = $targetVisit->assigned_staff_id;

            $this->get(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $targetVisit->id]))
                ->assertForbidden();

            $this->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $targetVisit->id]), array_merge([
                'status' => SiteVisitStatus::Completed->value,
                'assigned_staff_id' => $staff->id,
                '_token' => csrf_token(),
            ]))->assertForbidden();

            $this->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $targetVisit->id]), array_merge([
                'note' => 'Unauthorized note attempt',
                'assigned_staff_id' => $staff->id,
                '_token' => csrf_token(),
            ]))->assertForbidden();

            $fresh = $targetVisit->fresh();
            $this->assertSame(SiteVisitStatus::Confirmed, $fresh->status);
            $this->assertSame($originalNotes, $fresh->notes);
            $this->assertSame($originalStaffId, $fresh->assigned_staff_id);
        }
    }

    public function test_staff_cannot_access_admin_visit_approval_rejection_assignment_or_cancel_routes(): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Requested, $staff->id);

        $this->actingAs($staff);
        $this->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->patch(route('admin.site.visit.approve', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertForbidden();
        $this->patch(route('admin.site.visit.reject', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['reason' => 'No'], ['_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['assigned_staff_id' => $staff->id, '_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('admin.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['reason' => 'No'], ['_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
            'scheduled_date' => '2026-08-01',
            'scheduled_time' => '10:00',
            '_token' => csrf_token(),
        ]))->assertForbidden();

        $this->assertSame(SiteVisitStatus::Requested, $visit->fresh()->status);
    }

    #[TestWith(['completed'])]
    #[TestWith(['no_show'])]
    public function test_staff_can_mark_confirmed_assigned_visit_as_completed_or_no_show_and_ignores_tampered_fields(string $target): void
    {
        $staff = $this->createUserWithRole('staff', 'Field Officer Kamal');
        $otherStaff = $this->createUserWithRole('staff');
        $otherCustomer = $this->createCustomerWithProfile();
        $otherProperty = $this->createProperty();

        $visit = $this->createSiteVisit(
            null,
            null,
            SiteVisitStatus::Confirmed,
            $staff->id,
            Carbon::create(2026, 7, 15, 11, 0, 0, config('app.timezone')),
            "Customer note line.\n\n[Approved - 2026-07-01 09:00]: Admin approved.",
        );

        $originalCustomerProfileId = $visit->customer_profile_id;
        $originalPropertyId = $visit->property_id;
        $originalRequestedAt = $visit->requested_at->format('Y-m-d H:i:s');

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => $target,
                'note' => 'Site inspected cleanly.',
                'assigned_staff_id' => $otherStaff->id,
                'customer_profile_id' => $otherCustomer['profile']->id,
                'property_id' => $otherProperty->id,
                'requested_at' => '2027-01-01 00:00:00',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('success', __('ui.staff_visit_status_updated_successfully'));

        $fresh = $visit->fresh();
        $this->assertSame($target, $fresh->status->value);
        $this->assertSame($staff->id, $fresh->assigned_staff_id);
        $this->assertSame($originalCustomerProfileId, $fresh->customer_profile_id);
        $this->assertSame($originalPropertyId, $fresh->property_id);
        $this->assertSame($originalRequestedAt, $fresh->requested_at->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Customer note line.', (string) $fresh->notes);
        $this->assertStringContainsString('[Approved - 2026-07-01 09:00]: Admin approved.', (string) $fresh->notes);
        $this->assertStringContainsString('[Staff: Field Officer Kamal | Status: '.$target, (string) $fresh->notes);
        $this->assertStringContainsString('Site inspected cleanly.', (string) $fresh->notes);
    }

    #[TestWith(['requested'])]
    #[TestWith(['confirmed'])]
    #[TestWith(['cancelled'])]
    public function test_staff_cannot_transition_confirmed_visit_to_disallowed_statuses(string $disallowedTarget): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, $staff->id);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => $disallowedTarget,
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('error', __('ui.staff_visit_invalid_transition'));

        $this->assertSame(SiteVisitStatus::Confirmed, $visit->fresh()->status);
    }

    #[TestWith(['requested', 'completed'])]
    #[TestWith(['requested', 'no_show'])]
    #[TestWith(['completed', 'no_show'])]
    #[TestWith(['cancelled', 'completed'])]
    #[TestWith(['no_show', 'completed'])]
    public function test_staff_cannot_update_status_from_non_confirmed_states(string $from, string $to): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::from($from), $staff->id);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => $to,
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('error', __('ui.staff_visit_invalid_transition'));

        $this->assertSame($from, $visit->fresh()->status->value);
    }

    public function test_staff_status_update_validates_status_and_note_length(): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, $staff->id);

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->patch(route('staff.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => 'bogus',
                'note' => str_repeat('a', 501),
                '_token' => csrf_token(),
            ]))
            ->assertSessionHasErrors(['status', 'note']);

        $this->assertSame(SiteVisitStatus::Confirmed, $visit->fresh()->status);
    }

    public function test_staff_can_append_notes_without_overwriting_customer_or_admin_notes(): void
    {
        $staff = $this->createUserWithRole('staff', 'Agent Nimal');
        $otherStaff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(
            null,
            null,
            SiteVisitStatus::Confirmed,
            $staff->id,
            null,
            "Customer: Please call at gate.\n\n[Approved - 2026-06-28 08:30]: Admin confirmed slot.",
        );

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'note' => 'Met landowner at entrance.',
                'assigned_staff_id' => $otherStaff->id,
                'status' => SiteVisitStatus::Completed->value,
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('success', __('ui.staff_visit_note_added_successfully'));

        $fresh = $visit->fresh();
        $this->assertSame(SiteVisitStatus::Confirmed, $fresh->status);
        $this->assertSame($staff->id, $fresh->assigned_staff_id);
        $this->assertStringContainsString('Customer: Please call at gate.', (string) $fresh->notes);
        $this->assertStringContainsString('[Approved - 2026-06-28 08:30]: Admin confirmed slot.', (string) $fresh->notes);
        $this->assertStringContainsString('[Staff: Agent Nimal | Note -', (string) $fresh->notes);
        $this->assertStringContainsString('Met landowner at entrance.', (string) $fresh->notes);
    }

    public function test_staff_can_add_follow_up_note_on_completed_visit_without_changing_status(): void
    {
        $staff = $this->createUserWithRole('staff', 'Agent Sunila');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Completed, $staff->id, null, 'Initial note.');

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'note' => 'Sent follow-up survey plan via email.',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('staff.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('success', __('ui.staff_visit_note_added_successfully'));

        $fresh = $visit->fresh();
        $this->assertSame(SiteVisitStatus::Completed, $fresh->status);
        $this->assertStringContainsString('Initial note.', (string) $fresh->notes);
        $this->assertStringContainsString('Sent follow-up survey plan via email.', (string) $fresh->notes);
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    public function test_staff_note_requires_non_empty_content_and_respects_max_length(string $emptyNote): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, $staff->id, null, 'Original.');

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => 'en']));

        $this->actingAs($staff)
            ->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'note' => $emptyNote,
                '_token' => csrf_token(),
            ]))
            ->assertSessionHasErrors(['note' => __('ui.staff_visit_note_required')]);

        $this->actingAs($staff)
            ->post(route('staff.site.visit.notes.store', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'note' => str_repeat('x', 501),
                '_token' => csrf_token(),
            ]))
            ->assertSessionHasErrors(['note' => __('ui.visit_notes_max')]);

        $this->assertSame('Original.', $visit->fresh()->notes);
    }

    #[TestWith(['en'])]
    #[TestWith(['ta'])]
    #[TestWith(['si'])]
    public function test_staff_dashboard_index_and_show_render_translated_copy_in_all_locales(string $locale): void
    {
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed, $staff->id);

        $this->actingAs($staff)
            ->get(route('staff.dashboard', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.staff_dashboard_title', [], $locale))
            ->assertDontSee('ui.staff_dashboard_title')
            ->assertDontSee('ui.staff_upcoming_visits');

        $this->actingAs($staff)
            ->get(route('staff.site.visits.index', ['locale' => $locale]))
            ->assertOk()
            ->assertSee(trans('ui.staff_site_visits_title', [], $locale))
            ->assertDontSee('ui.staff_site_visits_title')
            ->assertDontSee('ui.staff_visit_filter_date');

        $this->actingAs($staff)
            ->get(route('staff.site.visit.show', ['locale' => $locale, 'siteVisit' => $visit->id]))
            ->assertOk()
            ->assertSee(trans('ui.staff_visit_add_note_title', [], $locale))
            ->assertDontSee('ui.staff_visit_add_note_title')
            ->assertDontSee('ui.staff_visit_update_status_title');
    }

    /**
     * @return array{user: User, profile: CustomerProfile}
     */
    private function createCustomerWithProfile(?string $name = null): array
    {
        $user = $this->createUserWithRole('customer', $name);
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
            'publication_status' => PublicationStatus::Published->value,
            'availability_status' => AvailabilityStatus::Available->value,
            'published_at' => now(),
        ]);
    }

    private function createSiteVisit(
        ?CustomerProfile $profile = null,
        ?Property $property = null,
        SiteVisitStatus $status = SiteVisitStatus::Requested,
        ?int $assignedStaffId = null,
        ?Carbon $requestedAt = null,
        ?string $notes = 'Initial note.',
    ): SiteVisit {
        $profile ??= $this->createCustomerWithProfile()['profile'];
        $property ??= $this->createProperty();

        return SiteVisit::query()->create([
            'customer_profile_id' => $profile->id,
            'property_id' => $property->id,
            'assigned_staff_id' => $assignedStaffId,
            'requested_at' => $requestedAt ?? Carbon::create(2026, 7, 1, 10, 0, 0, config('app.timezone')),
            'status' => $status,
            'notes' => $notes,
        ]);
    }
}
