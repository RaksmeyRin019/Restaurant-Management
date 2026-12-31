<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderTrackingController extends Controller
{
    /**
     * Display the order tracking lookup form.
     */
    public function index(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        return view('frontend.orders.track', [
            'restaurant' => $restaurant,
        ]);
    }

    /**
     * Verify order number and customer phone number.
     */
    public function lookup(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:30'],
        ]);

        $order = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('order_source', 'website')
            ->where('order_number', trim($validated['order_number']))
            ->where('customer_phone', trim($validated['customer_phone']))
            ->first();

        if (!$order) {
            throw ValidationException::withMessages([
                'order_number' => 'We could not find an order matching those details.',
            ]);
        }

        $this->rememberVerifiedOrder($request, $order->id);

        return redirect()->route('frontend.orders.track.show', [
            'orderNumber' => $order->order_number,
        ]);
    }

    /**
     * Display all verified orders in the current browser session.
     */
    public function history(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $orderIds = $request->session()->get(
            'website_verified_order_ids',
            []
        );

        $orders = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('order_source', 'website')
            ->whereIn('id', $orderIds)
            ->with('branch','items','restaurantTable')
            ->orderByDesc('ordered_at')
            ->get();

        return view('frontend.orders.history', [
            'restaurant' => $restaurant,
            'orders' => $orders,
        ]);
    }

    /**
     * Display a verified customer's order status and details.
     */
    public function show(Request $request, string $orderNumber)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $orderIds = $request->session()->get(
            'website_verified_order_ids',
            []
        );

        $order = Order::query()
            ->whereIn('id', $orderIds)
            ->where('restaurant_id', $restaurant->id)
            ->where('order_source', 'website')
            ->where('order_number', $orderNumber)
            ->with([
                'items.addOns',
                'branch',
                'restaurantTable',
                'tableSession',
            ])
            ->first();

        if (!$order) {
            return redirect()
                ->route('frontend.orders.track')
                ->with('error', 'Please verify your order details first.');
        }

        return view('frontend.orders.show', [
            'restaurant' => $restaurant,
            'order' => $order,
        ]);
    }

    /**
     * Clear verified orders from the current browser session.
     */
    public function clear(Request $request)
    {
        $request->session()->forget([
            'website_verified_order_ids',
            'website_last_order_id',
            'website_tracked_order_id',
        ]);

        return redirect()
            ->route('frontend.orders.track')
            ->with('success', 'Your order tracking history has been cleared.');
    }

    /**
     * Remember a verified order without duplicating its ID.
     */
    private function rememberVerifiedOrder(
        Request $request,
        int $orderId
    ): void {
        $orderIds = $request->session()->get(
            'website_verified_order_ids',
            []
        );

        $orderIds = array_map('intval', $orderIds);

        if (!in_array($orderId, $orderIds, true)) {
            $orderIds[] = $orderId;
        }

        $request->session()->put(
            'website_verified_order_ids',
            array_values($orderIds)
        );

        // Keep the legacy key temporarily for compatibility.
        $request->session()->put(
            'website_tracked_order_id',
            $orderId
        );
    }
}