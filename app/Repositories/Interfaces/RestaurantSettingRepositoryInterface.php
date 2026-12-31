<?php

namespace App\Repositories\Interfaces;

use App\Models\Restaurant;

interface RestaurantSettingRepositoryInterface
{
    public function findById(int $restaurantId): ?Restaurant;

    public function update(
        Restaurant $restaurant,
        array $data
    ): Restaurant;
}
