<?php

namespace App\Policies;

use App\Models\BranchTaxRate;
use App\Models\User;

class BranchTaxRatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('branch_tax_rates.view');
    }

    public function view(User $user, BranchTaxRate $assignment): bool
    {
        return $user->can('branch_tax_rates.view')
            && $this->belongsToRestaurant($user, $assignment);
    }

    public function create(User $user): bool
    {
        return $user->can('branch_tax_rates.create');
    }

    public function update(User $user, BranchTaxRate $assignment): bool
    {
        return $user->can('branch_tax_rates.update')
            && $this->belongsToRestaurant($user, $assignment);
    }

    public function delete(User $user, BranchTaxRate $assignment): bool
    {
        return $user->can('branch_tax_rates.delete')
            && $this->belongsToRestaurant($user, $assignment);
    }

    private function belongsToRestaurant(
        User $user,
        BranchTaxRate $assignment
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return (int) $user->restaurant_id ===
            (int) $assignment->branch?->restaurant_id;
    }
}