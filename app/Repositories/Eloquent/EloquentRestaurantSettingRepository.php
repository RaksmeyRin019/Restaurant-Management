<?php

namespace App\Repositories\Eloquent;

use App\Models\Restaurant;
use App\Repositories\Interfaces\RestaurantSettingRepositoryInterface;

class EloquentRestaurantSettingRepository implements RestaurantSettingRepositoryInterface
{
    public function findById(int $restaurantId): ?Restaurant
    {
        return Restaurant::query()
            ->whereKey($restaurantId)
            ->first();
    }

    public function update(
        Restaurant $restaurant,
        array $data
    ): Restaurant {
        $restaurant->fill($data);
        $restaurant->save();

        return $restaurant->refresh();
    }
}
