<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\GalleryItemResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\TestimonialResource;
use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\Testimonial;
use App\Support\CatalogueCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class BootstrapController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $payload = Cache::remember('api.v1.bootstrap', CatalogueCache::TTL_SECONDS, function () {
            $categories = Category::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->get();

            $featured = Product::query()
                ->where('is_active', true)
                ->where('featured', true)
                ->with(['category', 'images'])
                ->orderBy('sort_order')
                ->limit(6)
                ->get();

            $galleryPreview = GalleryItem::query()
                ->where('is_active', true)
                ->with('category')
                ->orderBy('sort_order')
                ->limit(6)
                ->get();

            $testimonials = Testimonial::query()
                ->where('is_approved', true)
                ->orderBy('sort_order')
                ->get();

            return [
                'settings' => SettingsController::payload(),
                'categories' => CategoryResource::collection($categories)->resolve(),
                'featuredProducts' => ProductResource::collection($featured)->resolve(),
                'galleryPreview' => GalleryItemResource::collection($galleryPreview)->resolve(),
                'testimonials' => TestimonialResource::collection($testimonials)->resolve(),
                'productsCount' => Product::query()->where('is_active', true)->count(),
            ];
        });

        return response()->json(['data' => $payload]);
    }
}
