<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\CatalogueCache;
use App\Support\WhatsAppLinkBuilder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('api.v1.sitemap', CatalogueCache::TTL_SECONDS, function () {
            $base = WhatsAppLinkBuilder::siteUrl();
            $urls = [
                ['loc' => "{$base}/", 'priority' => '1.0'],
                ['loc' => "{$base}/shop", 'priority' => '0.9'],
                ['loc' => "{$base}/gallery", 'priority' => '0.8'],
                ['loc' => "{$base}/custom-order", 'priority' => '0.8'],
                ['loc' => "{$base}/our-story", 'priority' => '0.7'],
                ['loc' => "{$base}/contact", 'priority' => '0.7'],
            ];

            Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['slug', 'updated_at'])
                ->each(function ($cat) use (&$urls, $base) {
                    $urls[] = [
                        'loc' => "{$base}/shop?category={$cat->slug}",
                        'lastmod' => $cat->updated_at?->toAtomString(),
                        'priority' => '0.8',
                    ];
                });

            Product::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['slug', 'updated_at'])
                ->each(function ($product) use (&$urls, $base) {
                    $urls[] = [
                        'loc' => "{$base}/product/{$product->slug}",
                        'lastmod' => $product->updated_at?->toAtomString(),
                        'priority' => '0.8',
                    ];
                });

            $lines = ['<?xml version="1.0" encoding="UTF-8"?>'];
            $lines[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            foreach ($urls as $entry) {
                $loc = htmlspecialchars($entry['loc'], ENT_XML1);
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                if (! empty($entry['lastmod'])) {
                    $lines[] = "    <lastmod>{$entry['lastmod']}</lastmod>";
                }
                $lines[] = "    <priority>{$entry['priority']}</priority>";
                $lines[] = '  </url>';
            }
            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
