<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\CatalogueCache;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    public static function payload(): array
    {
        return Cache::remember('api.v1.settings', CatalogueCache::TTL_SECONDS, function () {
            $brand = SiteSetting::getValue('brand', []);

            return [
                'name' => $brand['name'] ?? config('app.name', 'Kumoun Aipan Art'),
                'wordmark' => $brand['wordmark'] ?? 'Kumoun Aipan Art',
                'tagline' => $brand['tagline'] ?? '',
                'region' => $brand['region'] ?? '',
                'announcement' => $brand['announcement'] ?? '',
                'marqueeItems' => array_values($brand['marquee_items'] ?? []),
                'whatsappNumber' => $brand['whatsapp_number'] ?? '',
                'whatsappDisplay' => $brand['whatsapp_display'] ?? '',
                'email' => $brand['email'] ?? '',
                'instagramHandle' => $brand['instagram_handle'] ?? '',
                'instagramUrl' => $brand['instagram_url'] ?? '',
                'facebookName' => $brand['facebook_name'] ?? '',
                'facebookUrl' => $brand['facebook_url'] ?? '',
                'siteUrl' => $brand['site_url'] ?? '',
                'defaultOgImage' => MediaUrl::resolve($brand['default_og_image'] ?? null),
            ];
        });
    }

    public function show(): JsonResponse
    {
        return response()->json(['data' => self::payload()]);
    }
}
