@php
    $currentRestaurant = request()->attributes->get('currentRestaurant');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta
        name="description"
        content="@yield('meta_description', 'Explore the menu and order delicious food from ' . ($currentRestaurant?->name ?? 'our restaurant') . '.')"
    >

    <title>
        @yield('title', $currentRestaurant?->name ?? 'Restaurant')
        | {{ $currentRestaurant?->name ?? 'Restaurant' }}
    </title>

    @vite([
        'resources/css/frontend.css',
        'resources/js/frontend.js'
    ])
</head>

<body class="min-h-screen bg-white text-slate-800 antialiased">

    @include('components.global-feedback')

    @include('layouts.frontend.navigation')

    <main>
        @yield('content')
    </main>

    @include('layouts.frontend.footer')

</body>
</html>
