<?php

namespace App\Services\Interfaces;

use App\Models\Restaurant;

interface RestaurantSettingServiceInterface
{
    public function getSettings(int $restaurantId): Restaurant;

    public function updateSettings(
        int $restaurantId,
        array $data
    ): Restaurant;
}
