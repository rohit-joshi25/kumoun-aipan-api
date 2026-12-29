<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TestimonialResource;
use App\Models\Testimonial;
use App\Support\CatalogueCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TestimonialController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Cache::remember('api.v1.testimonials', CatalogueCache::TTL_SECONDS, function () {
            $rows = Testimonial::query()
                ->where('is_approved', true)
                ->orderBy('sort_order')
                ->get();

            return TestimonialResource::collection($rows)->resolve();
        });

        return response()->json(['data' => $items]);
    }
}
