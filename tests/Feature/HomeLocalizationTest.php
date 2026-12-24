<?php

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Models\District;
use App\Models\Province;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class HomeLocalizationTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_homepage_renders_in_each_supported_language(): void
    {
        foreach ([
            'en' => 'Land and property, thoughtfully connected.',
            'ta' => 'நிலமும் சொத்தும், சிந்தனையுடன் இணைக்கப்பட்டவை.',
            'si' => 'ඉඩම් සහ දේපළ, අර්ථවත් ලෙස සම්බන්ධ කරමු.',
        ] as $locale => $headline) {
            $this->get('/'.$locale)
                ->assertOk()
                ->assertSee('<html lang="'.$locale.'"', false)
                ->assertSee($headline);
        }
    }

    public function test_unsupported_locales_are_not_available(): void
    {
        $this->get('/fr')->assertNotFound();
    }

    public function test_homepage_renders_only_published_available_properties(): void
    {
        $published = $this->createProperty();
        $published->update([
            'publication_status' => PublicationStatus::Published,
            'availability_status' => AvailabilityStatus::Available,
            'published_at' => now(),
        ]);
        $draft = $this->createProperty();
        $draft->update([
            'publication_status' => PublicationStatus::Draft,
            'availability_status' => AvailabilityStatus::Available,
            'title' => 'Draft property that must stay hidden',
        ]);

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('Test property')
            ->assertDontSee('Draft property that must stay hidden')
            ->assertSee('Recently Added Properties');
    }

    public function test_search_filters_properties_by_listing_category_location_and_price(): void
    {
        $property = $this->createProperty();
        $property->update([
            'publication_status' => PublicationStatus::Published,
            'availability_status' => AvailabilityStatus::Available,
            'listing_type' => 'sale',
            'price' => '2500000.00',
            'published_at' => now(),
        ]);

        $province = $property->city->district->province;
        $district = $property->city->district;

        $this->get('/en?listing_type=sale&category='.$property->property_category_id
            .'&province='.$province->id.'&district='.$district->id.'&city='.$property->city_id
            .'&min_price=2000000&max_price=3000000')
            ->assertOk()
            ->assertSee('Test property');

        $this->get('/en?listing_type=rental&min_price=2000000&max_price=3000000')
            ->assertOk()
            ->assertSee('No properties found matching your search criteria.');
    }

    public function test_inconsistent_location_filters_show_validation_feedback(): void
    {
        $property = $this->createProperty();
        $otherProvince = Province::query()->create([
            'name' => 'Southern Test',
            'slug' => 'southern-test',
        ]);
        $otherDistrict = District::query()->create([
            'province_id' => $otherProvince->id,
            'name' => 'Galle Test',
            'slug' => 'galle-test',
        ]);

        $this->get('/en?province='.$property->city->district->province_id.'&district='.$otherDistrict->id)
            ->assertOk()
            ->assertSee('Please check your search.')
            ->assertSee('The selected district and city must belong');
    }

    public function test_invalid_price_bounds_show_validation_feedback(): void
    {
        $this->get('/en?min_price=5000000&max_price=1000000')
            ->assertOk()
            ->assertSee('Minimum price must not exceed maximum price.');
    }
}
