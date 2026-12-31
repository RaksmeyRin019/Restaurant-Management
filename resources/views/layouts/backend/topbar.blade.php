<header class="sticky top-0 z-30 flex h-[72px] items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">

    {{-- Left Side --}}
    <div class="flex items-center gap-4">

        {{-- Mobile Sidebar Button --}}
        <button
            type="button"
            @click="sidebarOpen = true"
            class="rounded-lg p-2 text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 lg:hidden"
            aria-label="Open sidebar"
        >
            <i class="fas fa-bars text-xl"></i>
        </button>

        {{-- Page Title --}}
        <div>
            <h2 class="text-lg font-bold text-slate-800">
                @yield('page-title', trim($__env->yieldContent('title', 'Dashboard')))
            </h2>

            <p class="hidden text-xs text-slate-400 sm:block">
                Restaurant Management System
            </p>
        </div>
    </div>

    {{-- Right Side --}}
    <div class="flex items-center gap-3">

        {{-- Current Date --}}
        <div class="hidden text-right md:block">
            <p class="text-xs font-semibold text-slate-700">
                {{ now()->timezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('d M Y') }}
            </p>

            <p class="text-xs text-slate-400">
                {{ now()->timezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('l') }}
            </p>
        </div>

        {{-- User Dropdown --}}
        <div class="relative" x-data="{ userMenuOpen: false }">

            <button
                type="button"
                @click="userMenuOpen = !userMenuOpen"
                @click.outside="userMenuOpen = false"
                class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-slate-50"
            >
                {{-- Avatar --}}
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <span class="text-sm font-bold">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </span>
                </div>

                {{-- User Information --}}
                <div class="hidden text-left sm:block">
                    <p class="text-sm font-semibold text-slate-800">
                        {{ auth()->user()->name ?? 'User' }}
                    </p>

                    <p class="text-xs text-slate-400">
                        {{ auth()->user()?->getRoleNames()->first() ?? 'User' }}
                    </p>
                </div>

                <i class="fas fa-chevron-down text-xs text-slate-400"></i>
            </button>

            {{-- Dropdown Menu --}}
            <div
                x-cloak
                x-show="userMenuOpen"
                @click.outside="userMenuOpen = false"
                x-transition
                class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-xl"
            >

                {{-- User Details --}}
                <div class="border-b border-slate-100 px-4 py-3">
                    <p class="text-sm font-semibold text-slate-800">
                        {{ auth()->user()->name ?? 'User' }}
                    </p>

                    <p class="mt-1 truncate text-xs text-slate-400">
                        {{ auth()->user()->email ?? '' }}
                    </p>
                </div>

                {{-- Logout --}}
                <div class="p-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            type="submit"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50"
                        >
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>

            </div>
        </div>

    </div>
</header>