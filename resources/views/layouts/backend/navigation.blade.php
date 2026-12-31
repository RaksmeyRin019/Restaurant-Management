
@php
    $currentUser = auth()->user();

    $isSuperAdmin = $currentUser?->hasRole('super_admin') ?? false;

    $restaurants = $isSuperAdmin
        ? \App\Models\Restaurant::query()->orderBy('name')->get()
        : collect();

    $selectedRestaurantId = session('selected_restaurant_id');

    $selectedRestaurant = $isSuperAdmin && $selectedRestaurantId
        ? $restaurants->firstWhere('id', (int) $selectedRestaurantId)
        : null;
@endphp

<header class="sticky top-0 z-30 flex min-h-[72px] flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-3 sm:px-8">

    {{-- Left: Page heading --}}
    <div class="flex items-center gap-4">
        <button
            @click="sidebarOpen = true"
            class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <div>
            <p class="text-sm font-semibold text-slate-900">
                @yield('page-heading', 'Dashboard')
            </p>

            <p class="hidden text-xs text-slate-400 sm:block">
                Manage your restaurant operations
            </p>
        </div>
    </div>

    {{-- Right: Restaurant selector and user actions --}}
    <div class="flex flex-wrap items-center gap-3 sm:gap-4">

        {{-- Super Admin Restaurant Selector --}}
        @if($isSuperAdmin)
            <div class="flex flex-wrap items-center gap-2">

                <form
                    method="POST"
                    action="{{ route('admin.restaurant-context.select') }}"
                    class="flex items-center gap-2"
                >
                    @csrf

                    <select
                        name="restaurant_id"
                        onchange="this.form.submit()"
                        class="max-w-[180px] rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 sm:max-w-[220px]"
                    >
                        <option value="">Select Restaurant</option>

                        @foreach($restaurants as $restaurant)
                            <option
                                value="{{ $restaurant->id }}"
                                @selected((int) $selectedRestaurantId === $restaurant->id)
                            >
                                {{ $restaurant->name }}
                            </option>
                        @endforeach
                    </select>
                </form>

                @if($selectedRestaurant)
                    <form
                        method="POST"
                        action="{{ route('admin.restaurant-context.clear') }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="rounded-lg px-2 py-2 text-xs font-medium text-rose-600 transition hover:bg-rose-50"
                        >
                            Clear
                        </button>
                    </form>
                @endif

            </div>
        @endif

        {{-- Notifications --}}
        <button
            type="button"
            class="relative rounded-xl p-2 text-slate-500 transition hover:bg-slate-100"
            aria-label="Notifications"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
            </svg>
        </button>

        {{-- User information --}}
        <div class="hidden text-right sm:block">
            <p class="text-sm font-semibold text-slate-800">
                {{ $currentUser->name }}
            </p>

            <p class="text-xs text-slate-400">
                {{ $currentUser->getRoleNames()->first() ?? 'User' }}
            </p>
        </div>

        {{-- Avatar --}}
        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-700">
            {{ strtoupper(substr($currentUser->name, 0, 1)) }}
        </div>

        {{-- Logout --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                class="hidden text-sm font-medium text-slate-500 hover:text-rose-600 sm:block"
            >
                Logout
            </button>
        </form>

    </div>
</header>
