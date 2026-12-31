<?php

namespace App\Services\Contracts;

use App\Models\PurchaseReceipt;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PurchaseReceiptServiceInterface
{
    public function getReceipts(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getReceipt(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt;

    public function createReceipt(
        int $restaurantId,
        array $data
    ): PurchaseReceipt;

    public function updateReceipt(
        int $restaurantId,
        int $receiptId,
        array $data
    ): PurchaseReceipt;

    public function deleteReceipt(
        int $restaurantId,
        int $receiptId
    ): bool;

    public function completeReceipt(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt;
}
