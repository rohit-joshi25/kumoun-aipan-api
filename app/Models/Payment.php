<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'provider',
        'razorpay_order_id',
        'razorpay_payment_id',
        'status',
        'amount_paise',
        'method',
        'signature_verified',
        'raw_payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'signature_verified' => 'boolean',
            'raw_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
