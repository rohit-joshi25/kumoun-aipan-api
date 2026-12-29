<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/catalogue.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $categories = Category::query()->pluck('id', 'slug');

        foreach ($data['products'] as $index => $item) {
            $categoryId = $categories[$item['categorySlug']] ?? null;
            if (! $categoryId) {
                continue;
            }

            $product = Product::query()->updateOrCreate(
                ['sku' => $item['id']],
                [
                    'slug' => $item['slug'],
                    'category_id' => $categoryId,
                    'name' => $item['name'],
                    'pricing_type' => $item['pricingType'] ?? 'request',
                    'price_inr' => $item['price'] ?? null,
                    'starting_price_inr' => $item['startingPrice'] ?? null,
                    'price_label' => $item['priceLabel'] ?? 'Ask price on WhatsApp',
                    'customisable' => (bool) ($item['customisable'] ?? true),
                    'customisation_details' => $item['customisationDetails'] ?? null,
                    'short_description' => $item['shortDescription'] ?? '',
                    'description' => $item['description'] ?? '',
                    'dimensions' => $item['dimensions'] ?? null,
                    'materials' => $item['materials'] ?? null,
                    'featured' => (bool) ($item['featured'] ?? false),
                    'best_seller' => (bool) ($item['bestSeller'] ?? false),
                    'motif' => $item['motif'] ?? 'traditional-chauk',
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );

            $product->images()->delete();
            foreach (($item['images'] ?? []) as $imgIndex => $img) {
                $path = ltrim(preg_replace('#^/images/#', '', $img['src']), '/');
                $product->images()->create([
                    'path' => $path,
                    'webp_path' => $img['webp'] ?? null,
                    'alt' => $img['alt'] ?? $item['name'],
                    'is_primary' => $imgIndex === 0,
                    'sort_order' => $imgIndex + 1,
                ]);
            }
        }
    }
}
