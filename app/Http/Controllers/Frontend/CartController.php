<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Cart\AddToCartRequest;
use App\Http\Requests\Frontend\Cart\UpdateCartItemRequest;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Services\Contracts\Frontend\CartServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        protected CartServiceInterface $cartService
    ) {}

    public function index(Request $request): View
    {
        $cart = $this->cartService->getCart();

        $summary = $this->cartService->getCartSummary();

        $qrContext = $this->getQrContext(
            $request,
            $cart?->branch_id
        );

        return view('frontend.cart.index', [
            'cart' => $cart,
            'summary' => $summary,
            'isQrOrdering' => $qrContext !== null,
            'qrTable' => $qrContext['table'] ?? null,
            'qrSession' => $qrContext['session'] ?? null,
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $this->cartService->addItem($request->validated());

        return redirect()
            ->route('frontend.cart.index')
            ->with('success', 'Product added to your cart successfully.');
    }

    public function update(
        UpdateCartItemRequest $request,
        int $itemId
    ): RedirectResponse {
        $this->cartService->updateItem(
            $itemId,
            $request->validated()
        );

        return redirect()
            ->route('frontend.cart.index')
            ->with('success', 'Cart item updated successfully.');
    }

    public function destroy(int $itemId): RedirectResponse
    {
        $this->cartService->removeItem($itemId);

        return redirect()
            ->route('frontend.cart.index')
            ->with('success', 'Cart item removed successfully.');
    }

    public function clear(): RedirectResponse
    {
        $this->cartService->clearCart();

        return redirect()
            ->route('frontend.cart.index')
            ->with('success', 'Your cart has been cleared.');
    }

    private function getQrContext(
        Request $request,
        ?int $cartBranchId = null
    ): ?array {
        $tableId = $request->session()->get('public_table_id');
        $sessionId = $request->session()->get('public_table_session_id');

        if (!$tableId && !$sessionId) {
            return null;
        }

        if (!$tableId || !$sessionId) {
            throw ValidationException::withMessages([
                'session' => 'Your QR table session is invalid. Please scan the QR code again.',
            ]);
        }

        $restaurant = $request->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $table = RestaurantTable::query()
            ->with('branch')
            ->whereKey($tableId)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->where('status', 'active');
            })
            ->first();

        if (
            !$table ||
            ($cartBranchId !== null &&
                (int) $table->branch_id !== (int) $cartBranchId)
        ) {
            throw ValidationException::withMessages([
                'session' => 'Your cart does not match the selected QR table.',
            ]);
        }

        $tableSession = TableSession::query()
            ->whereKey($sessionId)
            ->where('restaurant_table_id', $table->id)
            ->where('status', 'active')
            ->first();

        if (!$tableSession) {
            throw ValidationException::withMessages([
                'session' => 'Your table session has expired. Please scan the QR code again.',
            ]);
        }

        return [
            'table' => $table,
            'session' => $tableSession,
        ];
    }
}
