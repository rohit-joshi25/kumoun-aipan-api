<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Support\CatalogueCache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $flush = static fn () => CatalogueCache::flush();

        foreach ([
            Category::class,
            Product::class,
            ProductImage::class,
            GalleryItem::class,
            Testimonial::class,
            SiteSetting::class,
        ] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }
    }
}
