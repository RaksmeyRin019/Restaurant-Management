<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Contracts\UserServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService implements UserServiceInterface
{
     public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    public function getUsers(int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository->paginate($perPage);
    }

    public function getUser(int $id): ?User
    {
        return $this->userRepository->findById($id);
    }

    public function getStaffMembers(
        int $restaurantId,
        ?array $branchIds,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->userRepository->paginateStaff(
            $restaurantId,
            $branchIds,
            $filters,
            $perPage
        );
    }

    public function getStaffMember(
        int $restaurantId,
        int $userId,
        ?array $branchIds = null
    ): ?User {
        return $this->userRepository->findStaffById(
            $restaurantId,
            $userId,
            $branchIds
        );
    }

    public function createStaff(
        int $restaurantId,
        array $data
    ): User {
        return DB::transaction(function () use ($restaurantId, $data) {
            $branchAssignments = $this->prepareBranchAssignments($data);

            $staff = User::create([
                'restaurant_id' => $restaurantId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $staff->syncRoles([$data['role']]);

            $staff->branches()->sync($branchAssignments);

            return $staff->load([
                'roles',
                'branches',
            ]);
        });
    }

    public function updateStaff(
        User $staff,
        array $data
    ): User {
        return DB::transaction(function () use ($staff, $data) {
            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $data['is_active'],
            ];

            // Only update the password when one is provided.
            if (!empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $staff->update($attributes);

            $staff->syncRoles([$data['role']]);

            $branchAssignments = $this->prepareBranchAssignments($data);

            $staff->branches()->sync($branchAssignments);

            return $staff->refresh()->load([
                'roles',
                'branches',
            ]);
        });
    }

    private function prepareBranchAssignments(array $data): array
    {
        if ($data['role'] === 'restaurant_admin') {
            return [];
        }

        $branchIds = array_values(array_unique(
            array_map('intval', $data['branch_ids'] ?? [])
        ));

        if (empty($branchIds)) {
            throw new \InvalidArgumentException(
                'At least one branch must be assigned.'
            );
        }

        $defaultBranchId = isset($data['default_branch_id'])
            ? (int) $data['default_branch_id']
            : $branchIds[0];

        if (!in_array($defaultBranchId, $branchIds, true)) {
            throw new \InvalidArgumentException(
                'The default branch must be one of the assigned branches.'
            );
        }

        $assignments = [];

        foreach ($branchIds as $branchId) {
            $assignments[$branchId] = [
                'is_default' => $branchId === $defaultBranchId,
                'status' => 'active',
            ];
        }

        return $assignments;
    }

}
