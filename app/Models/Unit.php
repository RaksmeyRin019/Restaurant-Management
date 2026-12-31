<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'name',
        'abbreviation',
        'unit_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class);
    }

    public function conversionsFrom(): HasMany
    {
        return $this->hasMany(
            UnitConversion::class,
            'from_unit_id'
        );
    }

    public function conversionsTo(): HasMany
    {
        return $this->hasMany(
            UnitConversion::class,
            'to_unit_id'
        );
    }
}
