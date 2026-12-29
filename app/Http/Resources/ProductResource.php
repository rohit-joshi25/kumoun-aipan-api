<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $images = $this->relationLoaded('images')
            ? $this->images
            : $this->images()->get();

        return [
            'id' => $this->sku,
            'dbId' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => $this->category?->name,
            'categorySlug' => $this->category?->slug,
            'pricingType' => $this->pricing_type,
            'price' => $this->price_inr,
            'compareAtPrice' => $this->compare_at_price_inr,
            'discountPercent' => $this->discountPercent(),
            'startingPrice' => $this->starting_price_inr,
            'priceLabel' => $this->price_label ?: 'Ask price on WhatsApp',
            'customisable' => (bool) $this->customisable,
            'customisationDetails' => $this->customisation_details,
            'shortDescription' => $this->short_description,
            'description' => $this->description,
            'dimensions' => $this->dimensions,
            'materials' => $this->materials,
            'featured' => (bool) $this->featured,
            'bestSeller' => (bool) $this->best_seller,
            'motif' => $this->motif,
            'images' => $images->map(fn ($img) => [
                'src' => MediaUrl::resolve($img->path),
                'webp' => MediaUrl::resolve($img->webp_path),
                'alt' => $img->alt ?: $this->name,
                'isPrimary' => (bool) $img->is_primary,
            ])->values()->all(),
        ];
    }
}
