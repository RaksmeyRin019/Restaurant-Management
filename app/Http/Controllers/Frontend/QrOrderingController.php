<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StartQrTableSessionRequest;
use App\Models\RestaurantTable;
use App\Services\TableSessionService;
use Illuminate\Http\Request;

class QrOrderingController extends Controller
{
    public function show(Request $request, string $qrToken)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        $table = RestaurantTable::query()
            ->with([
                'branch',
                'sessions' => function ($query) {
                    $query->where('status', 'active')
                        ->latest('started_at');
                },
            ])
            ->where('qr_token', $qrToken)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->where('status', 'active');
            })
            ->firstOrFail();

        if (!$table->branch) {
            abort(404, 'Branch not found.');
        }

        $activeSession = $table->sessions->first();

        $hasJoinedSession = $activeSession
            && (int) $request->session()->get('public_table_id') === (int) $table->id
            && (int) $request->session()->get('public_table_session_id') === (int) $activeSession->id;

        return view('frontend.qr-ordering.index', [
            'restaurant' => $restaurant,
            'branch' => $table->branch,
            'table' => $table,
            'activeSession' => $activeSession,
            'hasJoinedSession' => (bool) $hasJoinedSession,
        ]);
    }

    public function start(
        StartQrTableSessionRequest $request,
        string $qrToken,
        TableSessionService $tableSessionService
    ) {
        $restaurant = $request->attributes->get('currentRestaurant');

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        $table = RestaurantTable::query()
            ->with('branch')
            ->where('qr_token', $qrToken)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->where('status', 'active');
            })
            ->firstOrFail();

        $session = $tableSessionService->openSession([
            'restaurant_table_id' => $table->id,
            'customer_name' => $request->validated('customer_name'),
            'customer_phone' => $request->validated('customer_phone'),
            'guest_count' => $request->validated('guest_count'),
        ], null);

        $request->session()->put([
            'public_table_id' => $table->id,
            'public_table_session_id' => $session->id,
            'public_branch_id' => $table->branch_id,
        ]);

        return redirect()
            ->route('frontend.qr.show', ['qrToken' => $qrToken])
            ->with('success', 'Your table session has started successfully.');
    }

    public function join(Request $request, string $qrToken)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        $table = RestaurantTable::query()
            ->with([
                'branch',
                'sessions' => function ($query) {
                    $query->where('status', 'active')
                        ->latest('started_at');
                },
            ])
            ->where('qr_token', $qrToken)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->where('status', 'active');
            })
            ->firstOrFail();

        $activeSession = $table->sessions->first();

        if (!$activeSession) {
            return back()->withErrors([
                'session' => 'There is no active table session. Please start a new session.',
            ]);
        }

        $request->session()->put([
            'public_table_id' => $table->id,
            'public_table_session_id' => $activeSession->id,
            'public_branch_id' => $table->branch_id,
        ]);

        return redirect()
            ->route('frontend.qr.show', ['qrToken' => $qrToken])
            ->with('success', 'You have joined the table session.');
    }

    public function menu(Request $request, string $qrToken)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        $table = RestaurantTable::query()
            ->with('branch')
            ->where('qr_token', $qrToken)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->where('status', 'active');
            })
            ->firstOrFail();

        $tableId = $request->session()->get('public_table_id');
        $sessionId = $request->session()->get('public_table_session_id');

        if (
            !$tableId ||
            !$sessionId ||
            (int) $tableId !== (int) $table->id
        ) {
            return redirect()
                ->route('frontend.qr.show', ['qrToken' => $qrToken])
                ->withErrors([
                    'session' => 'Please join your table session before ordering.',
                ]);
        }

        $activeSession = $table->sessions()
            ->where('id', $sessionId)
            ->where('status', 'active')
            ->first();

        if (!$activeSession) {
            $request->session()->forget([
                'public_table_id',
                'public_table_session_id',
                'public_branch_id',
            ]);

            return redirect()
                ->route('frontend.qr.show', ['qrToken' => $qrToken])
                ->withErrors([
                    'session' => 'Your table session is no longer active.',
                ]);
        }

        $request->session()->put(
            'public_branch_id',
            $table->branch_id
        );

        return redirect()->route('frontend.menu.index');
    }
}
