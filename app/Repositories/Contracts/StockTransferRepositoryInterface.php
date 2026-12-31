<?php

namespace App\Repositories\Contracts;

use App\Models\StockTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StockTransferRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $transferId
    ): StockTransfer;

    public function create(array $data): StockTransfer;

    public function update(
        StockTransfer $transfer,
        array $data
    ): StockTransfer;

    public function delete(StockTransfer $transfer): bool;

    public function transferNumberExists(
        string $transferNumber,
        ?int $exceptId = null
    ): bool;
}
