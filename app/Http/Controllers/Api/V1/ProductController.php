<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['category', 'images']);

        if ($category = trim((string) $request->query('category', ''))) {
            if ($category !== 'all') {
                $query->whereHas('category', fn ($q) => $q->where('slug', $category));
            }
        }

        if ($request->boolean('customisable')) {
            $query->where('customisable', true);
        }

        if ($request->boolean('featured')) {
            $query->where('featured', true);
        }

        if ($request->boolean('best_seller')) {
            $query->where('best_seller', true);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(price_inr, starting_price_inr, 999999999) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(price_inr, starting_price_inr, 0) DESC'),
            'newest' => $query->latest(),
            default => $query->orderBy('sort_order'),
        };

        $products = $query->get();

        return response()->json([
            'data' => ProductResource::collection($products)->resolve(),
            'meta' => [
                'total' => $products->count(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->with(['category', 'images'])
            ->firstOrFail();

        $sameCategory = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->with(['category', 'images'])
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        $related = $sameCategory;
        if ($related->count() < 3) {
            $more = Product::query()
                ->where('is_active', true)
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->with(['category', 'images'])
                ->orderBy('sort_order')
                ->limit(3 - $related->count())
                ->get();
            $related = $related->concat($more);
        }

        return response()->json([
            'data' => (new ProductResource($product))->resolve(),
            'related' => ProductResource::collection($related)->resolve(),
        ]);
    }
}
