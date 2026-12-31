<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Interfaces\PaymentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class EloquentPaymentRepository implements PaymentRepositoryInterface
{
    public function paginate(int $restaurantId,array $filters = [],?array $branchIds = null,int $perPage = 15): LengthAwarePaginator {
        return Payment::query()
            ->with([
                'order.branch',
                'receiver',
                'verifier',
                'transactions',
            ])
            ->whereHas('order', function (Builder $query) use (
                $restaurantId,
                $branchIds
            ) {
                $query->where('restaurant_id', $restaurantId)
                    ->when(
                        $branchIds !== null,
                        fn ($q) => $q->whereIn('branch_id', $branchIds)
                    );
            })
            ->when(
                !empty($filters['branch_id']),
                fn ($query) => $query->whereHas(
                    'order',
                    fn ($q) => $q->where('branch_id', $filters['branch_id'])
                )
            )
            ->when(
                !empty($filters['status']),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                !empty($filters['payment_method']),
                fn ($query) => $query->where(
                    'payment_method',
                    $filters['payment_method']
                )
            )
            ->when(
                !empty($filters['date_from']),
                fn ($query) => $query->whereDate(
                    'created_at',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                !empty($filters['date_to']),
                fn ($query) => $query->whereDate(
                    'created_at',
                    '<=',
                    $filters['date_to']
                )
            )
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = trim($filters['search']);

                $query->where(function ($q) use ($search) {
                    $q->where('payment_number', 'like', "%{$search}%")
                        ->orWhere('provider_transaction_id', 'like', "%{$search}%")
                        ->orWhere('transaction_reference', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search) {
                            $orderQuery->where('order_number', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateRefunds(int $restaurantId,array $filters = [],?array $branchIds = null,int $perPage = 15): LengthAwarePaginator {
        return \App\Models\PaymentTransaction::query()
            ->with([
                'payment.order.branch',
                'payment.receiver',
                'payment.verifier',
            ])
            ->where('transaction_type', 'refund')
            ->whereHas('payment.order', function (Builder $query) use (
                $restaurantId,
                $branchIds
            ) {
                $query->where('restaurant_id', $restaurantId)
                    ->when(
                        $branchIds !== null,
                        fn ($q) => $q->whereIn('branch_id', $branchIds)
                    );
            })
            ->when(
                !empty($filters['branch_id']),
                fn ($query) => $query->whereHas(
                    'payment.order',
                    fn ($q) => $q->where('branch_id', $filters['branch_id'])
                )
            )
            ->when(
                !empty($filters['date_from']),
                fn ($query) => $query->whereDate(
                    'created_at',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                !empty($filters['date_to']),
                fn ($query) => $query->whereDate(
                    'created_at',
                    '<=',
                    $filters['date_to']
                )
            )
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = trim($filters['search']);

                $query->where(function ($q) use ($search) {
                    $q->where('transaction_reference', 'like', "%{$search}%")
                        ->orWhere('provider_transaction_id', 'like', "%{$search}%")
                        ->orWhereHas('payment', function ($paymentQuery) use ($search) {
                            $paymentQuery->where('payment_number', 'like', "%{$search}%")
                                ->orWhereHas('order', function ($orderQuery) use ($search) {
                                    $orderQuery->where('order_number', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }


    public function getByOrder(int $restaurantId,int $orderId): Collection {
        return Payment::query()
            ->with([
                'receiver',
                'verifier',
                'transactions',
            ])
            ->where('order_id', $orderId)
            ->whereHas('order', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->orderBy('id')
            ->get();
    }

    public function findById(int $restaurantId,int $paymentId): ?Payment {
        return Payment::query()
            ->with([
                'order.branch',
                'receiver',
                'verifier',
                'transactions',
            ])
            ->whereKey($paymentId)
            ->whereHas('order', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->first();
    }

    public function findByIdForUpdate(int $restaurantId,int $paymentId): ?Payment {
        return Payment::query()
            ->whereKey($paymentId)
            ->whereHas('order', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->lockForUpdate()
            ->first();
    }

    public function findByPaymentNumber(string $paymentNumber): ?Payment {
        return Payment::query()
            ->with('order')
            ->where('payment_number', $paymentNumber)
            ->first();
    }

    public function findByProviderTransactionId(string $provider,string $providerTransactionId): ?Payment {
        return Payment::query()
            ->with('order')
            ->where('provider', $provider)
            ->where('provider_transaction_id', $providerTransactionId)
            ->first();
    }

    public function create(array $data): Payment
    {
        return Payment::query()->create($data);
    }

    public function update(
        Payment $payment,
        array $data
    ): Payment {
        $payment->update($data);

        return $payment->refresh();
    }

    public function getOrderPaymentSummary(
        int $restaurantId,
        int $orderId
    ): array {
        $order = Order::query()
            ->whereKey($orderId)
            ->where('restaurant_id', $restaurantId)
            ->firstOrFail();

        $summary = Payment::query()
            ->where('order_id', $orderId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN status IN (
                            'paid',
                            'partially_refunded',
                            'refunded'
                        )
                        AND is_verified = 1
                        THEN paid_amount
                        ELSE 0
                    END
                ), 0) as total_paid
            ")
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN status IN (
                            'paid',
                            'partially_refunded',
                            'refunded'
                        )
                        AND is_verified = 1
                        THEN refunded_amount
                        ELSE 0
                    END
                ), 0) as total_refunded
            ")
            ->first();

        $totalPaid = round((float) $summary->total_paid, 4);

        $totalRefunded = round(
            (float) $summary->total_refunded,
            4
        );

        $grandTotal = round(
            (float) $order->grand_total,
            4
        );

        $netPaid = round(
            $totalPaid - $totalRefunded,
            4
        );

        $remainingBalance = max(
            0,
            round($grandTotal - $netPaid, 4)
        );

        return [
            'currency' => $order->currency,
            'grand_total' => $grandTotal,
            'total_paid' => $totalPaid,
            'total_refunded' => $totalRefunded,
            'net_paid' => $netPaid,
            'remaining_balance' => $remainingBalance,
            'is_fully_paid' => round($netPaid, 4) >= round($grandTotal, 4),
        ];
    }
}