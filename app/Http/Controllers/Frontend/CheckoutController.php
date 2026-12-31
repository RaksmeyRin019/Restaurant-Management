<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\CheckoutRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Services\Contracts\Frontend\CartServiceInterface;
use App\Services\Interfaces\OrderServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartServiceInterface $cartService
    ) {}

    public function index(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $cart = $this->cartService->getCart();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()
                ->route('frontend.cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $cart->load('items.addOns');

        $summary = $this->cartService->getCartSummary();

        $qrContext = $this->getQrContext(
            $request,
            $restaurant->id
        );

        return view('frontend.checkout.index', [
            'restaurant' => $restaurant,
            'cart' => $cart,
            'summary' => $summary,
            'isQrCheckout' => $qrContext !== null,
            'qrTable' => $qrContext['table'] ?? null,
            'qrSession' => $qrContext['session'] ?? null,
        ]);
    }

    public function store(
        CheckoutRequest $request,
        OrderServiceInterface $orderService
    ) {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $cart = $this->cartService->getCart();

        if (!$cart) {
            return redirect()
                ->route('frontend.cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $order = DB::transaction(function () use (
            $cart,
            $restaurant,
            $request,
            $orderService
        ) {
            $lockedCart = Cart::query()
                ->where('id', $cart->id)
                ->where('restaurant_id', $restaurant->id)
                ->where('branch_id', $cart->branch_id)
                ->where('status', 'active')
                ->with('items.addOns')
                ->lockForUpdate()
                ->first();

            if (!$lockedCart || $lockedCart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty or has already been submitted.',
                ]);
            }

            // Lock and re-validate QR table/session.
            // Lock order: table first, then table session.
            $qrContext = $this->getQrContext(
                $request,
                $restaurant->id,
                $lockedCart->branch_id,
                true
            );

            $isQrCheckout = $qrContext !== null;

            $items = $lockedCart->items->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'variation_id' => $item->product_variation_id,
                    'quantity' => $item->quantity,
                    'special_instructions' => null,
                    'add_ons' => $item->addOns->map(function ($addOn) {
                        return [
                            'add_on_id' => $addOn->add_on_id,
                            'quantity' => $addOn->quantity,
                        ];
                    })->values()->all(),
                ];
            })->values()->all();

            $orderData = [
                'branch_id' => $lockedCart->branch_id,
                'order_source' => 'website',
                'order_type' => $isQrCheckout
                    ? 'dine_in'
                    : 'takeaway',
                'customer_name' => $request->validated('customer_name'),
                'customer_phone' => $request->validated('customer_phone'),
                'notes' => $request->validated('notes'),
            ];

            if ($isQrCheckout) {
                $orderData['restaurant_table_id'] =
                    $qrContext['table']->id;

                $orderData['table_session_id'] =
                    $qrContext['session']->id;
            }

            $order = $orderService->createDraft(
                $restaurant->id,
                $orderData,
                $items
            );

            $lockedCart->update([
                'status' => 'converted',
            ]);

            return $order;
        });

        $request->session()->put(
            'website_last_order_id',
            $order->id
        );

        return redirect()->route('frontend.checkout.confirmation');
    }

    public function confirmation(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $orderId = $request->session()->get('website_last_order_id');

        if (!$orderId) {
            return redirect()->route('frontend.home');
        }

        $order = Order::query()
            ->where('id', $orderId)
            ->where('restaurant_id', $restaurant->id)
            ->where('order_source', 'website')
            ->with([
                'items.addOns',
                'branch',
                'restaurantTable',
                'tableSession',
            ])
            ->firstOrFail();

        $request->session()->put(
            'website_tracked_order_id',
            $order->id
        );

        $orderIds = $request->session()->get('website_verified_order_ids', []);

        $orderIds = array_map('intval', $orderIds);

        if (!in_array((int) $order->id, $orderIds, true)) {
            $orderIds[] = (int) $order->id;
        }

        $request->session()->put(
            'website_verified_order_ids',
            array_values($orderIds)
        );

        return view('frontend.checkout.confirmation', [
            'restaurant' => $restaurant,
            'order' => $order,
        ]);
    }

    /**
     * Resolve and validate the current customer's QR table session.
     */
    private function getQrContext(
        Request $request,
        int $restaurantId,
        ?int $expectedBranchId = null,
        bool $lockForUpdate = false
    ): ?array {
        $session = $request->session();

        $tableId = $session->get('public_table_id');
        $sessionId = $session->get('public_table_session_id');

        // Normal website ordering.
        if (!$tableId && !$sessionId) {
            return null;
        }

        // QR context must contain both IDs.
        if (!$tableId || !$sessionId) {
            $this->clearQrContext($session);

            throw ValidationException::withMessages([
                'session' => 'Your QR table session is invalid. Please scan the table QR code again.',
            ]);
        }

        $tableQuery = RestaurantTable::query()
            ->whereKey($tableId)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            });

        if ($lockForUpdate) {
            $tableQuery->lockForUpdate();
        }

        $table = $tableQuery->first();

        if (
            !$table ||
            (
                $expectedBranchId !== null &&
                (int) $table->branch_id !== (int) $expectedBranchId
            )
        ) {
            $this->clearQrContext($session);

            throw ValidationException::withMessages([
                'session' => 'Your QR table does not match the selected branch.',
            ]);
        }

        $tableSessionQuery = TableSession::query()
            ->whereKey($sessionId)
            ->where('restaurant_table_id', $table->id)
            ->where('status', 'active');

        if ($lockForUpdate) {
            $tableSessionQuery->lockForUpdate();
        }

        $tableSession = $tableSessionQuery->first();

        if (!$tableSession) {
            $this->clearQrContext($session);

            throw ValidationException::withMessages([
                'session' => 'Your table session has expired. Please scan the table QR code again.',
            ]);
        }

        $session->put('public_branch_id', $table->branch_id);

        return [
            'table' => $table,
            'session' => $tableSession,
        ];
    }

    /**
     * Clear all QR ordering context.
     */
    private function clearQrContext($session): void
    {
        $session->forget([
            'public_table_id',
            'public_table_session_id',
            'public_branch_id',
        ]);
    }
}
