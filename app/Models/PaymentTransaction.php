<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'payment_id',
        'provider',
        'provider_transaction_id',
        'transaction_reference',
        'transaction_type',
        'status',
        'currency',
        'amount',
        'is_verified',
        'verified_at',
        'provider_response_code',
        'provider_response_message',
        'response_data',
        'initiated_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'is_verified' => 'boolean',
            'response_data' => 'array',
            'verified_at' => 'datetime',
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
