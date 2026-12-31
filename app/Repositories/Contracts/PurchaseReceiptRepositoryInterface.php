<?php

namespace App\Repositories\Contracts;

use App\Models\PurchaseReceipt;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PurchaseReceiptRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt;

    public function create(array $data): PurchaseReceipt;

    public function update(
        PurchaseReceipt $receipt,
        array $data
    ): PurchaseReceipt;

    public function delete(PurchaseReceipt $receipt): bool;

    public function receiptNumberExists(
        string $receiptNumber,
        ?int $exceptId = null
    ): bool;
}
