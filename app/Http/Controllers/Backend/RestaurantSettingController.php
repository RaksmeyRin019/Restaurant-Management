<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateRestaurantSettingRequest;
use App\Models\Restaurant;
use App\Services\Interfaces\RestaurantSettingServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class RestaurantSettingController extends Controller
{
    public function __construct(
        protected RestaurantSettingServiceInterface $settingService
    ) {}

    /**
     * Get the restaurant ID for the authenticated user.
     */
    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(!$restaurantId, 403, 'Please select a restaurant first.');

            return (int) $restaurantId;
        }

        abort_if(!$user->restaurant_id, 403, 'No restaurant is assigned to your account.');

        return (int) $user->restaurant_id;
    }

    /**
     * Display restaurant settings.
     */
    public function index(): View
    {
        $restaurant = $this->settingService->getSettings(
            $this->getRestaurantId()
        );

        Gate::authorize('view', $restaurant);

        return view('backend.settings.restaurant', compact('restaurant'));
    }

    /**
     * Update restaurant settings.
     */
    public function update(
        UpdateRestaurantSettingRequest $request
    ): RedirectResponse {
        $restaurant = $this->settingService->getSettings(
            $this->getRestaurantId()
        );

        Gate::authorize('update', $restaurant);

        $data = $request->safe()->except(['logo']);

        $oldLogo = $restaurant->logo;
        $newLogo = null;

        if ($request->hasFile('logo')) {
            $newLogo = $request->file('logo')->store(
                'restaurants/logos',
                'public'
            );

            $data['logo'] = $newLogo;
        }

        try {
            $this->settingService->updateSettings(
                $restaurant->id,
                $data
            );

            if ($newLogo && $oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }

            return redirect()
                ->route('admin.settings.restaurant.index')
                ->with('success', 'Restaurant settings updated successfully.');

        } catch (Throwable $exception) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $exception;
        }
    }
}
