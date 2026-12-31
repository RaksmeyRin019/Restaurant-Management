<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Models\brand;
use Illuminate\Auth\Access\Response;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('branches.view');
    }

    public function view(User $user, Branch $branch): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (!$user->can('branches.view')) {
            return false;
        }

        return $this->canAccessBranch($user, $branch);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || (
                $user->hasRole('restaurant_admin')
                && $user->can('branches.create')
            );
    }

    public function createForRestaurant(
        User $user,
        int $restaurantId
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->hasRole('restaurant_admin')
            && (int) $user->restaurant_id === $restaurantId
            && $user->can('branches.create');
    }

    public function update(User $user, Branch $branch): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (!$user->can('branches.update')) {
            return false;
        }

        return $this->canAccessBranch($user, $branch);
    }

    public function delete(User $user, Branch $branch): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (!$user->can('branches.delete')) {
            return false;
        }

        return $this->canAccessBranch($user, $branch);
    }

    private function canAccessBranch(
        User $user,
        Branch $branch
    ): bool {
        if ($user->hasRole('restaurant_admin')) {
            return (int) $user->restaurant_id
                === (int) $branch->restaurant_id;
        }

        if (!$user->hasAnyRole(['branch_manager', 'staff'])) {
            return false;
        }

        return $branch->users()
            ->where('users.id', $user->id)
            ->wherePivot('status', 'active')
            ->exists();
    }
}
