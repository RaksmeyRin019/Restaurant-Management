<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentFilterRequest;
use App\Http\Requests\StoreCashPaymentRequest;
use App\Http\Requests\StoreOrderRefundRequest;
use App\Http\Requests\StorePaymentRefundRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Services\Interfaces\PaymentServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentServiceInterface $paymentService
    ) {}

    private function restaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                throw ValidationException::withMessages([
                    'restaurant' => 'Please select a restaurant first.',
                ]);
            }

            $restaurant = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->first();

            if (!$restaurant) {
                throw ValidationException::withMessages([
                    'restaurant' => 'The selected restaurant is unavailable.',
                ]);
            }

            return (int) $restaurant->id;
        }

        if (!$user->restaurant_id) {
            abort(403, 'Restaurant access is not configured.');
        }

        return (int) $user->restaurant_id;
    }

    private function branchIds(int $restaurantId): ?array
    {
        $user = auth()->user();

        if (
            $user->hasRole('super_admin')
            || $user->hasRole('restaurant_admin')
        ) {
            return null;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.restaurant_id', $restaurantId)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        abort(403, 'You are not authorized to access payments.');
    }

    private function authorizeBranch(
        int $restaurantId,
        int $branchId
    ): Branch {
        $branch = Branch::query()
            ->whereKey($branchId)
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->firstOrFail();

        if (!auth()->user()->hasRole('super_admin')) {
            $allowedBranchIds = $this->branchIds($restaurantId);

            if (
                $allowedBranchIds !== null
                && !in_array($branchId, $allowedBranchIds, true)
            ) {
                abort(403, 'You cannot access this branch.');
            }
        }

        return $branch;
    }

    private function accessibleOrder(
        int $restaurantId,
        int $orderId
    ): Order {
        $branchIds = $this->branchIds($restaurantId);

        return Order::query()
            ->whereKey($orderId)
            ->where('restaurant_id', $restaurantId)
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('branch_id', $branchIds)
            )
            ->firstOrFail();
    }

    public function index(PaymentFilterRequest $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds($restaurantId);
        $filters = $request->validated();

        $payments = $this->paymentService->getPayments(
            $restaurantId,
            $filters,
            $branchIds,
            (int) ($filters['per_page'] ?? 15)
        );

        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->orderBy('name')
            ->get();

        return view('backend.payments.index', compact(
            'payments',
            'branches'
        ));
    }

    public function refunds(PaymentFilterRequest $request): View
    {
        abort_unless(
            auth()->user()->can('payments.refund'),
            403,
            'You are not authorized to view refund management.'
        );

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds($restaurantId);
        $filters = $request->validated();

        $refunds = $this->paymentService->getRefunds(
            $restaurantId,
            $filters,
            $branchIds,
            (int) ($filters['per_page'] ?? 15)
        );

        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->orderBy('name')
            ->get();

        return view('backend.refunds.index', compact(
            'refunds',
            'branches'
        ));
    }

    public function show(int $payment): View
    {
        $restaurantId = $this->restaurantId();

        $payment = $this->paymentService->getPayment(
            $restaurantId,
            $payment
        );

        abort_unless($payment, 404);

        Gate::authorize('view', $payment);

        $order = $payment->order;

        $summary = $this->paymentService->getOrderPaymentSummary(
            $restaurantId,
            $order->id
        );

        $orderPayments = $this->paymentService->getPaymentsByOrder(
            $restaurantId,
            $order->id
        );

        /*
        |--------------------------------------------------------------------------
        | ABA KHQR Information
        |--------------------------------------------------------------------------
        */

        $qrCodeDataUri = null;
        $abaDeepLink = null;
        $checkoutQrUrl = null;

        if (
            $payment->payment_method === 'aba_khqr' &&
            $payment->provider === 'aba_payway'
        ) {
            $transaction = $payment->transactions()
                ->where('provider', 'aba_payway')
                ->latest('id')
                ->first();

            $responseData = $transaction?->response_data ?? [];

            if (is_array($responseData)) {

                // Read normalized or original ABA response.
                $qrString = data_get($responseData, '_normalized.qr_string')
                    ?? data_get($responseData, 'qr_string')
                    ?? data_get($responseData, 'data.qr_string');

                $abaDeepLink = data_get($responseData, '_normalized.abapay_deeplink')
                    ?? data_get($responseData, 'abapay_deeplink')
                    ?? data_get($responseData, 'data.abapay_deeplink');

                $checkoutQrUrl = data_get($responseData, '_normalized.checkout_qr_url')
                    ?? data_get($responseData, 'checkout_qr_url')
                    ?? data_get($responseData, 'data.checkout_qr_url');

                // Generate QR image from actual ABA QR string.
                if (is_string($qrString) && trim($qrString) !== '') {
                    $qrSvg = QrCode::format('svg')
                        ->size(300)
                        ->margin(2)
                        ->generate($qrString);

                    $qrCodeDataUri = 'data:image/svg+xml;base64,'
                        . base64_encode($qrSvg);
                }
            }
        }

        return view('backend.payments.show', compact(
            'payment',
            'order',
            'summary',
            'orderPayments',
            'qrCodeDataUri',
            'abaDeepLink',
            'checkoutQrUrl'
        ));
    }

    public function verifyAba(int $payment): RedirectResponse
    {
        $restaurantId = $this->restaurantId();

        $paymentRecord = $this->paymentService->getPayment(
            $restaurantId,
            $payment
        );

        abort_unless($paymentRecord, 404);

        Gate::authorize('view', $paymentRecord);

        Gate::authorize('verify', Payment::class);

        if (
            $paymentRecord->payment_method !== 'aba_khqr' ||
            $paymentRecord->provider !== 'aba_payway'
        ) {
            return back()->with(
                'error',
                'Only ABA KHQR payments can be verified using this action.'
            );
        }

        try {
            $verifiedPayment = $this->paymentService->verifyAbaPayment(
                $restaurantId,
                $paymentRecord->id
            );

            if ($verifiedPayment->status === 'paid') {
                return redirect()
                    ->route('admin.payments.show', $verifiedPayment->id)
                    ->with('success', 'ABA payment verified successfully.');
            }

            return redirect()
                ->route('admin.payments.show', $verifiedPayment->id)
                ->with('info', 'Payment is not yet approved by ABA PayWay.');
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Unable to verify this ABA payment. Please try again.'
            );
        }
    }

    public function createForOrder(int $order): View
    {
        Gate::authorize('create', Payment::class);

        $restaurantId = $this->restaurantId();

        $order = $this->accessibleOrder($restaurantId, $order);

        Gate::authorize('view', $order);

        $summary = $this->paymentService->getOrderPaymentSummary(
            $restaurantId,
            $order->id
        );

        $payments = $this->paymentService->getPaymentsByOrder(
            $restaurantId,
            $order->id
        );

        return view('backend.payments.create', compact(
            'order',
            'summary',
            'payments'
        ));
    }

    
    public function store(
        StorePaymentRequest $request,
        int $order
    ): RedirectResponse {
        Gate::authorize('create', Payment::class);

        $restaurantId = $this->restaurantId();

        $order = $this->accessibleOrder($restaurantId, $order);

        Gate::authorize('view', $order);

        $data = $request->validated();

        if ($data['payment_method'] === 'aba_khqr') {
            $payment = $this->paymentService->createAbaKhqrPayment(
                $restaurantId,
                $order->id,
                $data
            );

            return redirect()
                ->route('admin.payments.show', $payment->id)
                ->with(
                    'success',
                    'ABA KHQR payment request created successfully.'
                );
        }

        $payment = $this->paymentService->createPayment(
            $restaurantId,
            $order->id,
            $data
        );

        return redirect()
            ->route('admin.payments.show', $payment->id)
            ->with('success', 'Payment record created successfully.');
    }

    public function recordCash(
        StoreCashPaymentRequest $request,
        int $order
    ): RedirectResponse {
        Gate::authorize('recordCash', Payment::class);

        $restaurantId = $this->restaurantId();

        $order = $this->accessibleOrder($restaurantId, $order);

        Gate::authorize('view', $order);

        $data = $request->validated();

        $payment = $this->paymentService->recordCashPayment(
            $restaurantId,
            $order->id,
            (float) $data['amount'],
            $data['notes'] ?? null
        );

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with('success', 'Cash payment recorded successfully.');
    }


    public function createCash(int $order): View
    {
        Gate::authorize('recordCash', Payment::class);

        $restaurantId = $this->restaurantId();

        $order = $this->accessibleOrder($restaurantId, $order);

        Gate::authorize('view', $order);

        $summary = $this->paymentService->getOrderPaymentSummary(
            $restaurantId,
            $order->id
        );

        return view('backend.payments.cash', compact(
            'order',
            'summary'
        ));
    }

    public function refund(int $payment): View
    {
        $restaurantId = $this->restaurantId();

        $paymentRecord = $this->paymentService->getPayment(
            $restaurantId,
            $payment
        );

        abort_unless($paymentRecord, 404);

        Gate::authorize('refund', $paymentRecord);

        $order = $paymentRecord->order;

        $summary = $this->paymentService->getOrderPaymentSummary(
            $restaurantId,
            $order->id
        );

        return view('backend.payments.refund', compact(
            'paymentRecord',
            'order',
            'summary'
        ));
    }

    public function storeRefund(
        StorePaymentRefundRequest $request,
        int $payment
    ): RedirectResponse {
        $restaurantId = $this->restaurantId();

        $paymentRecord = $this->paymentService->getPayment(
            $restaurantId,
            $payment
        );

        abort_unless($paymentRecord, 404);

        Gate::authorize('refund', $paymentRecord);

        $data = $request->validated();

        $refundedPayment = $this->paymentService->refundPayment(
            $restaurantId,
            $paymentRecord->id,
            (float) $data['amount'],
            $data['reason']
        );

        return redirect()
            ->route('admin.payments.show', $refundedPayment->id)
            ->with('success', 'Refund recorded successfully.');
    }

    public function storeOrderRefund(
        StoreOrderRefundRequest $request,
        int $order
    ): RedirectResponse {
        $restaurantId = $this->restaurantId();

        $orderRecord = $this->accessibleOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('view', $orderRecord);

        $data = $request->validated();

        $orderPayments = $this->paymentService->getPaymentsByOrder(
            $restaurantId,
            $orderRecord->id
        );

        $paymentLookup = $orderPayments->keyBy('id');

        foreach ($data['refunds'] as $refund) {
            $paymentRecord = $paymentLookup->get(
                (int) $refund['payment_id']
            );

            if (!$paymentRecord) {
                throw ValidationException::withMessages([
                    'refunds' => 'One or more payments do not belong to this order.',
                ]);
            }

            Gate::authorize('refund', $paymentRecord);
        }

        $refundedPayments = $this->paymentService->refundOrderPayment(
            $restaurantId,
            $orderRecord->id,
            $data['refunds']
        );

        return redirect()
            ->route('admin.orders.show', $orderRecord->id)
            ->with(
                'success',
                $refundedPayments->count() . ' payment refund(s) recorded successfully.'
            );
    }

    public function closeAba(
        int $payment
    ): RedirectResponse {
        $restaurantId = $this->restaurantId();

        $paymentRecord = $this->paymentService->getPayment(
            $restaurantId,
            $payment
        );

        abort_unless($paymentRecord, 404);

        Gate::authorize('view', $paymentRecord);
        Gate::authorize('verify', Payment::class);

        if (
            $paymentRecord->payment_method !== 'aba_khqr' ||
            $paymentRecord->provider !== 'aba_payway'
        ) {
            return back()->with(
                'error',
                'Only ABA KHQR payments can be closed.'
            );
        }

        try {
            $closedPayment = $this->paymentService->closeAbaPayment(
                $restaurantId,
                $paymentRecord->id,
                'Closed manually by authorized staff.'
            );

            return redirect()
                ->route('admin.payments.show', $closedPayment->id)
                ->with(
                    'success',
                    'ABA transaction closure request processed. Current payment status: '
                    . ucfirst($closedPayment->status)
                );
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Unable to close this ABA payment. Please check its current status.'
            );
        }
    }

    // public function recordCash(
    //     StoreCashPaymentRequest $request,
    //     int $order
    // ): RedirectResponse {
    //     Gate::authorize('recordCash', Payment::class);

    //     $restaurantId = $this->restaurantId();

    //     $order = $this->accessibleOrder($restaurantId, $order);

    //     Gate::authorize('view', $order);

    //     $data = $request->validated();

    //     $payment = $this->paymentService->recordCashPayment(
    //         $restaurantId,
    //         $order->id,
    //         $data
    //     );

    //     return redirect()
    //         ->route('admin.orders.show', $order->id)
    //         ->with('success', 'Cash payment recorded successfully.');
    // }
}