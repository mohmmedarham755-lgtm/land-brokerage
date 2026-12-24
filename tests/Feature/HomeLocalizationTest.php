<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeLocalizationTest extends TestCase
{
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
}
