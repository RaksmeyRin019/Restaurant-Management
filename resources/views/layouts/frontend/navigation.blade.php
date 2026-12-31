@php
    $currentRestaurant = request()->attributes->get('currentRestaurant');
    $restaurantName = $currentRestaurant?->name ?? 'Restaurant';
    $restaurantLogo = $currentRestaurant?->logo;
    $cartCount = $frontendCartCount ?? 0;

    $isHome = request()->routeIs('frontend.home');
    $isMenu = request()->routeIs('frontend.menu.*');
    $isTrack = request()->routeIs('frontend.orders.track*');
    $isHistory = request()->routeIs('frontend.orders.history');
    $isCart = request()->routeIs('frontend.cart.*');

    $activeClass = 'text-emerald-600 font-bold';
    $inactiveClass = 'text-slate-600 font-medium hover:text-emerald-600';
@endphp

<header
    x-data="{ mobileMenuOpen: false }"
    @keydown.escape.window="mobileMenuOpen = false"
    class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 backdrop-blur"
>
    <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 lg:px-8">

        {{-- Restaurant Branding --}}
        <a
            href="{{ route('frontend.home') }}"
            class="flex min-w-0 items-center gap-3"
        >
            @if($restaurantLogo)
                <img
                    src="{{ asset('storage/' . $restaurantLogo) }}"
                    alt="{{ $restaurantName }}"
                    class="h-10 w-10 shrink-0 rounded-xl object-cover"
                >
            @else
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold text-white">
                    {{ strtoupper(substr($restaurantName, 0, 1)) }}
                </div>
            @endif

            <span class="truncate text-lg font-bold text-slate-900">
                {{ $restaurantName }}
            </span>
        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden items-center gap-7 lg:flex">

            <a
                href="{{ route('frontend.home') }}"
                @class([
                    'text-sm transition',
                    $activeClass => $isHome,
                    $inactiveClass => !$isHome,
                ])
            >
                Home
            </a>

            <a
                href="{{ route('frontend.menu.index') }}"
                @class([
                    'text-sm transition',
                    $activeClass => $isMenu,
                    $inactiveClass => !$isMenu,
                ])
            >
                Menu
            </a>

            <a
                href="{{ route('frontend.orders.track') }}"
                @class([
                    'text-sm transition',
                    $activeClass => $isTrack,
                    $inactiveClass => !$isTrack,
                ])
            >
                Track Order
            </a>

            <a
                href="{{ route('frontend.orders.history') }}"
                @class([
                    'text-sm transition',
                    $activeClass => $isHistory,
                    $inactiveClass => !$isHistory,
                ])
            >
                My Orders
            </a>

            {{-- Desktop Cart --}}
            <a
                href="{{ route('frontend.cart.index') }}"
                @class([
                    'relative inline-flex items-center gap-2 text-sm transition',
                    $activeClass => $isCart,
                    $inactiveClass => !$isCart,
                ])
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M3 3h2l2.2 11.2a2 2 0 002 1.6h8.9a2 2 0 002-1.6L22 7H6"
                    />
                    <circle cx="10" cy="20" r="1" />
                    <circle cx="18" cy="20" r="1" />
                </svg>

                My Cart

                @if($cartCount > 0)
                    <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold text-white">
                        {{ $cartCount > 99 ? '99+' : $cartCount }}
                    </span>
                @endif
            </a>

        </nav>

        {{-- Desktop Order Button --}}
        <a
            href="{{ route('frontend.menu.index') }}"
            class="hidden rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 lg:inline-flex"
        >
            Order Now
        </a>

        {{-- Mobile Menu Button --}}
        <button
            type="button"
            @click="mobileMenuOpen = !mobileMenuOpen"
            :aria-expanded="mobileMenuOpen.toString()"
            aria-label="Toggle navigation menu"
            class="relative flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-50 lg:hidden"
        >
            <svg
                x-show="!mobileMenuOpen"
                x-cloak
                xmlns="http://www.w3.org/2000/svg"
                class="h-6 w-6"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M4 6h16M4 12h16M4 18h16"
                />
            </svg>

            <svg
                x-show="mobileMenuOpen"
                x-cloak
                xmlns="http://www.w3.org/2000/svg"
                class="h-6 w-6"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12"
                />
            </svg>

            @if($cartCount > 0)
                <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                    {{ $cartCount > 99 ? '99+' : $cartCount }}
                </span>
            @endif
        </button>

    </div>

    {{-- Mobile Navigation --}}
    <div
        x-show="mobileMenuOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        @click.outside="mobileMenuOpen = false"
        class="border-t border-slate-100 bg-white px-5 py-4 shadow-lg lg:hidden"
    >

        <nav class="mx-auto flex max-w-7xl flex-col gap-1">

            <a
                href="{{ route('frontend.home') }}"
                @click="mobileMenuOpen = false"
                @class([
                    'rounded-lg px-4 py-3 text-sm transition',
                    'bg-emerald-50 text-emerald-700 font-bold' => $isHome,
                    'text-slate-600 hover:bg-slate-50' => !$isHome,
                ])
            >
                Home
            </a>

            <a
                href="{{ route('frontend.menu.index') }}"
                @click="mobileMenuOpen = false"
                @class([
                    'rounded-lg px-4 py-3 text-sm transition',
                    'bg-emerald-50 text-emerald-700 font-bold' => $isMenu,
                    'text-slate-600 hover:bg-slate-50' => !$isMenu,
                ])
            >
                Menu
            </a>

            <a
                href="{{ route('frontend.orders.track') }}"
                @click="mobileMenuOpen = false"
                @class([
                    'rounded-lg px-4 py-3 text-sm transition',
                    'bg-emerald-50 text-emerald-700 font-bold' => $isTrack,
                    'text-slate-600 hover:bg-slate-50' => !$isTrack,
                ])
            >
                Track Order
            </a>

            <a
                href="{{ route('frontend.orders.history') }}"
                @click="mobileMenuOpen = false"
                @class([
                    'rounded-lg px-4 py-3 text-sm transition',
                    'bg-emerald-50 text-emerald-700 font-bold' => $isHistory,
                    'text-slate-600 hover:bg-slate-50' => !$isHistory,
                ])
            >
                My Orders
            </a>

            <a
                href="{{ route('frontend.cart.index') }}"
                @click="mobileMenuOpen = false"
                @class([
                    'flex items-center justify-between rounded-lg px-4 py-3 text-sm transition',
                    'bg-emerald-50 text-emerald-700 font-bold' => $isCart,
                    'text-slate-600 hover:bg-slate-50' => !$isCart,
                ])
            >
                <span>My Cart</span>

                @if($cartCount > 0)
                    <span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-red-500 px-2 text-xs font-bold text-white">
                        {{ $cartCount > 99 ? '99+' : $cartCount }}
                    </span>
                @endif
            </a>

            <a
                href="{{ route('frontend.menu.index') }}"
                @click="mobileMenuOpen = false"
                class="mt-3 flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700"
            >
                Order Now
            </a>

        </nav>

    </div>

</header>