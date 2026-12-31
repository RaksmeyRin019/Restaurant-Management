<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Interfaces\PaymentServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PayWayCallbackController extends Controller
{
    public function __construct(
        protected PaymentServiceInterface $paymentService
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $callbackData = json_decode(
            $request->getContent(),
            true
        );

        if (!is_array($callbackData)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid callback data.',
            ], 400);
        }

        $receivedSignature = $request->header(
            'X-PayWay-HMAC-SHA512'
        );

        $secret = config('services.payway.public_key');

        if (!$receivedSignature || !$secret) {
            return response()->json([
                'success' => false,
                'message' => 'Missing callback signature.',
            ], 401);
        }

        ksort($callbackData);

        $hashString = '';

        foreach ($callbackData as $value) {
            if (is_array($value)) {
                $value = json_encode($value);
            }

            $hashString .= (string) $value;
        }

        $expectedSignature = base64_encode(
            hash_hmac(
                'sha512',
                $hashString,
                $secret,
                true
            )
        );

        if (!hash_equals($expectedSignature, $receivedSignature)) {
            Log::warning('Invalid ABA PayWay callback signature.');

            return response()->json([
                'success' => false,
                'message' => 'Invalid callback signature.',
            ], 401);
        }

        $transactionId = $callbackData['tran_id'] ?? null;

        if (
            !is_string($transactionId) ||
            $transactionId === ''
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction ID is missing.',
            ], 400);
        }

        $payment = Payment::query()
            ->where('transaction_reference', $transactionId)
            ->where('provider', 'aba_payway')
            ->where('payment_method', 'aba_khqr')
            ->first();

        if (!$payment) {
            Log::warning('ABA callback payment not found.', [
                'tran_id' => $transactionId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment not found.',
            ], 404);
        }

        try {
            $this->paymentService->verifyAbaPayment(
                (int) $payment->order->restaurant_id,
                (int) $payment->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Callback processed.',
            ]);
        } catch (Throwable $exception) {
            Log::error('ABA callback processing failed.', [
                'payment_id' => $payment->id,
                'tran_id' => $transactionId,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment verification could not be completed.',
            ], 500);
        }
    }
}
