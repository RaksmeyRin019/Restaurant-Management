
@extends('layouts.frontend.app')

@section('title', 'Home')

@section('content')

{{-- Hero --}}
<section class="relative isolate overflow-hidden bg-slate-950">

    <div class="absolute inset-0 bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950"></div>

    <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-emerald-500/10 blur-3xl"></div>
    <div class="absolute -bottom-32 left-0 h-80 w-80 rounded-full bg-orange-500/10 blur-3xl"></div>

    <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-20 sm:py-24 lg:grid-cols-2 lg:px-8 lg:py-32">

        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/30 bg-emerald-400/10 px-4 py-2 text-xs font-bold tracking-wider text-emerald-300">
                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                WELCOME TO {{ strtoupper($restaurant->name) }}
            </span>

            <h1 class="mt-7 max-w-2xl text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-6xl lg:text-7xl">
                Good food.
                <span class="block text-emerald-400">Great moments.</span>
            </h1>

            <p class="mt-6 max-w-lg text-base leading-8 text-slate-300 sm:text-lg">
                Discover delicious meals prepared with care.
                Explore {{ $restaurant->name }}'s menu and enjoy a wonderful dining experience.
            </p>

            <div class="mt-9 flex flex-col gap-3 sm:flex-row">

                <a href="{{ route('frontend.menu.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-7 py-4 text-sm font-bold text-white shadow-lg shadow-emerald-950/30 transition hover:-translate-y-0.5 hover:bg-emerald-600">
                    Explore Our Menu

                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-5 w-5" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M5 12h14m-7-7l7 7-7 7"/>
                    </svg>
                </a>

                <a href="#about"
                   class="inline-flex items-center justify-center rounded-xl border border-white/20 px-7 py-4 text-sm font-semibold text-white transition hover:bg-white/10">
                    Discover More
                </a>

            </div>

            <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4 text-sm text-slate-300">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🥗</span>
                    <span>Fresh Ingredients</span>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-lg">🍳</span>
                    <span>Made with Care</span>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-lg">📱</span>
                    <span>Easy Ordering</span>
                </div>
            </div>
        </div>

        <div class="relative">

            <div class="absolute -inset-4 rounded-[2rem] bg-emerald-400/10 blur-2xl"></div>

            <div class="relative flex min-h-80 items-center justify-center overflow-hidden rounded-3xl border border-white/10 bg-white/5 p-8 text-center shadow-2xl backdrop-blur-sm sm:min-h-96">

                <div>
                    @if ($restaurant->logo)
                        <img
                            src="{{ asset('storage/' . $restaurant->logo) }}"
                            alt="{{ $restaurant->name }}"
                            class="mx-auto h-32 w-32 rounded-3xl border border-white/10 bg-white object-cover p-2 shadow-xl sm:h-40 sm:w-40"
                        >
                    @else
                        <div class="mx-auto flex h-32 w-32 items-center justify-center rounded-3xl bg-emerald-500/20 text-7xl sm:h-40 sm:w-40">
                            🍽️
                        </div>
                    @endif

                    <p class="mt-7 text-2xl font-extrabold text-white">
                        {{ $restaurant->name }}
                    </p>

                    <p class="mt-2 text-sm text-slate-400">
                        Freshly prepared for you.
                    </p>

                    <div class="mx-auto mt-6 h-1 w-16 rounded-full bg-emerald-400"></div>
                </div>

            </div>

            <div class="absolute -bottom-5 -left-3 rounded-2xl border border-white/10 bg-white p-4 shadow-xl sm:-left-7">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-xl">
                        ❤️
                    </span>

                    <div>
                        <p class="text-sm font-bold text-slate-900">
                            Made with Care
                        </p>
                        <p class="text-xs text-slate-500">
                            Every meal matters
                        </p>
                    </div>
                </div>
            </div>

        </div>

    </div>
</section>


{{-- Branch Selector --}}
@if (
    !session()->has('public_table_id') &&
    !session()->has('public_table_session_id')
)
<section class="relative z-10 mx-auto -mt-8 max-w-5xl px-5">

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-xl sm:p-7">

        <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">

            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                    Find Your Location
                </p>

                <h2 class="mt-2 text-xl font-extrabold text-slate-900">
                    Select Your Preferred Branch
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Choose a branch to see available dishes and prices.
                </p>
            </div>

            @if ($branches->isNotEmpty())

                <form
                    action="{{ route('frontend.branch.select') }}"
                    method="POST"
                    class="flex w-full flex-col gap-3 sm:flex-row md:max-w-md"
                >
                    @csrf

                    <select
                        name="branch_id"
                        required
                        class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    >
                        @foreach ($branches as $branch)
                            <option
                                value="{{ $branch->id }}"
                                @selected($selectedBranch?->id === $branch->id)
                            >
                                {{ $branch->name }}
                                @if ($branch->city)
                                    - {{ $branch->city }}
                                @endif
                            </option>
                        @endforeach
                    </select>

                    <button
                        type="submit"
                        class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-emerald-700"
                    >
                        Select Branch
                    </button>
                </form>

            @else

                <div class="rounded-xl bg-amber-50 px-5 py-3 text-sm text-amber-700">
                    No active branches are currently available.
                </div>

            @endif

        </div>

        @if ($selectedBranch)
            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 text-sm">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>

                <span class="text-slate-500">Currently selected:</span>

                <span class="font-bold text-slate-900">
                    {{ $selectedBranch->name }}
                </span>
            </div>
        @endif

    </div>

</section>
@endif


{{-- Restaurant Categories --}}
<section class="mx-auto max-w-7xl px-5 pt-20 lg:px-8">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">

        <div>
            <p class="text-xs font-bold uppercase tracking-[2px] text-emerald-600">
                Explore Our Menu
            </p>

            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Browse Categories
            </h2>

            <p class="mt-3 text-sm text-slate-500">
                Discover something delicious from our menu.
            </p>
        </div>

        <a href="{{ route('frontend.menu.index') }}"
           class="inline-flex items-center gap-2 text-sm font-bold text-emerald-600 hover:text-emerald-700">
            View Full Menu →
        </a>

    </div>

    @if ($categories->isNotEmpty())

        <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4">

            @foreach ($categories as $category)

                <a
                    href="{{ route('frontend.menu.index', ['category' => $category->id]) }}"
                    class="group overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                >

                    @if ($category->image)

                        <div class="overflow-hidden">
                            <img
                                src="{{ asset('storage/' . $category->image) }}"
                                alt="{{ $category->name }}"
                                loading="lazy"
                                class="h-36 w-full object-cover transition duration-500 group-hover:scale-110 sm:h-44"
                            >
                        </div>

                    @else

                        <div class="flex h-36 items-center justify-center bg-gradient-to-br from-emerald-50 to-slate-100 text-5xl sm:h-44">
                            🍽️
                        </div>

                    @endif

                    <div class="p-4 sm:p-5">

                        <h3 class="font-extrabold text-slate-900 transition group-hover:text-emerald-600">
                            {{ $category->name }}
                        </h3>

                        <p class="mt-2 line-clamp-2 text-xs leading-5 text-slate-500">
                            {{ $category->description ?: 'Discover delicious dishes in this category.' }}
                        </p>

                        <p class="mt-4 text-xs font-bold text-emerald-600">
                            Explore Category →
                        </p>

                    </div>

                </a>

            @endforeach

        </div>

    @else

        <div class="mt-10 rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-10 text-center">
            <div class="text-5xl">🍽️</div>

            <p class="mt-4 font-bold text-slate-700">
                Categories Coming Soon
            </p>

            <p class="mt-2 text-sm text-slate-500">
                We are preparing our menu for you.
            </p>
        </div>

    @endif

</section>


{{-- Popular Dishes --}}
<section class="bg-slate-50 py-20">

    <div class="mx-auto max-w-7xl px-5 lg:px-8">

        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">

            <div>
                <p class="text-xs font-bold uppercase tracking-[2px] text-emerald-600">
                    Customer Favorites
                </p>

                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Popular Dishes
                </h2>

                <p class="mt-3 text-sm text-slate-500">
                    Delicious choices available at
                    {{ $selectedBranch?->name ?? 'our restaurant' }}.
                </p>
            </div>

            <a href="{{ route('frontend.menu.index') }}"
               class="text-sm font-bold text-emerald-600 hover:text-emerald-700">
                View Full Menu →
            </a>

        </div>

        @if ($featuredProducts->isNotEmpty())

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">

                @foreach ($featuredProducts as $branchProduct)

                    @php
                        $product = $branchProduct->product;
                        $variation = $branchProduct->variation;
                    @endphp

                    @if ($product)

                        <div class="group overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">

                            {{-- Product Image --}}
                            @if ($product->image)

                                <div class="overflow-hidden">
                                    <img
                                        src="{{ asset('storage/' . $product->image) }}"
                                        alt="{{ $product->name }}"
                                        loading="lazy"
                                        class="h-52 w-full object-cover transition duration-500 group-hover:scale-105"
                                    >
                                </div>

                            @else

                                <div class="flex h-52 items-center justify-center bg-slate-100 text-6xl">
                                    🍲
                                </div>

                            @endif

                            <div class="p-5">

                                @if ($product->category)
                                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-600">
                                        {{ $product->category->name }}
                                    </p>
                                @endif

                                <h3 class="mt-2 text-lg font-extrabold text-slate-900">
                                    {{ $product->name }}
                                </h3>

                                @if ($variation)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $variation->name }}
                                    </p>
                                @endif

                                @if ($product->description)
                                    <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">
                                        {{ $product->description }}
                                    </p>
                                @endif

                                {{-- Price --}}
                                <div class="mt-5 border-t border-slate-100 pt-4">

                                    <p class="text-xs text-slate-400">
                                        Price
                                    </p>

                                    <p class="mt-1 text-xl font-extrabold text-emerald-600">
                                        {{ $restaurant->default_currency }}
                                        {{ number_format((float) $branchProduct->selling_price, 2) }}
                                    </p>

                                </div>

                                {{-- Add To Cart --}}
                                {{-- <form
                                    action="{{ route('frontend.cart.store') }}"
                                    method="POST"
                                    class="mt-4"
                                >
                                    @csrf

                                    <input type="hidden"
                                           name="product_id"
                                           value="{{ $product->id }}">

                                    @if ($variation)
                                        <input type="hidden"
                                               name="variation_id"
                                               value="{{ $variation->id }}">
                                    @endif

                                    <div class="mb-4">

                                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                                            Quantity
                                        </label>

                                        <input
                                            type="number"
                                            name="quantity"
                                            value="1"
                                            min="1"
                                            max="9999"
                                            step="1"
                                            required
                                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        >

                                    </div>

                                    <button
                                        type="submit"
                                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-700"
                                    >
                                        <span>🛒</span>
                                        Add to Cart
                                    </button>

                                </form> --}}

                                <a
                                    href="{{ route('frontend.menu.index', ['search' => $product->name]) }}"
                                    class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-700"
                                >
                                    <span>🍽️</span>
                                    View Product & Order
                                </a>

                            </div>

                        </div>

                    @endif

                @endforeach

            </div>

        @else

            <div class="mt-10 rounded-2xl border border-dashed border-slate-200 bg-white p-10 text-center">

                <div class="text-5xl">🍜</div>

                <h3 class="mt-4 font-bold text-slate-800">
                    Delicious Dishes Coming Soon
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Our menu at this branch is being prepared.
                </p>

            </div>

        @endif

    </div>

</section>


{{-- About / Features --}}
<section id="about" class="mx-auto max-w-7xl px-5 py-20 lg:px-8">

    <div class="mx-auto max-w-2xl text-center">

        <p class="text-xs font-bold uppercase tracking-[2px] text-emerald-600">
            Our Experience
        </p>

        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
            More Than Just a Meal
        </h2>

        <p class="mt-4 text-sm leading-7 text-slate-500">
            Enjoy a simple and convenient way to discover dishes and order your favorites.
        </p>

    </div>

    <div class="mt-12 grid gap-6 md:grid-cols-3">

        @foreach([
            [
                'icon' => '🥗',
                'title' => 'Fresh Ingredients',
                'description' => 'Enjoy dishes prepared with attention to quality and freshness.'
            ],
            [
                'icon' => '🍳',
                'title' => 'Made with Care',
                'description' => 'Every meal is prepared to make your dining experience special.'
            ],
            [
                'icon' => '📱',
                'title' => 'Easy Ordering',
                'description' => 'Browse our menu and order conveniently from your device.'
            ],
        ] as $feature)

            <div class="rounded-2xl border border-slate-100 bg-white p-8 text-center shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-4xl">
                    {{ $feature['icon'] }}
                </div>

                <h3 class="mt-5 font-extrabold text-slate-900">
                    {{ $feature['title'] }}
                </h3>

                <p class="mt-3 text-sm leading-6 text-slate-500">
                    {{ $feature['description'] }}
                </p>

            </div>

        @endforeach

    </div>

</section>


{{-- Final Call To Action --}}
<section class="relative overflow-hidden bg-emerald-700 px-5 py-16 sm:py-20">

    <div class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>

    <div class="relative mx-auto max-w-4xl text-center">

        <p class="text-xs font-bold uppercase tracking-[2px] text-emerald-200">
            Your Next Favorite Meal
        </p>

        <h2 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl">
            Ready to Explore {{ $restaurant->name }}?
        </h2>

        <p class="mx-auto mt-4 max-w-xl text-sm leading-7 text-emerald-100">
            Find something delicious for your next meal. Browse our menu and order your favorites today.
        </p>

        <a
            href="{{ route('frontend.menu.index') }}"
            class="mt-8 inline-flex items-center justify-center gap-2 rounded-xl bg-white px-8 py-4 text-sm font-extrabold text-emerald-700 shadow-lg transition hover:-translate-y-0.5 hover:bg-emerald-50"
        >
            Explore Our Menu

            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-5 w-5" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M5 12h14m-7-7l7 7-7 7"/>
            </svg>
        </a>

    </div>

</section>

@endsection
