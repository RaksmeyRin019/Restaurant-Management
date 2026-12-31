<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Services\PayWayService;
use App\Repositories\Interfaces\PaymentRepositoryInterface;
use App\Services\Interfaces\PaymentServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PaymentService implements PaymentServiceInterface
{
    public function __construct(
        protected PaymentRepositoryInterface $paymentRepository,
        protected PayWayService $payWayService
    ) {}

    public function getPayments(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->paymentRepository->paginate(
            $restaurantId,
            $filters,
            $branchIds,
            $perPage
        );
    }

    public function getRefunds(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->paymentRepository->paginateRefunds(
            $restaurantId,
            $filters,
            $branchIds,
            $perPage
        );
    }

    public function getPaymentsByOrder(
        int $restaurantId,
        int $orderId
    ): Collection {
        return $this->paymentRepository->getByOrder(
            $restaurantId,
            $orderId
        );
    }

    public function getPayment(
        int $restaurantId,
        int $paymentId
    ): Payment {
        $payment = $this->paymentRepository->findById(
            $restaurantId,
            $paymentId
        );

        if (!$payment) {
            throw (new ModelNotFoundException())
                ->setModel(Payment::class, [$paymentId]);
        }

        return $payment;
    }

    public function getOrderPaymentSummary(
        int $restaurantId,
        int $orderId
    ): array {
        return $this->paymentRepository->getOrderPaymentSummary(
            $restaurantId,
            $orderId
        );
    }

    public function createPayment(
        int $restaurantId,
        int $orderId,
        array $data
    ): Payment {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $data
        ) {
            $order = $this->lockOrder($restaurantId, $orderId);

            $this->ensureOrderPayable($order);

            $amount = $this->validateAmount($data['amount'] ?? null);

            $summary = $this->paymentRepository
                ->getOrderPaymentSummary($restaurantId, $orderId);

            if ($amount > $summary['remaining_balance']) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount exceeds the remaining order balance.',
                ]);
            }

            $currency = $data['currency'] ?? $order->currency;

            if ($currency !== $order->currency) {
                throw ValidationException::withMessages([
                    'currency' => 'Payment currency must match the order currency.',
                ]);
            }

            $method = $data['payment_method'] ?? null;

            if (!in_array($method, [
                'cash',
                'aba_khqr',
                'card',
                'bank_transfer',
                'other',
            ], true)) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Invalid payment method.',
                ]);
            }

            if ($method === 'cash') {
                throw ValidationException::withMessages([
                    'payment_method' =>
                        'Use recordCashPayment() to record cash payments.',
                ]);
            }

            if ($method === 'aba_khqr') {
                throw ValidationException::withMessages([
                    'payment_method' =>
                        'Use createAbaKhqrPayment() to initiate ABA KHQR payments.',
                ]);
            }

            $payment = $this->paymentRepository->create([
                'order_id' => $order->id,
                'payment_number' => $this->generatePaymentNumber(),
                'payment_method' => $method,
                'status' => 'pending',
                'currency' => $currency,
                'amount' => $amount,
                'paid_amount' => 0,
                'refunded_amount' => 0,
                'provider' => $data['provider'] ?? null,
                'provider_transaction_id' => null,
                'transaction_reference' => null,
                'payment_description' => $data['payment_description'] ?? null,
                'is_verified' => false,
                'received_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $payment->transactions()->create([
                'provider' => $payment->provider ?? $method,
                'transaction_type' => 'initiate',
                'status' => 'pending',
                'currency' => $currency,
                'amount' => $amount,
                'is_verified' => false,
                'initiated_at' => now(),
            ]);

            return $payment->load([
                'order',
                'transactions',
                'receiver',
            ]);
        });
    }

    /**
     * Create an ABA KHQR payment and initiate a PayWay purchase.
     *
     * The local payment records are committed before making the
     * external gateway request. A purchase response is not treated
     * as proof that the payment has been completed.
     */
    
    public function createAbaKhqrPayment(
        int $restaurantId,
        int $orderId,
        array $data
    ): Payment {
        $paymentData = DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $data
        ) {
            $order = $this->lockOrder($restaurantId, $orderId);

            $this->ensureOrderPayable($order);

            $amount = $this->validateAmount($data['amount'] ?? null);

            if (round($amount, 2) != $amount) {
                throw ValidationException::withMessages([
                    'amount' => 'ABA KHQR payments support a maximum of two decimal places.',
                ]);
            }

            $summary = $this->paymentRepository
                ->getOrderPaymentSummary($restaurantId, $orderId);

            if ($amount > $summary['remaining_balance']) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount exceeds the remaining order balance.',
                ]);
            }

            $currency = $data['currency'] ?? $order->currency;

            if ($currency !== $order->currency) {
                throw ValidationException::withMessages([
                    'currency' => 'Payment currency must match the order currency.',
                ]);
            }

            if (!in_array($currency, ['USD', 'KHR'], true)) {
                throw ValidationException::withMessages([
                    'currency' => 'ABA KHQR currency must be USD or KHR.',
                ]);
            }

            $tranId = $this->generateAbaTransactionId();

            $payment = $this->paymentRepository->create([
                'order_id' => $order->id,
                'payment_number' => $this->generatePaymentNumber(),
                'payment_method' => 'aba_khqr',
                'status' => 'pending',
                'currency' => $currency,
                'amount' => $amount,
                'paid_amount' => 0,
                'refunded_amount' => 0,
                'provider' => 'aba_payway',
                'provider_transaction_id' => null,
                'transaction_reference' => $tranId,
                'payment_description' => $data['payment_description'] ?? null,
                'is_verified' => false,
                'received_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $payment->transactions()->create([
                'provider' => 'aba_payway',
                'transaction_reference' => $tranId,
                'transaction_type' => 'initiate',
                'status' => 'pending',
                'currency' => $currency,
                'amount' => $amount,
                'is_verified' => false,
                'initiated_at' => now(),
            ]);

            return [
                'payment_id' => $payment->id,
                'tran_id' => $tranId,
                'amount' => $amount,
                'currency' => $currency,
                'order' => $order,
            ];
        });

        
        $gatewayResponse = null;

        try {
            $customerName = trim(
                (string) $paymentData['order']->customer_name
            );

            $nameParts = preg_split('/\s+/', $customerName, 2);

            $gatewayResponse = $this->payWayService->createPurchase([
                'tran_id' => $paymentData['tran_id'],
                'amount' => $paymentData['amount'],
                'currency' => $paymentData['currency'],
                'firstname' => $nameParts[0] ?? '',
                'lastname' => $nameParts[1] ?? '',
                'phone' => $paymentData['order']->customer_phone ?? '',
                'email' => '',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            // Keep the payment pending.
            // ABA may have received the request even if our application
            // did not receive the response.

            throw $exception;
        }

        DB::transaction(function () use (
            $restaurantId,
            $paymentData,
            $gatewayResponse
        ) {
            // Find payment first to obtain its order ID.
            $payment = $this->paymentRepository->findById(
                $restaurantId,
                $paymentData['payment_id']
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [
                        $paymentData['payment_id'],
                    ]);
            }

            // Lock order first for consistent locking order.
            $this->lockOrder(
                $restaurantId,
                $payment->order_id
            );

            // Lock payment after order.
            $payment = $this->paymentRepository->findByIdForUpdate(
                $restaurantId,
                $paymentData['payment_id']
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [
                        $paymentData['payment_id'],
                    ]);
            }

            $transaction = $payment->transactions()
                ->where(
                    'transaction_reference',
                    $paymentData['tran_id']
                )
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException(
                    'ABA payment transaction record was not found.'
                );
            }

            $transaction->update([
                'response_data' => $gatewayResponse,
                'provider_response_message' =>
                    'ABA PayWay purchase request submitted.',
            ]);
        });


        return $this->getPayment(
            $restaurantId,
            $paymentData['payment_id']
        )->load([
            'order',
            'transactions',
            'receiver',
        ]);
    }

    protected function generateAbaTransactionId(): string
    {
        do {
            $transactionId = 'A' . strtoupper(Str::random(19));

            $exists = Payment::query()
                ->where('transaction_reference', $transactionId)
                ->exists();

            if (!$exists) {
                $exists = PaymentTransaction::query()
                    ->where('transaction_reference', $transactionId)
                    ->exists();
            }
        } while ($exists);

        return $transactionId;
    }


    public function recordCashPayment(
        int $restaurantId,
        int $orderId,
        float $amount,
        ?string $notes = null
    ): Payment {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $amount,
            $notes
        ) {
            $order = $this->lockOrder($restaurantId, $orderId);

            $this->ensureOrderPayable($order);

            $amount = $this->validateAmount($amount);

            $notes = trim($notes ?? '');
            if ($notes === '') {
                $notes = null;
            }

            $summary = $this->paymentRepository
                ->getOrderPaymentSummary($restaurantId, $orderId);

            if ($amount > $summary['remaining_balance']) {
                throw ValidationException::withMessages([
                    'amount' => 'Cash payment exceeds the remaining order balance.',
                ]);
            }

            $payment = $this->paymentRepository->create([
                'order_id' => $order->id,
                'payment_number' => $this->generatePaymentNumber(),
                'payment_method' => 'cash',
                'status' => 'paid',
                'currency' => $order->currency,
                'amount' => $amount,
                'paid_amount' => $amount,
                'refunded_amount' => 0,
                'provider' => 'cash',
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => Auth::id(),
                'received_by' => Auth::id(),
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            $payment->transactions()->create([
                'provider' => 'cash',
                'transaction_type' => 'payment',
                'status' => 'paid',
                'currency' => $order->currency,
                'amount' => $amount,
                'is_verified' => true,
                'verified_at' => now(),
                'provider_response_code' => 'CASH_RECEIVED',
                'provider_response_message' => 'Cash payment received.',
                'response_data' => [
                    'received_by' => Auth::id(),
                    'payment_number' => $payment->payment_number,
                ],
                'initiated_at' => now(),
                'completed_at' => now(),
            ]);

            $this->updateOrderPaymentStatus(
                $restaurantId,
                $orderId
            );

            return $payment->load([
                'order',
                'transactions',
                'receiver',
                'verifier',
            ]);
        });
    }

    public function verifyPayment(
        int $restaurantId,
        int $paymentId,
        array $verificationData = []
    ): Payment {
        return DB::transaction(function () use (
            $restaurantId,
            $paymentId,
            $verificationData
        ) {
            // Lock order first to keep a consistent lock order.
            $payment = $this->paymentRepository->findById(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            $order = $this->lockOrder(
                $restaurantId,
                $payment->order_id
            );

            $payment = $this->paymentRepository
                ->findByIdForUpdate($restaurantId, $paymentId);

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            if ($payment->status === 'paid' && $payment->is_verified) {
                return $payment->load('transactions');
            }

            if ($payment->payment_method === 'cash') {
                throw ValidationException::withMessages([
                    'payment' => 'Cash payments are verified when received.',
                ]);
            }

            if (!in_array($payment->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment cannot be verified.',
                ]);
            }

            if (($verificationData['success'] ?? false) !== true) {
                throw ValidationException::withMessages([
                    'payment' => 'Provider verification was not successful.',
                ]);
            }

            $verifiedAmount = $this->validateAmount(
                $verificationData['amount'] ?? null
            );

            if (abs($verifiedAmount - (float) $payment->amount) > 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => 'Verified provider amount does not match payment amount.',
                ]);
            }

            $summary = $this->paymentRepository
                ->getOrderPaymentSummary($restaurantId, $order->id);

            if ($verifiedAmount > $summary['remaining_balance']) {
                throw ValidationException::withMessages([
                    'amount' => 'Verified amount exceeds the remaining order balance.',
                ]);
            }

            $providerTransactionId = $verificationData['provider_transaction_id'] ?? null;

            if ($providerTransactionId !== null) {
                if (!is_string($providerTransactionId) && !is_numeric($providerTransactionId)) {
                    throw ValidationException::withMessages([
                        'provider_transaction_id' => 'Invalid provider transaction ID.',
                    ]);
                }

                $providerTransactionId = trim((string) $providerTransactionId);

                if ($providerTransactionId === '') {
                    $providerTransactionId = null;
                }
            }

            if ($providerTransactionId) {
                $duplicatePayment = Payment::query()
                    ->where('provider_transaction_id', $providerTransactionId)
                    ->where('id', '!=', $payment->id)
                    ->exists();

                $duplicateTransaction = PaymentTransaction::query()
                    ->where('provider_transaction_id', $providerTransactionId)
                    ->where('payment_id', '!=', $payment->id)
                    ->exists();

                if ($duplicatePayment || $duplicateTransaction) {
                    throw ValidationException::withMessages([
                        'payment' => 'This provider transaction has already been used.',
                    ]);
                }
            }

            $payment->update([
                'status' => 'paid',
                'paid_amount' => $verifiedAmount,
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => Auth::id(),
                'provider_transaction_id' => $providerTransactionId,
                'transaction_reference' =>
                    $verificationData['transaction_reference']
                    ?? $payment->transaction_reference,
                'paid_at' => now(),
            ]);

            $transaction = $payment->transactions()
                ->whereIn('status', ['pending', 'processing'])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $transactionData = [
                'provider' => $payment->provider ?? $payment->payment_method,
                'provider_transaction_id' => $providerTransactionId,
                'transaction_reference' =>
                    $verificationData['transaction_reference']
                    ?? $payment->transaction_reference,
                'transaction_type' => 'payment',
                'status' => 'paid',
                'currency' => $payment->currency,
                'amount' => $verifiedAmount,
                'is_verified' => true,
                'verified_at' => now(),
                'provider_response_code' =>
                    $verificationData['response_code'] ?? null,
                'provider_response_message' =>
                    $verificationData['message'] ?? 'Payment verified.',
                'response_data' =>
                    $verificationData['response_data'] ?? null,
                'completed_at' => now(),
            ];

            if ($transaction) {
                $transaction->update($transactionData);
            } else {
                $payment->transactions()->create(array_merge(
                    $transactionData,
                    ['initiated_at' => now()]
                ));
            }

            $this->updateOrderPaymentStatus(
                $restaurantId,
                $order->id
            );

            return $payment->refresh()->load([
                'order',
                'transactions',
                'receiver',
                'verifier',
            ]);
        });
    }

    public function markPaymentAsFailed(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment {
        return $this->updateUnsuccessfulPayment(
            $restaurantId,
            $paymentId,
            'failed',
            $reason
        );
    }

    public function markPaymentAsExpired(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment {
        return $this->updateUnsuccessfulPayment(
            $restaurantId,
            $paymentId,
            'expired',
            $reason
        );
    }

    public function markPaymentAsCancelled(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment {
        return $this->updateUnsuccessfulPayment(
            $restaurantId,
            $paymentId,
            'cancelled',
            $reason
        );
    }

    protected function lockOrder(
        int $restaurantId,
        int $orderId
    ): Order {
        return Order::query()
            ->whereKey($orderId)
            ->where('restaurant_id', $restaurantId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function ensureOrderPayable(Order $order): void
    {
        if ($order->status === 'draft') {
            throw ValidationException::withMessages([
                'order' => 'Submit the order before accepting payment.',
            ]);
        }

        if ($order->status === 'cancelled') {
            throw ValidationException::withMessages([
                'order' => 'Cannot accept payment for a cancelled order.',
            ]);
        }

        if ($order->payment_status === 'refunded') {
            throw ValidationException::withMessages([
                'order' => 'This order has already been fully refunded.',
            ]);
        }

        if ($order->payment_status == 'paid') {
            throw ValidationException::withMessages([
                'order' => 'This order has already been fully paid.'
            ]);
        }
    }

    protected function validateAmount(mixed $amount): float
    {
        if (is_bool($amount) || !is_numeric($amount)) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be numeric.',
            ]);
        }

        $amount = (float) $amount;

        if (!is_finite($amount) || $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        $amount = round($amount, 4);

        if ($amount <= 0 || $amount > 999999999999.9999) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount is outside the allowed range.',
            ]);
        }

        return $amount;
    }

    protected function generatePaymentNumber(): string
    {
        do {
            $number = 'PAY-' . now('UTC')->format('YmdHis')
                . '-' . strtoupper(Str::random(6));
        } while (
            Payment::query()
                ->where('payment_number', $number)
                ->exists()
        );

        return $number;
    }

    public function verifyAbaPayment(
        int $restaurantId,
        int $paymentId
    ): Payment {
        /*
        * STEP 1:
        * Read and validate the payment while locking the order first.
        * Do not hold database locks while calling ABA.
        */
        $paymentData = DB::transaction(function () use (
            $restaurantId,
            $paymentId
        ) {
            $payment = $this->paymentRepository->findById(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            $order = $this->lockOrder(
                $restaurantId,
                $payment->order_id
            );

            $payment = $this->paymentRepository->findByIdForUpdate(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            if (
                $payment->payment_method !== 'aba_khqr' ||
                $payment->provider !== 'aba_payway'
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment is not an ABA KHQR payment.',
                ]);
            }

            if (
                $payment->status === 'paid' &&
                $payment->is_verified
            ) {
                return [
                    'already_paid' => true,
                    'payment_id' => $payment->id,
                    'tran_id' => $payment->transaction_reference,
                ];
            }

            if (!in_array($payment->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This ABA payment cannot be verified.',
                ]);
            }

            $tranId = $payment->transaction_reference;

            if (!$tranId) {
                throw ValidationException::withMessages([
                    'payment' => 'ABA transaction reference is missing.',
                ]);
            }

            return [
                'already_paid' => false,
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'tran_id' => $tranId,
            ];
        });

        if ($paymentData['already_paid']) {
            return $this->getPayment(
                $restaurantId,
                $paymentId
            )->load([
                'order',
                'transactions',
                'receiver',
                'verifier',
            ]);
        }

        /*
        * STEP 2:
        * Ask ABA PayWay directly for the transaction status.
        */
        $response = $this->payWayService->checkTransaction(
            $paymentData['tran_id']
        );

        /*
        * STEP 3:
        * Re-lock the order and payment before updating records.
        */
        return DB::transaction(function () use (
            $restaurantId,
            $paymentId,
            $paymentData,
            $response
        ) {
            $order = $this->lockOrder(
                $restaurantId,
                $paymentData['order_id']
            );

            $payment = $this->paymentRepository->findByIdForUpdate(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            // Idempotency: another request may have verified it already.
            if (
                $payment->status === 'paid' &&
                $payment->is_verified
            ) {
                return $payment->refresh()->load([
                    'order',
                    'transactions',
                    'receiver',
                    'verifier',
                ]);
            }

            if (!in_array($payment->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This ABA payment can no longer be verified.',
                ]);
            }

            $status = $response['status'] ?? null;
            $data = $response['data'] ?? null;

            if (!is_array($status) || !is_array($data)) {
                throw new RuntimeException(
                    'Invalid ABA transaction verification response.'
                );
            }

            $responseTranId = $status['tran_id'] ?? null;

            if (
                !is_string($responseTranId) ||
                $responseTranId === '' ||
                !hash_equals(
                    (string) $payment->transaction_reference,
                    $responseTranId
                )
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'ABA transaction reference does not match.',
                ]);
            }

            /*
            * Locate the original local payment transaction.
            */
            $transaction = $payment->transactions()
                ->where('transaction_reference', $paymentData['tran_id'])
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                throw new RuntimeException(
                    'ABA payment transaction record was not found.'
                );
            }

            /*
            * STEP 4:
            * Store the provider response even when it is not approved.
            * A pending or declined response must never mark payment as paid.
            */
            $apiSuccessful = (string) ($status['code'] ?? '') === '00';

            // $paymentStatusCode = (int) ($data['payment_status_code'] ?? -1);
            $rawPaymentStatusCode = $data['payment_status_code'] ?? null;

            $paymentStatusCode = filter_var(
                $rawPaymentStatusCode,
                FILTER_VALIDATE_INT
            );

            if ($paymentStatusCode === false) {
                $paymentStatusCode = -1;
            }

            $providerPaymentStatus = strtoupper(
                trim((string) ($data['payment_status'] ?? ''))
            );

            $approved = $apiSuccessful
                && $paymentStatusCode === 0
                && $providerPaymentStatus === 'APPROVED';
            if (!$approved) {
                $finalStatus = null;

                if ($apiSuccessful) {
                    if (
                        $paymentStatusCode === 3 &&
                        $providerPaymentStatus === 'DECLINED'
                    ) {
                        $finalStatus = 'failed';
                    } elseif (
                        $paymentStatusCode === 7 &&
                        $providerPaymentStatus === 'CANCELLED'
                    ) {
                        $finalStatus = 'cancelled';
                    }
                }

                $responseMessage = (string) (
                    $data['payment_status']
                    ?? $status['message']
                    ?? 'Payment status is not confirmed.'
                );

                if ($finalStatus !== null) {
                    $payment->update([
                        'status' => $finalStatus,
                        'is_verified' => false,
                        'notes' => trim(
                            (string) $payment->notes
                            . "\nABA payment {$finalStatus}: "
                            . $responseMessage
                        ),
                    ]);

                    $transaction->update([
                        'status' => $finalStatus,
                        'provider_response_code' => (string) (
                            $status['code'] ?? ''
                        ),
                        'provider_response_message' => $responseMessage,
                        'response_data' => $response,
                        'completed_at' => now(),
                    ]);
                } else {
                    $transaction->update([
                        'provider_response_code' => (string) (
                            $status['code'] ?? ''
                        ),
                        'provider_response_message' => $responseMessage,
                        'response_data' => $response,
                    ]);
                }

                return $payment->refresh()->load([
                    'order',
                    'transactions',
                    'receiver',
                    'verifier',
                ]);
            }

            /*
            * STEP 5:
            * Validate the actual paid amount and currency.
            *
            * This is an individual split payment, so compare against
            * this Payment record, not the full order total.
            */
            $gatewayAmount = $this->validateAmount(
                $data['total_amount'] ?? null
            );

            $paymentAmount = (float) $payment->amount;

            if (abs($gatewayAmount - $paymentAmount) > 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => 'ABA payment amount does not match the payment record.',
                ]);
            }

            $gatewayCurrency = strtoupper(
                (string) ($data['payment_currency'] ?? '')
            );

            if ($gatewayCurrency !== strtoupper($payment->currency)) {
                throw ValidationException::withMessages([
                    'currency' => 'ABA payment currency does not match the payment record.',
                ]);
            }

            /*
            * STEP 6:
            * Prevent the same ABA transaction reference from being
            * used by another payment.
            */
            $duplicatePayment = Payment::query()
                ->where('provider', 'aba_payway')
                ->where('transaction_reference', $responseTranId)
                ->where('id', '!=', $payment->id)
                ->exists();

            $duplicateTransaction = PaymentTransaction::query()
                ->where('provider', 'aba_payway')
                ->where('transaction_reference', $responseTranId)
                ->where('payment_id', '!=', $payment->id)
                ->exists();

            if ($duplicatePayment || $duplicateTransaction) {
                throw ValidationException::withMessages([
                    'payment' => 'This ABA transaction reference has already been used.',
                ]);
            }

            /*
            * STEP 7:
            * Mark the payment as paid and verified.
            */
            $payment->update([
                'status' => 'paid',
                'paid_amount' => $gatewayAmount,
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => Auth::id(),
                'transaction_reference' => $responseTranId,
                'paid_at' => now(),
            ]);

            /*
            * STEP 8:
            * Update the original payment transaction.
            *
            * The verified tran_id is our local transaction reference.
            * We leave provider_transaction_id null because the shared
            * response implementation does not establish a separate
            * ABA provider transaction ID field.
            */
            $transaction->update([
                'provider' => 'aba_payway',
                'transaction_reference' => $responseTranId,
                'transaction_type' => 'payment',
                'status' => 'paid',
                'currency' => $payment->currency,
                'amount' => $gatewayAmount,
                'is_verified' => true,
                'verified_at' => now(),
                'provider_response_code' => (string) $status['code'],
                'provider_response_message' =>
                    (string) ($data['payment_status'] ?? 'APPROVED'),
                'response_data' => $response,
                'completed_at' => now(),
            ]);

            /*
            * STEP 9:
            * Recalculate the order payment status.
            * This supports multiple and split payments.
            */
            $this->updateOrderPaymentStatus(
                $restaurantId,
                $order->id
            );

            return $payment->refresh()->load([
                'order',
                'transactions',
                'receiver',
                'verifier',
            ]);
        });
    }

    protected function updateUnsuccessfulPayment(
        int $restaurantId,
        int $paymentId,
        string $status,
        ?string $reason = null
    ): Payment {
        if (!in_array($status, ['failed', 'expired', 'cancelled'], true)) {
            throw new RuntimeException(
                'Invalid unsuccessful payment status.'
            );
        }

        return DB::transaction(function () use (
            $restaurantId,
            $paymentId,
            $status,
            $reason
        ) {
            $payment = $this->paymentRepository->findById(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            $this->lockOrder(
                $restaurantId,
                $payment->order_id
            );

            $payment = $this->paymentRepository->findByIdForUpdate(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            if (
                $payment->is_verified ||
                (float) $payment->paid_amount > 0 ||
                in_array($payment->status, [
                    'paid',
                    'partially_refunded',
                    'refunded',
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'payment' =>
                        'A successful payment cannot be marked as unsuccessful.',
                ]);
            }

            // Idempotency: avoid duplicate notes.
            if ($payment->status === $status) {
                return $payment->load('transactions');
            }

            if (!in_array($payment->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' =>
                        'Only pending or processing payments can be updated.',
                ]);
            }

            $message = trim($reason ?? '') ?: ucfirst($status);

            $payment->update([
                'status' => $status,
                'is_verified' => false,
                'notes' => trim(
                    (string) $payment->notes
                    . "\nPayment {$status}: "
                    . $message
                ),
            ]);

            $transaction = $payment->transactions()
                ->whereIn('status', ['pending', 'processing'])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($transaction) {
                $transaction->update([
                    'status' => $status,
                    'provider_response_message' => $message,
                    'completed_at' => now(),
                ]);
            }

            return $payment->refresh()->load('transactions');
        });
    }

    public function closeAbaPayment(
        int $restaurantId,
        int $paymentId,
        ?string $reason = null
    ): Payment {
        /*
        * STEP 1:
        * Validate and lock the order/payment.
        */
        $paymentData = DB::transaction(function () use (
            $restaurantId,
            $paymentId
        ) {
            $payment = $this->paymentRepository->findById(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            $order = $this->lockOrder(
                $restaurantId,
                $payment->order_id
            );

            $payment = $this->paymentRepository->findByIdForUpdate(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            if (
                $payment->payment_method !== 'aba_khqr' ||
                $payment->provider !== 'aba_payway'
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Only ABA KHQR payments can be closed.',
                ]);
            }

            if (!in_array($payment->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Only pending or processing payments can be closed.',
                ]);
            }

            if (!$payment->transaction_reference) {
                throw ValidationException::withMessages([
                    'payment' => 'ABA transaction reference is missing.',
                ]);
            }

            return [
                'order_id' => $order->id,
                'tran_id' => $payment->transaction_reference,
            ];
        });

        /*
        * STEP 2:
        * Request transaction closure from ABA.
        * No database locks are held during the HTTP request.
        */
        $closeResponse = $this->payWayService->closeTransaction(
            $paymentData['tran_id']
        );

        $closeStatus = $closeResponse['status'] ?? [];

        $closeCode = (string) ($closeStatus['code'] ?? '');
        $closeTranId = (string) ($closeStatus['tran_id'] ?? '');

        if (
            $closeCode !== '00' ||
            $closeTranId === '' ||
            !hash_equals(
                (string) $paymentData['tran_id'],
                $closeTranId
            )
        ) {
            throw ValidationException::withMessages([
                'payment' => 'ABA did not confirm the transaction closure.',
            ]);
        }

        /*
        * STEP 3:
        * Verify the transaction status directly with ABA.
        *
        * This will:
        * - Mark it cancelled if ABA reports CANCELLED.
        * - Mark it failed if ABA reports DECLINED.
        * - Keep it pending if ABA still reports PENDING.
        * - Protect the payment if ABA reports APPROVED.
        */
        $verifiedPayment = null;
        $verificationException = null;

        try {
            $verifiedPayment = $this->verifyAbaPayment(
                $restaurantId,
                $paymentId
            );
        } catch (Throwable $exception) {
            $verificationException = $exception;
        }

        try {
            DB::transaction(function () use (
                $restaurantId,
                $paymentId,
                $paymentData,
                $closeResponse,
                $reason
            ) {
                $this->lockOrder(
                    $restaurantId,
                    $paymentData['order_id']
                );

                $payment = $this->paymentRepository->findByIdForUpdate(
                    $restaurantId,
                    $paymentId
                );

                if (!$payment) {
                    throw (new ModelNotFoundException())
                        ->setModel(Payment::class, [$paymentId]);
                }

                $transaction = $payment->transactions()
                    ->where(
                        'transaction_reference',
                        $paymentData['tran_id']
                    )
                    ->lockForUpdate()
                    ->first();

                if ($transaction) {
                    $responseData = $transaction->response_data ?? [];

                    if (!is_array($responseData)) {
                        $responseData = [];
                    }

                    $responseData['_close_transaction'] = $closeResponse;

                    if ($reason) {
                        $responseData['_close_reason'] = $reason;
                    }

                    $transaction->update([
                        'response_data' => $responseData,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            if ($verificationException !== null) {
                throw $verificationException;
            }
            // Preserve the original verification exception if one occurred.
            // If verification succeeded, an audit-save failure must not
            // turn a successfully verified payment into a failed operation.
        }

        if ($verificationException !== null) {
            throw $verificationException;
        }


        return $verifiedPayment->refresh()->load([
            'order',
            'transactions',
            'receiver',
            'verifier',
        ]);
    }

    public function refundPayment(
        int $restaurantId,
        int $paymentId,
        float $amount,
        string $reason
    ): Payment {
        return DB::transaction(function () use (
            $restaurantId,
            $paymentId,
            $amount,
            $reason
        ) {
            $payment = $this->paymentRepository->findById(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            $order = $this->lockOrder(
                $restaurantId,
                $payment->order_id
            );

            $payment = $this->paymentRepository->findByIdForUpdate(
                $restaurantId,
                $paymentId
            );

            if (!$payment) {
                throw (new ModelNotFoundException())
                    ->setModel(Payment::class, [$paymentId]);
            }

            $this->validateRefundEligibility($payment);

            $amount = $this->validateAmount($amount);

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A refund reason is required.',
                ]);
            }

            $this->applyRefundToPayment(
                $payment,
                $amount,
                $reason
            );

            $this->updateOrderPaymentStatus(
                $restaurantId,
                $order->id
            );

            return $payment->refresh()->load([
                'order',
                'transactions',
                'receiver',
                'verifier',
            ]);
        });
    }

    public function refundOrderPayment(
        int $restaurantId,
        int $orderId,
        array $refunds
    ): Collection {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $refunds
        ) {
            $order = $this->lockOrder(
                $restaurantId,
                $orderId
            );

            if (empty($refunds)) {
                throw ValidationException::withMessages([
                    'refunds' => 'At least one refund is required.',
                ]);
            }

            foreach ($refunds as $refund) {
                if (
                    !is_array($refund) ||
                    !isset($refund['payment_id']) ||
                    !is_numeric($refund['payment_id']) ||
                    !isset($refund['amount']) ||
                    !is_numeric($refund['amount']) ||
                    !isset($refund['reason']) ||
                    !is_string($refund['reason'])
                ) {
                    throw ValidationException::withMessages([
                        'refunds' => 'Each refund must contain a valid payment ID, amount, and reason.',
                    ]);
                }
            }

            $paymentIds = array_map(
                fn ($refund) => (int) $refund['payment_id'],
                $refunds
            );

            if (
                in_array(0, $paymentIds, true) ||
                count($paymentIds) !== count(array_unique($paymentIds))
            ) {
                throw ValidationException::withMessages([
                    'refunds' => 'Invalid or duplicate payment IDs.',
                ]);
            }

            // Consistent locking order prevents avoidable deadlocks.
            sort($paymentIds);

            $lockedPayments = [];

            foreach ($paymentIds as $paymentId) {
                $payment = $this->paymentRepository->findByIdForUpdate(
                    $restaurantId,
                    $paymentId
                );

                if (!$payment || (int) $payment->order_id !== $orderId) {
                    throw ValidationException::withMessages([
                        'refunds' => 'A payment does not belong to this order.',
                    ]);
                }

                $lockedPayments[$paymentId] = $payment;
            }

            $refundedPayments = collect();

            foreach ($refunds as $refund) {
                $paymentId = (int) $refund['payment_id'];

                $payment = $lockedPayments[$paymentId];

                $this->validateRefundEligibility($payment);

                $amount = $this->validateAmount(
                    $refund['amount'] ?? null
                );

                $reason = trim((string) ($refund['reason'] ?? ''));

                if ($reason === '') {
                    throw ValidationException::withMessages([
                        'refunds' => 'Every refund must include a reason.',
                    ]);
                }

                $this->applyRefundToPayment(
                    $payment,
                    $amount,
                    $reason
                );

                $refundedPayments->push(
                    $payment->refresh()->load('transactions')
                );
            }

            $this->updateOrderPaymentStatus(
                $restaurantId,
                $order->id
            );

            return $refundedPayments;
        });
    }

    protected function validateRefundEligibility(Payment $payment): void
    {
        if (
            !in_array($payment->status, [
                'paid',
                'partially_refunded',
            ], true) ||
            !$payment->is_verified
        ) {
            throw ValidationException::withMessages([
                'payment' => 'Only verified successful payments can be refunded.',
            ]);
        }

        if ((float) $payment->paid_amount <= 0) {
            throw ValidationException::withMessages([
                'payment' => 'There is no verified paid amount to refund.',
            ]);
        }

        $paidAmount = round((float) $payment->paid_amount, 4);
        $refundedAmount = round((float) $payment->refunded_amount, 4);

        if ($refundedAmount >= $paidAmount) {
            throw ValidationException::withMessages([
                'amount' => 'This payment has already been fully refunded.',
            ]);
        }
    }

    protected function applyRefundToPayment(
        Payment $payment,
        float $amount,
        string $reason
    ): void {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A refund reason is required.',
            ]);
        }
        $amount = round($amount, 4);

        $paidAmount = round((float) $payment->paid_amount, 4);
        $refundedAmount = round((float) $payment->refunded_amount, 4);

        $remainingRefundable = round(
            $paidAmount - $refundedAmount,
            4
        );

        if ($amount <= 0 || $amount > $remainingRefundable) {
            throw ValidationException::withMessages([
                'amount' => 'Refund amount exceeds the remaining refundable balance.',
            ]);
        }

        $newRefundedAmount = round(
            $refundedAmount + $amount,
            4
        );

        $newStatus = $newRefundedAmount >= $paidAmount
            ? 'refunded'
            : 'partially_refunded';

        $payment->update([
            'refunded_amount' => $newRefundedAmount,
            'status' => $newStatus,
            'notes' => trim(
                (string) $payment->notes
                . "\nRefund recorded: "
                . number_format($amount, 4, '.', '')
                . ' '
                . $payment->currency
                . ' - '
                . $reason
            ),
        ]);

        $now = now();

        $payment->transactions()->create([
            'provider' => $payment->provider,
            'provider_transaction_id' => null,
            'transaction_reference' => 'REF-'
                . strtoupper(\Illuminate\Support\Str::random(20)),
            'transaction_type' => 'refund',
            'status' => 'completed',
            'currency' => $payment->currency,
            'amount' => $amount,
            'is_verified' => true,
            'verified_at' => $now,
            'provider_response_code' => 'INTERNAL_REFUND',
            'provider_response_message' => $reason,
            'response_data' => [
                'refund_type' => 'internal',
                'reason' => $reason,
                'original_payment_id' => $payment->id,
            ],
            'initiated_at' => $now,
            'completed_at' => $now,
        ]);
    }

    public function updateOrderPaymentStatus(
        int $restaurantId,
        int $orderId
    ): void {
        $order = Order::query()
            ->whereKey($orderId)
            ->where('restaurant_id', $restaurantId)
            ->lockForUpdate()
            ->firstOrFail();

        $summary = $this->paymentRepository
            ->getOrderPaymentSummary($restaurantId, $orderId);

        $grandTotal = $summary['grand_total'];
        $netPaid = $summary['net_paid'];
        $totalRefunded = $summary['total_refunded'];

        if ($totalRefunded > 0 && $netPaid <= 0) {
            $status = 'refunded';
        } elseif ($grandTotal <= 0 || $netPaid <= 0) {
            $status = 'unpaid';
        } elseif ($netPaid + 0.0001 < $grandTotal) {
            $status = 'partially_paid';
        } elseif ($totalRefunded > 0) {
            $status = 'partially_refunded';
        } else {
            $status = 'paid';
        }

        $order->update([
            'payment_status' => $status,
        ]);
    }


    /**
     * ABA tran_id must not exceed 20 characters.
     */
    // protected function generateAbaTransactionId(): string
    // {
    //     do {
    //         // 1 prefix + 19 random characters = 20 characters.
    //         $tranId = 'R' . strtoupper(Str::random(19));

    //         $paymentExists = Payment::query()
    //             ->where('transaction_reference', $tranId)
    //             ->exists();

    //         $transactionExists = PaymentTransaction::query()
    //             ->where('transaction_reference', $tranId)
    //             ->exists();
    //     } while ($paymentExists || $transactionExists);

    //     return $tranId;
    // }
}