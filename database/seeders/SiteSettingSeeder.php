<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/catalogue.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $brand = $data['brand'];
        $defaultOgImage = isset($brand['defaultOgImage'])
            ? ltrim(preg_replace('#^/images/#', '', $brand['defaultOgImage']), '/')
            : null;

        SiteSetting::setValue('brand', [
            'name' => $brand['name'],
            'wordmark' => $brand['wordmark'],
            'tagline' => $brand['tagline'],
            'region' => $brand['region'],
            'announcement' => $brand['announcement'],
            'marquee_items' => $brand['marqueeItems'] ?? [],
            'whatsapp_number' => $brand['whatsappNumber'],
            'whatsapp_display' => $brand['whatsappDisplay'],
            'email' => $brand['email'],
            'instagram_handle' => $brand['instagramHandle'],
            'instagram_url' => $brand['instagramUrl'],
            'facebook_name' => $brand['facebookName'],
            'facebook_url' => $brand['facebookUrl'],
            'site_url' => $brand['siteUrl'],
            'default_og_image' => $defaultOgImage,
        ]);
    }
}
