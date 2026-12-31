<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCoupon extends Model
{
    protected $fillable = [
        'order_id',
        'coupon_id',
        'coupon_code',
        'coupon_name',
        'discount_type',
        'discount_value',
        'discount_amount',
        'currency',
        'applied_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:4',
            'discount_amount' => 'decimal:4',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }
}
