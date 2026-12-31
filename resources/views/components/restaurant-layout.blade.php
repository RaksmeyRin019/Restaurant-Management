
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Restaurant Management' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#f7f8fa] font-sans antialiased text-slate-800">

<div x-data="{ sidebarOpen: false }" class="min-h-screen">

    {{-- Mobile Overlay --}}
    <div
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"
        style="display: none;"
    ></div>

    {{-- Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
    >

        {{-- Logo --}}
        <div class="flex h-20 items-center justify-between border-b border-slate-100 px-6">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold text-white">
                    R
                </div>

                <div>
                    <p class="text-base font-bold tracking-tight text-slate-900">
                        Restaurant
                    </p>
                    <p class="text-[11px] font-medium uppercase tracking-widest text-slate-400">
                        Management System
                    </p>
                </div>
            </a>

            <button
                @click="sidebarOpen = false"
                class="text-slate-400 hover:text-slate-700 lg:hidden"
            >
                ✕
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-7">

            <div>
                <p class="mb-3 px-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">
                    Workspace
                </p>

                <a
                    href="{{ route('dashboard') }}"
                    class="mb-1 flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition
                    {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H8v6H4a1 1 0 0 1-1-1z"/>
                    </svg>
                    Dashboard
                </a>

                <a
                    href="{{ route('restaurant-tables.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition
                    {{ request()->routeIs('restaurant-tables.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="16" rx="2" stroke-width="1.8"/>
                        <path stroke-linecap="round" stroke-width="1.8" d="M8 8h8M8 12h8M8 16h4"/>
                    </svg>
                    Restaurant Tables
                </a>
            </div>

            <div>
                <p class="mb-3 px-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">
                    Restaurant Operations
                </p>

                <div class="space-y-1">
                    @foreach(['Orders', 'Products', 'Inventory', 'Purchases', 'Suppliers', 'Recipes', 'Kitchen'] as $module)
                        <div class="flex items-center justify-between rounded-xl px-3 py-3 text-sm text-slate-400">
                            <span class="flex items-center gap-3">
                                <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                                {{ $module }}
                            </span>
                            <span class="text-[10px]">Soon</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="mb-3 px-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">
                    Management
                </p>

                @foreach(['Branches', 'Staff', 'Reports', 'Settings'] as $module)
                    <div class="flex items-center justify-between rounded-xl px-3 py-3 text-sm text-slate-400">
                        <span>{{ $module }}</span>
                        <span class="text-[10px]">Soon</span>
                    </div>
                @endforeach
            </div>

        </nav>

        {{-- Sidebar Footer --}}
        <div class="border-t border-slate-100 p-4">
            <div class="rounded-xl bg-slate-50 p-3">
                <p class="text-xs font-semibold text-slate-700">Restaurant Management</p>
                <p class="mt-1 text-xs text-slate-400">Version 1.0</p>
            </div>
        </div>

    </aside>

    {{-- Main Area --}}
    <div class="min-h-screen lg:pl-64">

        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200 bg-white/95 px-5 backdrop-blur sm:px-8">

            <div class="flex items-center gap-4">

                <button
                    @click="sidebarOpen = true"
                    class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                >
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div>
                    <p class="text-sm font-semibold text-slate-900">
                        Restaurant Workspace
                    </p>
                    <p class="hidden text-xs text-slate-400 sm:block">
                        Manage your restaurant operations
                    </p>
                </div>
            </div>

            {{-- User Menu --}}
            <div class="flex items-center gap-4">

                <div class="hidden text-right sm:block">
                    <p class="text-sm font-semibold text-slate-800">
                        {{ auth()->user()->name }}
                    </p>
                    <p class="text-xs text-slate-400">
                        {{ auth()->user()->getRoleNames()->first() ?? 'User' }}
                    </p>
                </div>

                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-700">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="hidden text-sm font-medium text-slate-500 transition hover:text-rose-600 sm:block"
                    >
                        Logout
                    </button>
                </form>

            </div>

        </header>

        {{-- Page Content --}}
        <main>
            {{ $slot }}
        </main>

    </div>

</div>

</body>
</html>
