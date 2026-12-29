<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->slug,
            'dbId' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'shortTitle' => $this->short_title,
            'description' => $this->description,
            'motif' => $this->motif,
            'image' => MediaUrl::resolve($this->image_path),
            'webp' => MediaUrl::resolve($this->webp_path),
            'productsCount' => (int) ($this->products_count ?? $this->products()->where('is_active', true)->count()),
        ];
    }
}
