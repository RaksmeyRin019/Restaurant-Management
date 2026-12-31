<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PayWayService
{
    protected function config(): array
    {
        $config = [
            'merchant_id' => config('services.payway.merchant_id'),
            'public_key' => config('services.payway.public_key'),
            'api_url' => config('services.payway.api_url'),
        ];

        foreach ($config as $key => $value) {
            if (empty($value)) {
                throw new RuntimeException(
                    "ABA PayWay configuration [{$key}] is missing."
                );
            }
        }

        return $config;
    }

    protected function signature(
        string $data,
        string $key
    ): string {
        return base64_encode(
            hash_hmac('sha512', $data, $key, true)
        );
    }

    public function createPurchase(array $data): array
    {
        $transactionId = $data['tran_id'] ?? null;

        if (
            !is_string($transactionId) ||
            trim($transactionId) === '' ||
            strlen(trim($transactionId)) > 20
        ) {
            throw new RuntimeException(
                'ABA transaction ID is required and must not exceed 20 characters.'
            );
        }

        $transactionId = trim($transactionId);

        $amountValue = $data['amount'] ?? null;

        if (
            is_bool($amountValue) ||
            !is_numeric($amountValue) ||
            !is_finite((float) $amountValue) ||
            (float) $amountValue <= 0
        ) {
            throw new RuntimeException(
                'ABA payment amount must be greater than zero.'
            );
        }

        $amount = number_format(
            (float) $amountValue,
            2,
            '.',
            ''
        );

        if ((float) $amount <= 0) {
            throw new RuntimeException(
                'ABA payment amount must be greater than zero.'
            );
        }

        $currency = strtoupper(
            trim((string) ($data['currency'] ?? 'USD'))
        );

        if (!in_array($currency, ['USD', 'KHR'], true)) {
            throw new RuntimeException(
                'ABA KHQR currency must be USD or KHR.'
            );
        }

        $config = $this->config();

        $reqTime = gmdate('YmdHis');

        $payload = [
            'req_time' => $reqTime,
            'merchant_id' => $config['merchant_id'],
            'tran_id' => $transactionId,
            'amount' => $amount,
            'items' => $data['items'] ?? '',
            'shipping' => $data['shipping'] ?? '0.00',
            'firstname' => $data['firstname'] ?? '',
            'lastname' => $data['lastname'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'type' => $data['type'] ?? 'purchase',
            'payment_option' => 'abapay_khqr_deeplink',
            'return_url' => $data['return_url'] ?? '',
            'cancel_url' => $data['cancel_url'] ?? '',
            'continue_success_url' => $data['continue_success_url'] ?? '',
            'return_deeplink' => $data['return_deeplink']
                ?? $this->buildReturnDeeplink(),
            'currency' => $currency,
            'custom_fields' => $data['custom_fields'] ?? '',
            'return_params' => $data['return_params'] ?? '',
            'payout' => $data['payout'] ?? '',
            'lifetime' => $data['lifetime'] ?? '',
            'additional_params' => $data['additional_params'] ?? '',
            'google_pay_token' => $data['google_pay_token'] ?? '',
            'skip_success_page' => $data['skip_success_page'] ?? '',
            'credit_narration' => $data['credit_narration'] ?? '',
            'debit_narration' => $data['debit_narration'] ?? '',
        ];

        $signatureFields = [
            'req_time',
            'merchant_id',
            'tran_id',
            'amount',
            'items',
            'shipping',
            'firstname',
            'lastname',
            'email',
            'phone',
            'type',
            'payment_option',
            'return_url',
            'cancel_url',
            'continue_success_url',
            'return_deeplink',
            'currency',
            'custom_fields',
            'return_params',
            'payout',
            'lifetime',
            'additional_params',
            'google_pay_token',
            'skip_success_page',
            'credit_narration',
            'debit_narration',
        ];

        $signatureString = '';

        foreach ($signatureFields as $field) {
            $signatureString .= $payload[$field] ?? '';
        }

        $payload['hash'] = $this->signature(
            $signatureString,
            $config['public_key']
        );

        $url = rtrim($config['api_url'], '/')
            . '/api/payment-gateway/v1/payments/purchase';

        try {
            $response = Http::timeout(30)
                ->asMultipart()
                ->post($url, $payload);

            if (!$response->successful()) {
                Log::error('ABA PayWay purchase HTTP request failed.', [
                    'http_status' => $response->status(),
                    'tran_id' => $transactionId,
                ]);

                throw new RuntimeException(
                    'ABA PayWay purchase request failed. Transaction status must be checked.'
                );
            }

            $responseData = $response->json();

            if (!is_array($responseData)) {
                Log::error('ABA PayWay returned an invalid purchase response.', [
                    'tran_id' => $transactionId,
                ]);

                throw new RuntimeException(
                    'Invalid response received from ABA PayWay.'
                );
            }

            return $this->normalizePurchaseResponse($responseData);

        } catch (\Throwable $exception) {
            Log::error('ABA PayWay purchase exception.', [
                'tran_id' => $transactionId,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    
    public function checkTransaction(
        string $transactionId
    ): array {
        $transactionId = trim($transactionId);

        if (
            $transactionId === '' ||
            strlen($transactionId) > 20
        ) {
            throw new RuntimeException(
                'Invalid ABA transaction ID.'
            );
        }

        $config = $this->config();

        $reqTime = gmdate('YmdHis');

        $signatureString = $reqTime
            . $config['merchant_id']
            . $transactionId;

        $payload = [
            'req_time' => $reqTime,
            'merchant_id' => $config['merchant_id'],
            'tran_id' => $transactionId,
            'hash' => $this->signature(
                $signatureString,
                $config['public_key']
            ),
        ];

        $url = rtrim($config['api_url'], '/')
            . '/api/payment-gateway/v1/payments/check-transaction-2';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(30)
                ->post($url, $payload);

            if (!$response->successful()) {
                Log::error('ABA PayWay verification request failed.', [
                    'http_status' => $response->status(),
                    'tran_id' => $transactionId,
                ]);

                throw new RuntimeException(
                    'ABA PayWay verification request failed.'
                );
            }

            $responseData = $response->json();

            if (!is_array($responseData)) {
                throw new RuntimeException(
                    'Invalid verification response from ABA PayWay.'
                );
            }

            return $responseData;

        } catch (Throwable $exception) {
            Log::error('ABA PayWay verification exception.', [
                'tran_id' => $transactionId,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    protected function buildReturnDeeplink(): string
    {
        $iosScheme = config('services.payway.ios_scheme');
        $androidScheme = config('services.payway.android_scheme');

        if (!$iosScheme && !$androidScheme) {
            return '';
        }

        return base64_encode(json_encode([
            'ios_scheme' => $iosScheme,
            'android_scheme' => $androidScheme,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Normalize ABA PayWay purchase response.
     *
     * Preserve the original response because the exact QR response
     * structure depends on the ABA PayWay API response.
     */     
    protected function normalizePurchaseResponse(array $response): array
    {
        $qrString = data_get($response, 'qr_string')
            ?? data_get($response, 'data.qr_string');

        $abaPayDeeplink = data_get($response, 'abapay_deeplink')
            ?? data_get($response, 'data.abapay_deeplink');

        $checkoutQrUrl = data_get($response, 'checkout_qr_url')
            ?? data_get($response, 'data.checkout_qr_url');

        return [
            ...$response,

            '_normalized' => [
                'qr_string' => is_string($qrString) && trim($qrString) !== ''
                    ? trim($qrString)
                    : null,

                'abapay_deeplink' => is_string($abaPayDeeplink)
                    && trim($abaPayDeeplink) !== ''
                        ? trim($abaPayDeeplink)
                        : null,

                'checkout_qr_url' => is_string($checkoutQrUrl)
                    && trim($checkoutQrUrl) !== ''
                        ? trim($checkoutQrUrl)
                        : null,
            ],
        ];
    }

    public function closeTransaction(string $transactionId): array
    {
        $transactionId = trim($transactionId);

        if (
            $transactionId === '' ||
            strlen($transactionId) > 20
        ) {
            throw new InvalidArgumentException(
                'ABA transaction ID is required and must not exceed 20 characters.'
            );
        }

        $config = $this->config();

        $reqTime = now('UTC')->format('YmdHis');

        $payload = [
            'req_time' => $reqTime,
            'merchant_id' => $config['merchant_id'],
            'tran_id' => $transactionId,
        ];

        $payload['hash'] = $this->signature(
            $reqTime
                . $config['merchant_id']
                . $transactionId,
            $config['public_key']
        );

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(
                rtrim($config['api_url'], '/')
                    . '/api/payment-gateway/v1/payments/close-transaction',
                $payload
            );

        $response->throw();

        $responseData = $response->json();

        if (!is_array($responseData)) {
            throw new RuntimeException(
                'Invalid close transaction response from ABA PayWay.'
            );
        }

        return $responseData;
    }
}
