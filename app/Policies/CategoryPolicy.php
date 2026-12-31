<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('categories.view');
    }

    public function view(User $user, Category $category): bool
    {
        if (!$user->can('categories.view')) {
            return false;
        }

        return $this->belongsToAuthorizedRestaurant(
            $user,
            $category
        );
    }

    public function create(User $user): bool
    {
        return $user->can('categories.create')
            && (
                $user->hasRole('super_admin')
                || !is_null($user->restaurant_id)
            );
    }

    public function update(User $user, Category $category): bool
    {
        return $user->can('categories.update')
            && $this->belongsToAuthorizedRestaurant(
                $user,
                $category
            );
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->can('categories.delete')
            && $this->belongsToAuthorizedRestaurant(
                $user,
                $category
            );
    }

    private function belongsToAuthorizedRestaurant(
        User $user,
        Category $category
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id !== null
            && (int) $user->restaurant_id === (int) $category->restaurant_id;
    }
}