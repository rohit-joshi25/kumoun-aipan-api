<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'slug',
        'category_id',
        'name',
        'pricing_type',
        'price_inr',
        'compare_at_price_inr',
        'starting_price_inr',
        'price_label',
        'customisable',
        'customisation_details',
        'short_description',
        'description',
        'dimensions',
        'materials',
        'featured',
        'best_seller',
        'motif',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_inr' => 'integer',
            'compare_at_price_inr' => 'integer',
            'starting_price_inr' => 'integer',
            'customisable' => 'boolean',
            'featured' => 'boolean',
            'best_seller' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function effectiveSellingPrice(): ?int
    {
        return match ($this->pricing_type) {
            'fixed' => $this->price_inr,
            'starting' => $this->starting_price_inr,
            default => null,
        };
    }

    public function discountPercent(): ?int
    {
        $selling = $this->effectiveSellingPrice();
        $mrp = $this->compare_at_price_inr;

        if (! $selling || ! $mrp || $mrp <= $selling) {
            return null;
        }

        return (int) round((($mrp - $selling) / $mrp) * 100);
    }
}
