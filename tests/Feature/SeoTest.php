<?php

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use Tests\Feature\Database\Concerns\CreatesDatabaseRecords;
use Tests\Feature\Database\MySqlDatabaseTestCase;

class SeoTest extends MySqlDatabaseTestCase
{
    use CreatesDatabaseRecords;

    public function test_homepage_has_canonical_url_for_each_locale(): void
    {
        foreach (['en', 'ta', 'si'] as $locale) {
            $this->get('/'.$locale)
                ->assertOk()
                ->assertSee('<link rel="canonical" href="', false);
        }
    }

    public function test_homepage_has_hreflang_tags_for_all_locales(): void
    {
        $response = $this->get('/en')->assertOk();

        foreach (['en', 'ta', 'si'] as $locale) {
            $response->assertSee('hreflang="'.$locale.'"', false);
        }
        $response->assertSee('hreflang="x-default"', false);
    }

    public function test_homepage_has_open_graph_metadata(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta property="og:description"', false)
            ->assertSee('<meta property="og:url"', false)
            ->assertSee('<meta property="og:site_name"', false);
    }

    public function test_homepage_has_twitter_card_metadata(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:title"', false)
            ->assertSee('<meta name="twitter:description"', false);
    }

    public function test_sitemap_returns_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee('<loc>', false);
    }

    public function test_sitemap_includes_all_locales(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        foreach (['en', 'ta', 'si'] as $locale) {
            $response->assertSee('/'.$locale.'</loc>', false);
        }
    }

    public function test_sitemap_does_not_expose_unpublished_properties(): void
    {
        $property = $this->createProperty();
        $property->update([
            'publication_status' => PublicationStatus::Draft,
            'availability_status' => AvailabilityStatus::Available,
            'title' => 'Secret unpublished property',
        ]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $response->assertDontSee('Secret unpublished property', false);
    }

    public function test_robots_txt_is_accessible(): void
    {
        $this->get('/robots.txt')->assertOk();
    }

    public function test_404_page_renders(): void
    {
        $this->get('/en/nonexistent-route-12345')->assertNotFound();
    }

    public function test_homepage_renders_in_all_locales_with_seo_tags(): void
    {
        foreach (['en', 'ta', 'si'] as $locale) {
            $this->get('/'.$locale)
                ->assertOk()
                ->assertSee('<link rel="canonical"', false)
                ->assertSee('hreflang="'.$locale.'"', false);
        }
    }
}
