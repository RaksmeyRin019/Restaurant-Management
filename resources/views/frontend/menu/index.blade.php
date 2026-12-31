@extends('layouts.frontend.app')

@section('title', 'Our Menu')

@section('content')
<section class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
    <div class="mx-auto max-w-7xl">

        {{-- Header --}}
        <div class="text-center">
            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-4 py-2 text-xs font-bold uppercase tracking-wider text-emerald-700">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Discover Our Food
            </span>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                Our Menu
            </h1>

            <p class="mx-auto mt-4 max-w-xl text-sm leading-6 text-slate-500 sm:text-base">
                Explore our selection of freshly prepared meals and drinks.
                Choose your favorites and enjoy every bite.
            </p>

            <a href="{{ route('frontend.cart.index') }}"
               class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/>
                    <circle cx="10" cy="21" r="1"/>
                    <circle cx="19" cy="21" r="1"/>
                </svg>
                View My Cart
            </a>
        </div>

        {{-- QR Table Ordering --}}
        @if($isQrOrdering && $qrTable && $qrSession)
            <div class="mx-auto mt-8 max-w-4xl overflow-hidden rounded-3xl border border-emerald-200 bg-white shadow-sm">

                <div class="bg-gradient-to-r from-emerald-700 to-emerald-600 px-5 py-6 text-white sm:px-7">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-bold uppercase tracking-wider">
                                <span class="h-2 w-2 rounded-full bg-green-300"></span>
                                Dine-in Ordering Active
                            </span>

                            <h2 class="mt-3 text-2xl font-extrabold">
                                {{ $qrTable->name ?: 'Table ' . $qrTable->table_number }}
                            </h2>

                            <p class="mt-1 text-sm text-emerald-50">
                                Your order will be prepared for your table.
                            </p>
                        </div>

                        <div class="rounded-2xl bg-white/10 px-5 py-4 sm:min-w-36">
                            <p class="text-xs font-medium text-emerald-100">
                                Table Number
                            </p>
                            <p class="mt-1 text-3xl font-extrabold">
                                {{ $qrTable->table_number }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="p-5">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                            Branch
                        </p>
                        <p class="mt-2 font-bold text-slate-800">
                            {{ $qrTable->branch?->name ?? 'N/A' }}
                        </p>
                    </div>

                    <div class="p-5">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                            Table
                        </p>
                        <p class="mt-2 font-bold text-slate-800">
                            {{ $qrTable->table_number }}
                        </p>
                    </div>

                    <div class="p-5">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                            Session
                        </p>
                        <p class="mt-2 font-bold text-slate-800">
                            {{ $qrSession->session_number }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-emerald-100 bg-emerald-50 px-5 py-3">
                    <p class="text-sm font-medium text-emerald-800">
                        <span class="mr-1">✓</span>
                        You are ordering for this table. Please add your items to the cart and proceed to checkout.
                    </p>
                </div>
            </div>
        @endif

        {{-- Branch Selector --}}
        @if(!$isQrOrdering && $branches->isNotEmpty())
            <div class="mx-auto mt-8 max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <label for="branch_id" class="mb-2 block text-sm font-bold text-slate-800">
                    Select Your Branch
                </label>

                <form action="{{ route('frontend.branch.select') }}" method="POST">
                    @csrf

                    <select id="branch_id"
                            name="branch_id"
                            onchange="this.form.submit()"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                    @selected($selectedBranch?->id === $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        @elseif($isQrOrdering && $selectedBranch)
            <div class="mt-6 text-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ $selectedBranch->name }}
                </span>
            </div>
        @endif

        {{-- Search --}}
        <form action="{{ route('frontend.menu.index') }}"
              method="GET"
              class="mx-auto mt-9 max-w-2xl">

            @if($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory->id }}">
            @endif

            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
                <div class="flex min-w-0 flex-1 items-center gap-3 px-2">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-5 w-5 shrink-0 text-slate-400"
                         fill="none" viewBox="0 0 24 24"
                         stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-4-4"/>
                    </svg>

                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Search food and drinks..."
                           class="w-full border-0 bg-transparent text-sm text-slate-700 outline-none ring-0 placeholder:text-slate-400 focus:ring-0">
                </div>

                <button type="submit"
                        class="rounded-xl bg-emerald-600 px-7 py-3 text-sm font-bold text-white transition hover:bg-emerald-700">
                    Search
                </button>
            </div>
        </form>

        {{-- Categories --}}
        <div class="mt-10">
            <div class="mb-4 text-center">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                    Browse Categories
                </h2>
            </div>

            <div class="flex flex-wrap justify-center gap-2.5">
                <a href="{{ route('frontend.menu.index', array_filter([
                    'search' => $search ?: null,
                ])) }}"
                   class="rounded-full border px-5 py-2.5 text-sm font-semibold transition
                   {{ !$selectedCategory
                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm'
                        : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-500 hover:text-emerald-700' }}">
                    All Items
                </a>

                @foreach($categories as $category)
                    <a href="{{ route('frontend.menu.index', array_filter([
                        'category' => $category->id,
                        'search' => $search ?: null,
                    ])) }}"
                       class="rounded-full border px-5 py-2.5 text-sm font-semibold transition
                       {{ $selectedCategory?->id === $category->id
                            ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-500 hover:text-emerald-700' }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Messages --}}
        @if(session('success'))
            <div class="mt-8 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mt-8 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mt-8 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-bold">Please check your order details:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Product Results --}}
        @if(!$selectedBranch)

            <div class="mt-12 rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-20 text-center">
                <div class="text-5xl">🏪</div>
                <h2 class="mt-5 text-xl font-bold text-slate-800">No Branch Available</h2>
                <p class="mt-2 text-sm text-slate-500">Please check back later.</p>
            </div>

        @elseif($products->isEmpty())

            <div class="mt-12 rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-20 text-center">
                <div class="text-5xl">🍽️</div>
                <h2 class="mt-5 text-xl font-bold text-slate-800">No Products Found</h2>
                <p class="mt-2 text-sm text-slate-500">
                    Try another search keyword or category.
                </p>

                <a href="{{ route('frontend.menu.index') }}"
                   class="mt-6 inline-flex rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-emerald-700">
                    View All Items
                </a>
            </div>

        @else

            <div class="mt-12">
                <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                            Explore Our Selection
                        </p>
                        <h2 class="mt-1 text-2xl font-extrabold text-slate-900">
                            {{ $selectedCategory?->name ?? 'All Items' }}
                        </h2>
                    </div>

                    <span class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-500 shadow-sm">
                        {{ $products->total() }} Products
                    </span>
                </div>

                <div class="grid grid-cols-1 items-start gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                    @foreach($products as $branchProduct)
                        @php
                            $product = $branchProduct->product;
                            $variation = $branchProduct->variation;

                            $productAddOns = $product
                                ? $product->addOns()
                                    ->where('add_ons.status', 'active')
                                    ->get()
                                : collect();
                        @endphp

                        @if($product)
                            <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">

                                {{-- Image --}}
                                <div class="relative h-52 overflow-hidden bg-slate-100">
                                    @if($product->image)
                                        <img src="{{ asset('storage/' . $product->image) }}"
                                             alt="{{ $product->name }}"
                                             loading="lazy"
                                             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                    @else
                                        <div class="flex h-full items-center justify-center text-6xl">
                                            🍽️
                                        </div>
                                    @endif

                                    <span class="absolute right-3 top-3 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-emerald-700 shadow-sm">
                                        Available
                                    </span>
                                </div>

                                {{-- Details --}}
                                <div class="flex flex-1 flex-col p-5">
                                    @if($product->category)
                                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                                            {{ $product->category->name }}
                                        </p>
                                    @endif

                                    <h3 class="mt-2 text-lg font-bold text-slate-900">
                                        {{ $product->name }}
                                    </h3>

                                    @if($variation)
                                        <span class="mt-1 inline-flex w-fit rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                            {{ $variation->name }}
                                        </span>
                                    @endif

                                    <p class="mt-3 min-h-10 text-sm leading-5 text-slate-500">
                                        {{ $product->description ?: 'Freshly prepared with quality ingredients.' }}
                                    </p>

                                    {{-- Price --}}
                                    <div class="mt-5 border-t border-slate-100 pt-4">
                                        <p class="text-xs font-medium text-slate-400">Price</p>
                                        <p class="mt-1 text-2xl font-extrabold text-emerald-600">
                                            {{ $restaurant->default_currency }}
                                            {{ number_format((float) $branchProduct->selling_price, 2) }}
                                        </p>
                                    </div>

                                    {{-- Add to Cart --}}
                                    <form action="{{ route('frontend.cart.store') }}"
                                          method="POST"
                                          class="mt-5">
                                        @csrf

                                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                                        @if($variation)
                                            <input type="hidden" name="variation_id" value="{{ $variation->id }}">
                                        @endif

                                        {{-- Add-ons --}}
                                        @if($productAddOns->isNotEmpty())
                                            <details class="mb-5 overflow-hidden rounded-xl border border-slate-200">
                                                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-800 transition hover:bg-emerald-50">
                                                    <span>
                                                        Customize Your Order
                                                        <span class="ml-1 text-xs font-normal text-slate-500">
                                                            ({{ $productAddOns->count() }} options)
                                                        </span>
                                                    </span>

                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                         class="h-4 w-4 shrink-0 text-slate-500"
                                                         fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="m19 9-7 7-7-7"/>
                                                    </svg>
                                                </summary>

                                                <div class="space-y-3 p-3">
                                                    @foreach($productAddOns as $index => $addOn)
                                                        @php
                                                            $isRequired = (bool) $addOn->pivot->is_required;
                                                        @endphp

                                                        <div class="rounded-xl bg-slate-50 p-3">
                                                            <div class="flex items-center justify-between gap-3">
                                                                <div class="min-w-0">
                                                                    <p class="text-sm font-semibold text-slate-800">
                                                                        {{ $addOn->name }}
                                                                    </p>
                                                                    <p class="mt-1 text-xs text-slate-500">
                                                                        + {{ $restaurant->default_currency }}
                                                                        {{ number_format((float) $addOn->price, 2) }}
                                                                    </p>
                                                                </div>

                                                                @if($isRequired)
                                                                    <span class="shrink-0 rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-600">
                                                                        Required
                                                                    </span>
                                                                @else
                                                                    <label class="flex shrink-0 cursor-pointer items-center gap-2">
                                                                        <input type="checkbox"
                                                                               name="add_ons[{{ $index }}][add_on_id]"
                                                                               value="{{ $addOn->id }}"
                                                                               onchange="this.closest('.rounded-xl').querySelector('.addon-quantity').disabled = !this.checked"
                                                                               class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">

                                                                        <span class="text-xs font-semibold text-slate-600">
                                                                            Add
                                                                        </span>
                                                                    </label>
                                                                @endif
                                                            </div>

                                                            @if($isRequired)
                                                                <input type="hidden"
                                                                       name="add_ons[{{ $index }}][add_on_id]"
                                                                       value="{{ $addOn->id }}">

                                                                <input type="hidden"
                                                                       name="add_ons[{{ $index }}][quantity]"
                                                                       value="1">
                                                            @else
                                                                <div class="mt-3">
                                                                    <label class="mb-1 block text-xs font-medium text-slate-500">
                                                                        Quantity
                                                                    </label>

                                                                    <input type="number"
                                                                           name="add_ons[{{ $index }}][quantity]"
                                                                           value="1"
                                                                           min="1"
                                                                           max="99"
                                                                           step="1"
                                                                           disabled
                                                                           class="addon-quantity w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm disabled:bg-slate-100">
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif

                                        {{-- Product Quantity --}}
                                        <div class="mb-4">
                                            <label class="mb-2 block text-sm font-bold text-slate-700">
                                                Quantity
                                            </label>

                                            <input type="number"
                                                   name="quantity"
                                                   value="1"
                                                   min="1"
                                                   max="9999"
                                                   step="1"
                                                   required
                                                   class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        </div>

                                        <button type="submit"
                                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-700 active:scale-[0.98]">
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                 class="h-5 w-5"
                                                 fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/>
                                                <circle cx="10" cy="21" r="1"/>
                                                <circle cx="19" cy="21" r="1"/>
                                            </svg>
                                            Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endif
                    @endforeach

                </div>

                {{-- Pagination --}}
                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
