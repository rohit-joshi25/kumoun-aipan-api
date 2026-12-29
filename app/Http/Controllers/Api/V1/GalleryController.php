<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GalleryItemResource;
use App\Models\GalleryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = GalleryItem::query()
            ->where('is_active', true)
            ->with('category')
            ->orderBy('sort_order');

        if ($category = trim((string) $request->query('category', ''))) {
            if (strcasecmp($category, 'all') !== 0) {
                $query->whereHas('category', fn ($q) => $q
                    ->where('slug', $category)
                    ->orWhere('name', $category));
            }
        }

        $items = $query->get();

        return response()->json([
            'data' => GalleryItemResource::collection($items)->resolve(),
            'meta' => [
                'total' => $items->count(),
            ],
        ]);
    }
}
