<?php

namespace Tests\Feature\Database;

use App\Models\Inquiry;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;

class InquiryRelationshipsTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_customer_inquiries_relate_to_their_property_and_notes(): void
    {
        $customer = $this->createCustomerProfile();
        $property = $this->createProperty();
        $inquiry = Inquiry::query()->create([
            'customer_profile_id' => $customer->id,
            'property_id' => $property->id,
            'contact_name' => 'Test customer',
            'contact_email' => 'customer@example.test',
            'source' => 'website',
            'status' => 'new',
            'message' => 'I am interested in this land.',
        ]);
        $inquiry->notes()->create(['note' => 'Initial call requested.']);

        $this->assertSame($customer->id, $inquiry->customerProfile->id);
        $this->assertSame($property->id, $inquiry->property->id);
        $this->assertSame('Initial call requested.', $inquiry->notes->sole()->note);
    }
}
