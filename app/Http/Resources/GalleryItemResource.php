<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GalleryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => 'gal-'.str_pad((string) $this->id, 2, '0', STR_PAD_LEFT),
            'dbId' => $this->id,
            'title' => $this->title,
            'category' => $this->category?->name,
            'categorySlug' => $this->category?->slug,
            'motif' => $this->motif,
            'aspect' => $this->aspect,
            'caption' => $this->caption,
            'image' => MediaUrl::resolve($this->image_path),
            'webp' => MediaUrl::resolve($this->webp_path),
            'alt' => $this->alt ?: $this->title,
        ];
    }
}
