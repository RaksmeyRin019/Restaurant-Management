<?php

namespace App\Services\Interfaces;

use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PaymentServiceInterface
{
    public function getPayments(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getRefunds(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getPaymentsByOrder(
        int $restaurantId,
        int $orderId
    ): Collection;

    public function getPayment(
        int $restaurantId,
        int $paymentId
    ): Payment;

    public function getOrderPaymentSummary(
        int $restaurantId,
        int $orderId
    ): array;

    public function createPayment(
        int $restaurantId,
        int $orderId,
        array $data
    ): Payment;

    public function createAbaKhqrPayment(
        int $restaurantId,
        int $orderId,
        array $data
    ): Payment;

    public function recordCashPayment(
        int $restaurantId,
        int $orderId,
        float $amount,
        ?string $notes = null
    ): Payment;

    public function verifyPayment(
        int $restaurantId,
        int $paymentId,
        array $verificationData = []
    ): Payment;

    public function verifyAbaPayment(
        int $restaurantId,
        int $paymentId
    ): Payment;

    public function markPaymentAsFailed(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment;

    public function markPaymentAsExpired(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment;

    public function markPaymentAsCancelled(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment;

    public function updateOrderPaymentStatus(
        int $restaurantId,
        int $orderId
    ): void;

    public function refundPayment(
        int $restaurantId,
        int $paymentId,
        float $amount,
        string $reason
    ): Payment;

    public function refundOrderPayment(
        int $restaurantId,
        int $orderId,
        array $refunds
    ): Collection;

    public function closeAbaPayment(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment;
}