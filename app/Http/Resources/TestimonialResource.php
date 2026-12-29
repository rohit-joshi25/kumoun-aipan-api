<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestimonialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => 'rev-'.str_pad((string) $this->id, 2, '0', STR_PAD_LEFT),
            'name' => $this->name,
            'location' => $this->location,
            'productName' => $this->product_name,
            'quote' => $this->quote,
        ];
    }
}
