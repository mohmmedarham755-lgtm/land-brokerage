<?php

namespace Tests\Feature\Database;

use App\Models\SiteVisit;
use App\Models\User;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;

class SiteVisitRelationshipsTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_site_visits_relate_to_customer_property_and_assigned_staff(): void
    {
        $customer = $this->createCustomerProfile();
        $property = $this->createProperty();
        $staff = User::factory()->create();
        $visit = SiteVisit::query()->create([
            'customer_profile_id' => $customer->id,
            'property_id' => $property->id,
            'assigned_staff_id' => $staff->id,
            'requested_at' => '2026-12-24 10:30:00',
            'status' => 'requested',
            'notes' => 'Please call before arrival.',
        ]);

        $this->assertSame($customer->id, $visit->customerProfile->id);
        $this->assertSame($property->id, $visit->property->id);
        $this->assertSame($staff->id, $visit->assignedStaff->id);
    }
}
