<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view')
            && (
                $user->hasRole('super_admin')
                || $user->hasRole('restaurant_admin')
                || $user->hasRole('branch_manager')
            );
    }

    public function view(User $user, User $staff): bool
    {
        if (!$user->can('users.view')) {
            return false;
        }

        if ($staff->hasRole('super_admin')) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return (int) $staff->restaurant_id ===
                (int) session('selected_restaurant_id');
        }

        if ((int) $user->restaurant_id !== (int) $staff->restaurant_id) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        return $this->sharesAccessibleBranch($user, $staff);
    }

    public function create(User $user): bool
    {
        if (!$user->can('users.create')) {
            return false;
        }

        return $user->hasRole('super_admin')
            || $user->hasRole('restaurant_admin');
    }

    public function update(User $user, User $staff): bool
    {
        if (!$user->can('users.update')) {
            return false;
        }

        if ($staff->hasRole('super_admin')) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return (int) $staff->restaurant_id ===
                (int) session('selected_restaurant_id');
        }

        return $user->hasRole('restaurant_admin')
            && (int) $user->restaurant_id === (int) $staff->restaurant_id;
    }

    public function delete(User $user, User $staff): bool
    {
        if (!$user->can('users.delete')) {
            return false;
        }

        if ($user->id === $staff->id || $staff->hasRole('super_admin')) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return (int) $staff->restaurant_id ===
                (int) session('selected_restaurant_id');
        }

        return $user->hasRole('restaurant_admin')
            && (int) $user->restaurant_id === (int) $staff->restaurant_id;
    }

    public function assignRoles(User $user, User $staff): bool
    {
        return $this->update($user, $staff)
            && $user->can('users.assign-roles');
    }

    public function assignBranches(User $user, User $staff): bool
    {
        return $this->update($user, $staff)
            && $user->can('users.assign-branches');
    }

    private function sharesAccessibleBranch(User $user, User $staff): bool
    {
        $branchIds = $user->branches()
            ->where('branches.status', 'active')
            ->wherePivot('status', 'active')
            ->pluck('branches.id');

        if ($branchIds->isEmpty()) {
            return false;
        }

        return $staff->branches()
            ->whereIn('branches.id', $branchIds)
            ->where('branches.status', 'active')
            ->wherePivot('status', 'active')
            ->exists();
    }
}
