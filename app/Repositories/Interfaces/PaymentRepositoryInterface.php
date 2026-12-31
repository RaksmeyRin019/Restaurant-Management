<?php

namespace App\Repositories\Interfaces;

use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PaymentRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function paginateRefunds(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getByOrder(
        int $restaurantId,
        int $orderId
    ): Collection;

    public function findById(
        int $restaurantId,
        int $paymentId
    ): ?Payment;

    public function findByIdForUpdate(
        int $restaurantId,
        int $paymentId
    ): ?Payment;

    public function findByPaymentNumber(
        string $paymentNumber
    ): ?Payment;

    public function findByProviderTransactionId(
        string $provider,
        string $providerTransactionId
    ): ?Payment;

    public function create(array $data): Payment;

    public function update(
        Payment $payment,
        array $data
    ): Payment;

    public function getOrderPaymentSummary(
        int $restaurantId,
        int $orderId
    ): array;
}