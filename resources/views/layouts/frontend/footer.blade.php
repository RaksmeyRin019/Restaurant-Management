@php
    $currentRestaurant = request()->attributes->get('currentRestaurant');
@endphp
<footer class="mt-20 border-t border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-7xl px-5 py-12">

        <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">

            {{-- Restaurant Branding --}}
            <div>
                <h3 class="text-xl font-extrabold tracking-tight text-slate-900">
                    {{ $restaurant->name ?? 'Restaurant' }}
                </h3>

                <p class="mt-4 text-sm leading-7 text-slate-500">
                    {{ $restaurant->description ?? 'Delicious food. Great experience. We look forward to serving you.' }}
                </p>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">
                    Quick Links
                </h4>

                <ul class="mt-4 space-y-3 text-sm text-slate-500">
                    <li>
                        <a href="{{ route('frontend.home') }}"
                           class="transition hover:text-orange-600">
                            Home
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.menu.index') }}"
                           class="transition hover:text-orange-600">
                            Our Menu
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.cart.index') }}"
                           class="transition hover:text-orange-600">
                            Shopping Cart
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.orders.track') }}"
                           class="transition hover:text-orange-600">
                            Track My Order
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('frontend.orders.history') }}"
                           class="transition hover:text-orange-600">
                            My Orders
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Contact Information --}}
            <div>
                <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">
                    Contact Us
                </h4>

                <ul class="mt-4 space-y-3 text-sm text-slate-500">

                    @if (!empty($restaurant->phone))
                        <li>
                            <span class="font-medium text-slate-700">Phone:</span>
                            {{ $restaurant->phone }}
                        </li>
                    @endif

                    @if (!empty($restaurant->email))
                        <li class="break-all">
                            <span class="font-medium text-slate-700">Email:</span>
                            {{ $restaurant->email }}
                        </li>
                    @endif

                    @if (!empty($restaurant->address))
                        <li>
                            <span class="font-medium text-slate-700">Address:</span>
                            {{ $restaurant->address }}
                        </li>
                    @endif

                    @if (
                        empty($restaurant->phone) &&
                        empty($restaurant->email) &&
                        empty($restaurant->address)
                    )
                        <li>
                            Please contact our restaurant for more information.
                        </li>
                    @endif

                </ul>
            </div>

            {{-- Customer Experience --}}
            <div>
                <h4 class="text-sm font-bold uppercase tracking-wider text-slate-900">
                    Customer Experience
                </h4>

                <p class="mt-4 text-sm leading-7 text-slate-500">
                    Explore our menu, customize your order, and enjoy a convenient
                    ordering experience.
                </p>

                <a href="{{ route('frontend.menu.index') }}"
                   class="mt-5 inline-flex items-center rounded-lg bg-orange-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-700">
                    Explore Menu
                    <span class="ml-2">→</span>
                </a>
            </div>

        </div>

        {{-- Copyright --}}
        <div class="mt-12 border-t border-slate-200 pt-6">
            <div class="flex flex-col items-center justify-between gap-3 text-center sm:flex-row sm:text-left">

                <p class="text-sm text-slate-500">
                    © {{ date('Y') }}
                    <span class="font-semibold text-slate-700">
                        {{ $restaurant->name ?? 'Restaurant' }}
                    </span>.
                    All rights reserved.
                </p>

                <p class="text-xs text-slate-400">
                    Made for a better dining experience.
                </p>

            </div>
        </div>

    </div>
</footer>