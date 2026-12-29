<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'city',
        'state',
        'pincode',
        'country',
        'subtotal_paise',
        'shipping_paise',
        'total_paise',
        'currency',
        'status',
        'razorpay_order_id',
        'tracking_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_paise' => 'integer',
            'shipping_paise' => 'integer',
            'total_paise' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
