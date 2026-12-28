<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased m-0 p-0">

    <div class="min-h-screen d-flex flex-column">
        {{-- @include('layouts.navigation2') --}}

        <!-- Page Heading -->
        @if (isset($header))
            <header class="bg-white shadow w-100 py-4 px-5">
                {{ $header }}
            </header>
        @endif

        <!-- Page Content -->
        <main class="flex-grow w-100 app-content">
            <div class="w-100">
                @yield('content')
    {{ $slot ?? '' }}
            </div>
        </main>

    </div>

    @yield('scripts')
</body>
</html>
