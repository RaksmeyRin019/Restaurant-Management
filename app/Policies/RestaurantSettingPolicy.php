<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;

class RestaurantSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.view');
    }

    public function view(User $user, Restaurant $restaurant): bool
    {
        return $user->can('settings.view')
            && $this->hasRestaurantAccess($user, $restaurant);
    }

    public function update(User $user, Restaurant $restaurant): bool
    {
        return $user->can('settings.update')
            && $this->hasRestaurantAccess($user, $restaurant);
    }

    private function hasRestaurantAccess(
        User $user,
        Restaurant $restaurant
    ): bool {
        // Super admin can manage the selected restaurant.
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Other users can only manage their own restaurant.
        return (int) $user->restaurant_id === (int) $restaurant->id;
    }
}