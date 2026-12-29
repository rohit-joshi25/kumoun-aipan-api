<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\GalleryItem;
use Illuminate\Database\Seeder;

class GalleryItemSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/catalogue.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $categoriesByName = Category::query()->pluck('id', 'name');

        foreach ($data['gallery'] as $index => $item) {
            $categoryId = $categoriesByName[$item['category']] ?? null;
            if (! $categoryId) {
                continue;
            }

            $imagePath = ltrim(preg_replace('#^/images/#', '', $item['image']), '/');

            GalleryItem::query()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'category_id' => $categoryId,
                    'aspect' => $item['aspect'] ?? 'wide',
                    'caption' => $item['caption'] ?? null,
                    'image_path' => $imagePath,
                    'webp_path' => $item['webp'] ?? null,
                    'alt' => $item['alt'] ?? $item['title'],
                    'motif' => $item['motif'] ?? 'traditional-chauk',
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
