<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Repositories\Interfaces\RestaurantSettingRepositoryInterface;
use App\Services\Interfaces\RestaurantSettingServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RestaurantSettingService implements RestaurantSettingServiceInterface
{
    public function __construct(
        protected RestaurantSettingRepositoryInterface $repository
    ) {}

    public function getSettings(int $restaurantId): Restaurant
    {
        $restaurant = $this->repository->findById($restaurantId);

        if (!$restaurant) {
            throw (new ModelNotFoundException())
                ->setModel(Restaurant::class, [$restaurantId]);
        }

        return $restaurant;
    }

    public function updateSettings(
        int $restaurantId,
        array $data
    ): Restaurant {
        $restaurant = $this->getSettings($restaurantId);

        // Only USD and KHR are supported by the current system.
        if (
            isset($data['default_currency']) &&
            !in_array($data['default_currency'], ['USD', 'KHR'], true)
        ) {
            throw ValidationException::withMessages([
                'default_currency' => 'Only USD and KHR currencies are supported.',
            ]);
        }

        // Validate timezone against PHP's supported timezone identifiers.
        if (
            isset($data['timezone']) &&
            !in_array(
                $data['timezone'],
                \DateTimeZone::listIdentifiers(),
                true
            )
        ) {
            throw ValidationException::withMessages([
                'timezone' => 'Please select a valid timezone.',
            ]);
        }

        return DB::transaction(function () use ($restaurant, $data) {
            return $this->repository->update($restaurant, $data);
        });
    }
}
