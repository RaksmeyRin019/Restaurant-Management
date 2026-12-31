<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') | Restaurant Admin</title>

    @vite([
        'resources/css/backend.css',
        'resources/js/backend.js'
    ])

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    >

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">

    @include('components.global-feedback')

    {{-- Shared Alpine State --}}
    <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-slate-50">

        {{-- Sidebar --}}
        @include('layouts.backend.sidebar')

        {{-- Mobile Overlay --}}
        <div
            x-cloak
            x-show="sidebarOpen"
            @click="sidebarOpen = false"
            x-transition.opacity
            class="fixed inset-0 z-40 bg-black/40 lg:hidden"
        ></div>

        {{-- Main Content --}}
        <div class="min-h-screen lg:pl-64">

            {{-- Topbar --}}
            @include('layouts.backend.topbar')

            <main class="p-4 sm:p-6">
                @yield('content')
            </main>

        </div>
    </div>

</body>
</html>