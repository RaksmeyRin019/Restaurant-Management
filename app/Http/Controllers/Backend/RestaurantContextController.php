<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RestaurantContextController extends Controller
{
    /**
     * Select the active restaurant for Super Admin.
     */
    public function select(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Only Super Admin can switch restaurants.
        abort_unless(
            $user && $user->hasRole('super_admin'),
            403,
            'You are not allowed to switch restaurants.'
        );

        $validated = $request->validate([
            'restaurant_id' => [
                'required',
                'integer',
                'exists:restaurants,id',
            ],
        ]);

        $restaurant = Restaurant::query()
            ->findOrFail($validated['restaurant_id']);

        // Store selected restaurant in session.
        $request->session()->put(
            'selected_restaurant_id',
            $restaurant->id
        );

        return redirect()
            ->back()
            ->with(
                'success',
                'Restaurant context switched to ' . $restaurant->name
            );
    }

    /**
     * Clear the selected restaurant.
     */
    public function clear(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user && $user->hasRole('super_admin'),
            403
        );

        $request->session()->forget('selected_restaurant_id');

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Restaurant context cleared.');
    }
}
