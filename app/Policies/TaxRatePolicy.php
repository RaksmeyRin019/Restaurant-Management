<?php

namespace App\Policies;

use App\Models\TaxRate;
use App\Models\User;

class TaxRatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tax_rates.view');
    }

    public function view(User $user, TaxRate $taxRate): bool
    {
        return $user->can('tax_rates.view')
            && $this->belongsToRestaurant($user, $taxRate);
    }

    public function create(User $user): bool
    {
        return $user->can('tax_rates.create');
    }

    public function update(User $user, TaxRate $taxRate): bool
    {
        return $user->can('tax_rates.update')
            && $this->belongsToRestaurant($user, $taxRate);
    }

    public function delete(User $user, TaxRate $taxRate): bool
    {
        return $user->can('tax_rates.delete')
            && $this->belongsToRestaurant($user, $taxRate);
    }

    private function belongsToRestaurant(
        User $user,
        TaxRate $taxRate
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return (int) $user->restaurant_id === (int) $taxRate->restaurant_id;
    }
}