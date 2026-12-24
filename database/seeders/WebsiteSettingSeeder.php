<?php

namespace Database\Seeders;

use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

class WebsiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'site.currency' => ['value' => 'LKR', 'type' => 'string', 'group' => 'regional', 'is_public' => true],
            'site.default_locale' => ['value' => 'en', 'type' => 'string', 'group' => 'regional', 'is_public' => true],
            'site.supported_locales' => ['value' => '["en","ta","si"]', 'type' => 'json', 'group' => 'regional', 'is_public' => true],
            'site.contact_email' => ['value' => null, 'type' => 'string', 'group' => 'contact', 'is_public' => true],
            'site.contact_phone' => ['value' => null, 'type' => 'string', 'group' => 'contact', 'is_public' => true],
        ] as $key => $settings) {
            WebsiteSetting::query()->firstOrCreate(
                ['key' => $key],
                $settings,
            );
        }
    }
}
