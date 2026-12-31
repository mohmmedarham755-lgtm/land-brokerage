<?php

namespace Tests\Feature\Admin;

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

class AdminSiteVisitsTest extends MySqlDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_for_all_admin_site_visit_routes(): void
    {
        $visit = $this->createSiteVisit();

        $this->get(route('admin.site.visits.index', ['locale' => 'en']))->assertRedirect(route('login', ['locale' => 'en']));
        $this->get(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('admin.site.visit.approve', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('admin.site.visit.reject', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['reason' => 'No access'], ['_token' => csrf_token()]))->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('admin.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertRedirect(route('login', ['locale' => 'en']));
        $this->patch(route('admin.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['reason' => 'No access'], ['_token' => csrf_token()]))->assertRedirect(route('login', ['locale' => 'en']));
    }

    #[TestWith(['customer'])]
    #[TestWith(['staff'])]
    public function test_non_admin_roles_receive_403_for_all_admin_site_visit_routes(string $roleSlug): void
    {
        $visit = $this->createSiteVisit();
        $actor = $this->createUserWithRole($roleSlug);

        $this->actingAs($actor);

        $this->get(route('admin.site.visits.index', ['locale' => 'en']))->assertForbidden();
        $this->get(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))->assertForbidden();
        $this->patch(route('admin.site.visit.approve', ['locale' => 'en', 'siteVisit' => $visit->id]), ['_token' => csrf_token()])->assertForbidden();
        $this->patch(route('admin.site.visit.reject', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['reason' => 'Blocked'], ['_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
            'scheduled_date' => '2026-07-01',
            'scheduled_time' => '10:00',
            '_token' => csrf_token(),
        ]))->assertForbidden();
        $this->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['assigned_staff_id' => null, '_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('admin.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['status' => SiteVisitStatus::Confirmed->value, '_token' => csrf_token()]))->assertForbidden();
        $this->patch(route('admin.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge(['reason' => 'Blocked', '_token' => csrf_token()]))->assertForbidden();
    }

    public function test_admin_without_site_visits_manage_permission_receives_403(): void
    {
        $visit = $this->createSiteVisit();
        $admin = $this->createUserWithRole('admin');
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
        $permission = Permission::query()->where('slug', 'site_visits.manage')->firstOrFail();
        $adminRole->permissions()->detach($permission->id);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertForbidden();
    }

    public function test_admin_can_list_all_visits_and_filter_by_status_property_customer_staff_date_and_search(): void
    {
        $admin = $this->createUserWithRole('admin');
        $staffA = $this->createUserWithRole('staff', 'Kamal Perera');
        $staffB = $this->createUserWithRole('staff', 'Nimal Silva');
        $customerA = $this->createCustomerWithProfile('Amaya Fernando');
        $customerB = $this->createCustomerWithProfile('Ruwan Jayasinghe');
        $propertyA = $this->createProperty('Colombo Sunset Plot');
        $propertyB = $this->createProperty('Kandy Hill Villa');

        $visitA = $this->createSiteVisit(
            $customerA['profile'],
            $propertyA,
            SiteVisitStatus::Confirmed,
            $staffA->id,
            Carbon::create(2026, 7, 10, 10, 0, 0, config('app.timezone')),
            'Near lake entrance',
        );
        $visitB = $this->createSiteVisit(
            $customerB['profile'],
            $propertyB,
            SiteVisitStatus::Requested,
            null,
            Carbon::create(2026, 8, 15, 14, 0, 0, config('app.timezone')),
            'Morning preferred',
        );

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => in_array($visitA->id, $paginator->pluck('id')->all(), true)
                && in_array($visitB->id, $paginator->pluck('id')->all(), true));

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'status' => 'confirmed']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'property_id' => $propertyB->id]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitB->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'customer_profile_id' => $customerA['profile']->id]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'assigned_staff_id' => $staffA->id]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'assigned_staff_id' => 'unassigned']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitB->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', [
                'locale' => 'en',
                'date_from' => '2026-07-01',
                'date_to' => '2026-07-31',
            ]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'search' => 'Amaya']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->pluck('id')->all() === [$visitA->id]);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'assigned_staff_id' => $staffB->id]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->total() === 0);
    }

    public function test_admin_index_paginates_visits_at_15_per_page(): void
    {
        $admin = $this->createUserWithRole('admin');
        $customer = $this->createCustomerWithProfile();
        $property = $this->createProperty();

        for ($i = 0; $i < 17; $i++) {
            $this->createSiteVisit($customer['profile'], $property, SiteVisitStatus::Requested);
        }

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->count() === 15 && $paginator->total() === 17);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('siteVisits', fn ($paginator): bool => $paginator->count() === 2);
    }

    public function test_admin_show_displays_complete_details_and_escapes_notes(): void
    {
        $admin = $this->createUserWithRole('admin');
        $staff = $this->createUserWithRole('staff', 'Assigned Field Agent');
        $customer = $this->createCustomerWithProfile('Samanthi Perera');
        $property = $this->createProperty('Negombo Coastal Land');
        $inquiry = Inquiry::query()->create([
            'customer_profile_id' => $customer['profile']->id,
            'property_id' => $property->id,
            'contact_name' => $customer['user']->name,
            'contact_email' => $customer['user']->email,
            'message' => 'Need clear deed info.',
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

        $response = $this->actingAs($admin)
            ->get(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]));

        $response->assertOk();
        $response->assertSee('Negombo Coastal Land');
        $response->assertSee('Samanthi Perera');
        $response->assertSee('Assigned Field Agent');
        $response->assertSee('Need clear deed info.');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    #[TestWith(['en'])]
    #[TestWith(['ta'])]
    #[TestWith(['si'])]
    public function test_admin_site_visits_index_renders_translated_copy_in_all_locales(string $locale): void
    {
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => $locale]));

        $response->assertOk();
        $response->assertSee(trans('ui.admin_site_visits_title', [], $locale));
        $response->assertDontSee('ui.admin_site_visits_title');
        $response->assertDontSee('ui.admin_visit_no_results');
    }

    public function test_admin_can_approve_pending_visit_with_optional_staff_and_note(): void
    {
        $admin = $this->createUserWithRole('admin');
        $staff = $this->createUserWithRole('staff');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Requested, null, null, 'Customer original note.');

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $response = $this->actingAs($admin)
            ->patch(route('admin.site.visit.approve', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'assigned_staff_id' => $staff->id,
                'notes' => 'Confirmed with landowner.',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]));

        $response->assertSessionHas('success', __('ui.admin_visit_approved_successfully'));

        $fresh = $visit->fresh();
        $this->assertSame(SiteVisitStatus::Confirmed, $fresh->status);
        $this->assertSame($staff->id, $fresh->assigned_staff_id);
        $this->assertStringContainsString('Customer original note.', (string) $fresh->notes);
        $this->assertStringContainsString('Confirmed with landowner.', (string) $fresh->notes);
    }

    public function test_admin_can_reject_pending_visit_with_recorded_reason(): void
    {
        $admin = $this->createUserWithRole('admin');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Requested, null, null, 'Original note.');

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.reject', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'reason' => 'Property owner unavailable on requested date.',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('success', __('ui.admin_visit_rejected_successfully'));

        $fresh = $visit->fresh();
        $this->assertSame(SiteVisitStatus::Cancelled, $fresh->status);
        $this->assertStringContainsString('Original note.', (string) $fresh->notes);
        $this->assertStringContainsString('[Rejected -', (string) $fresh->notes);
        $this->assertStringContainsString('Property owner unavailable on requested date.', (string) $fresh->notes);
    }

    public function test_reject_and_cancel_require_reason(): void
    {
        $admin = $this->createUserWithRole('admin');
        $requestedVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Requested);
        $confirmedVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.reject', ['locale' => 'en', 'siteVisit' => $requestedVisit->id]), array_merge([], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['reason' => __('ui.admin_visit_reason_required')]);

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $confirmedVisit->id]), array_merge([], ['_token' => csrf_token()]))
            ->assertSessionHasErrors(['reason' => __('ui.admin_visit_reason_required')]);
    }

    public function test_admin_can_reschedule_active_visit_using_requested_at_and_rejects_past_or_terminal(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 15, 10, 0, 0, config('app.timezone')));

        $admin = $this->createUserWithRole('admin');
        $activeVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed);
        $completedVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Completed);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $activeVisit->id]), array_merge([
                'scheduled_date' => '2026-07-05',
                'scheduled_time' => '15:45',
                'reason' => 'Moved per customer call.',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $activeVisit->id]))
            ->assertSessionHas('success', __('ui.admin_visit_rescheduled_successfully'));

        $freshActive = $activeVisit->fresh();
        $this->assertSame('2026-07-05 15:45:00', $freshActive->requested_at->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Moved per customer call.', (string) $freshActive->notes);

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $activeVisit->id]), array_merge([
                'scheduled_date' => '2026-06-14',
                'scheduled_time' => '10:00',
                '_token' => csrf_token(),
            ]))
            ->assertSessionHasErrors(['scheduled_date' => __('ui.visit_preferred_datetime_future')]);

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $activeVisit->id]), array_merge([
                'scheduled_date' => '2026-02-30',
                'scheduled_time' => '10:00',
                '_token' => csrf_token(),
            ]))
            ->assertSessionHasErrors(['scheduled_date']);

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.reschedule', ['locale' => 'en', 'siteVisit' => $completedVisit->id]), array_merge([
                'scheduled_date' => '2026-07-10',
                'scheduled_time' => '11:00',
                '_token' => csrf_token(),
            ]))
            ->assertSessionHas('error', __('ui.admin_visit_cannot_reschedule_terminal'));
    }

    public function test_admin_can_assign_and_unassign_eligible_staff_only(): void
    {
        $admin = $this->createUserWithRole('admin');
        $otherAdmin = $this->createUserWithRole('admin');
        $customer = $this->createCustomerWithProfile();
        $staff = $this->createUserWithRole('staff');
        $deletedStaff = $this->createUserWithRole('staff');
        $deletedStaff->delete();
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Requested);
        $cancelledVisit = $this->createSiteVisit(null, null, SiteVisitStatus::Cancelled);

        // Assign valid staff
        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'assigned_staff_id' => $staff->id,
                '_token' => csrf_token(),
            ]))
            ->assertSessionHas('success', __('ui.admin_visit_staff_assigned_successfully'));

        $this->assertSame($staff->id, $visit->fresh()->assigned_staff_id);

        // Reject ineligible targets: customer, admin, deleted staff, non-existent
        foreach ([$customer['user']->id, $otherAdmin->id, $deletedStaff->id, 999999] as $invalidId) {
            $this->actingAs($admin)
                ->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                    'assigned_staff_id' => $invalidId,
                    '_token' => csrf_token(),
                ]))
                ->assertSessionHasErrors(['assigned_staff_id' => __('ui.admin_visit_staff_invalid')]);

            $this->assertSame($staff->id, $visit->fresh()->assigned_staff_id);
        }

        // Unassign staff
        $this->actingAs($admin)
            ->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'assigned_staff_id' => null,
                '_token' => csrf_token(),
            ]))
            ->assertSessionHas('success', __('ui.admin_visit_staff_unassigned_successfully'));

        $this->assertNull($visit->fresh()->assigned_staff_id);

        // Cannot assign on terminal visit
        $this->actingAs($admin)
            ->patch(route('admin.site.visit.assign', ['locale' => 'en', 'siteVisit' => $cancelledVisit->id]), array_merge([
                'assigned_staff_id' => $staff->id,
                '_token' => csrf_token(),
            ]))
            ->assertSessionHas('error', __('ui.admin_visit_cannot_assign_terminal'));

        $this->assertNull($cancelledVisit->fresh()->assigned_staff_id);
    }

    #[TestWith(['requested', 'completed'])]
    #[TestWith(['requested', 'no_show'])]
    #[TestWith(['requested', 'requested'])]
    #[TestWith(['confirmed', 'requested'])]
    #[TestWith(['confirmed', 'confirmed'])]
    #[TestWith(['completed', 'confirmed'])]
    #[TestWith(['completed', 'cancelled'])]
    #[TestWith(['cancelled', 'confirmed'])]
    #[TestWith(['cancelled', 'requested'])]
    #[TestWith(['no_show', 'confirmed'])]
    #[TestWith(['no_show', 'completed'])]
    public function test_invalid_status_transitions_are_blocked(string $from, string $to): void
    {
        $admin = $this->createUserWithRole('admin');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::from($from));

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => $to,
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('error', __('ui.admin_visit_invalid_transition'));

        $this->assertSame($from, $visit->fresh()->status->value);
    }

    #[TestWith(['completed'])]
    #[TestWith(['no_show'])]
    public function test_confirmed_visit_can_transition_to_completed_or_no_show(string $target): void
    {
        $admin = $this->createUserWithRole('admin');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.status', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'status' => $target,
                'notes' => 'Updated after visit window.',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('success', __('ui.admin_visit_status_updated_successfully'));

        $this->assertSame($target, $visit->fresh()->status->value);
    }

    public function test_admin_can_cancel_confirmed_visit_with_recorded_reason(): void
    {
        $admin = $this->createUserWithRole('admin');
        $visit = $this->createSiteVisit(null, null, SiteVisitStatus::Confirmed);

        $this->actingAs($admin)
            ->get(route('admin.site.visits.index', ['locale' => 'en']));

        $this->actingAs($admin)
            ->patch(route('admin.site.visit.cancel', ['locale' => 'en', 'siteVisit' => $visit->id]), array_merge([
                'reason' => 'Adverse weather warning.',
                '_token' => csrf_token(),
            ]))
            ->assertRedirect(route('admin.site.visit.show', ['locale' => 'en', 'siteVisit' => $visit->id]))
            ->assertSessionHas('success', __('ui.admin_visit_cancelled_successfully'));

        $fresh = $visit->fresh();
        $this->assertSame(SiteVisitStatus::Cancelled, $fresh->status);
        $this->assertNull($fresh->deleted_at);
        $this->assertStringContainsString('[Cancelled -', (string) $fresh->notes);
        $this->assertStringContainsString('Adverse weather warning.', (string) $fresh->notes);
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
