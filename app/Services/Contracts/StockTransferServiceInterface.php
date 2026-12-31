<?php

namespace App\Services\Contracts;

use App\Models\StockTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StockTransferServiceInterface
{
    public function getTransfers(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getTransfer(
        int $restaurantId,
        int $transferId
    ): StockTransfer;

    public function createTransfer(
        int $restaurantId,
        array $data
    ): StockTransfer;

    public function updateTransfer(
        int $restaurantId,
        int $transferId,
        array $data
    ): StockTransfer;

    public function deleteTransfer(
        int $restaurantId,
        int $transferId
    ): bool;

    public function dispatchTransfer(
        int $restaurantId,
        int $transferId,
        array $shippedItems
    ): StockTransfer;

    public function receiveTransfer(
        int $restaurantId,
        int $transferId,
        array $receivedItems
    ): StockTransfer;
}