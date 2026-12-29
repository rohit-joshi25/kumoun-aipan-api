<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/catalogue.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        foreach ($data['categories'] as $index => $category) {
            $imagePath = isset($category['image'])
                ? ltrim(preg_replace('#^/images/#', '', $category['image']), '/')
                : null;

            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'short_title' => $category['shortTitle'] ?? $category['name'],
                    'description' => $category['description'] ?? null,
                    'motif' => $category['motif'] ?? 'traditional-chauk',
                    'image_path' => $imagePath,
                    'webp_path' => $category['webp'] ?? null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
