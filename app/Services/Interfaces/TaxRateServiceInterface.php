<?php

namespace App\Services\Interfaces;

use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TaxRateServiceInterface
{
    public function getTaxRates(
        User $user,
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getTaxRate(
        User $user,
        int $restaurantId,
        int $id
    ): TaxRate;

    public function createTaxRate(
        User $user,
        int $restaurantId,
        array $data
    ): TaxRate;

    public function updateTaxRate(
        User $user,
        int $restaurantId,
        int $id,
        array $data
    ): TaxRate;

    public function deleteTaxRate(
        User $user,
        int $restaurantId,
        int $id
    ): bool;
}