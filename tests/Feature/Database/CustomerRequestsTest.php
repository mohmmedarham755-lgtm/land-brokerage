<?php

namespace Tests\Feature\Database;

use App\Models\BuyRequest;
use App\Models\SellRequest;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;

class CustomerRequestsTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_buy_and_sell_requests_relate_to_customer_and_location(): void
    {
        $customer = $this->createCustomerProfile();
        $property = $this->createProperty();
        $buyRequest = BuyRequest::query()->create([
            'customer_profile_id' => $customer->id,
            'preferred_city_id' => $property->city_id,
            'property_category_id' => $property->property_category_id,
            'budget_min' => '1000000.00',
            'budget_max' => '5000000.00',
            'land_size_min' => '10.0000',
            'land_size_max' => '20.0000',
            'measurement_unit' => 'perches',
            'purpose' => 'Residential',
            'additional_requirements' => 'Road access required.',
        ]);
        $sellRequest = SellRequest::query()->create([
            'customer_profile_id' => $customer->id,
            'owner_name' => 'Property owner',
            'contact_phone' => '+94771112222',
            'city_id' => $property->city_id,
            'land_size' => '15.0000',
            'measurement_unit' => 'perches',
            'expected_price' => '3500000.00',
            'description' => 'Land with road access.',
        ]);

        $this->assertSame($customer->id, $buyRequest->customerProfile->id);
        $this->assertSame($property->city_id, $buyRequest->preferredCity->id);
        $this->assertSame($customer->id, $sellRequest->customerProfile->id);
        $this->assertSame($property->city_id, $sellRequest->city->id);
    }
}
