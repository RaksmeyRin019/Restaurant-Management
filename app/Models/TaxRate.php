<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaxRate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'restaurant_id',
        'name',
        'code',
        'tax_type',
        'tax_rate',
        'tax_calculation',
        'description',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tax_rate' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branchTaxRates(): HasMany
    {
        return $this->hasMany(BranchTaxRate::class);
    }
}
