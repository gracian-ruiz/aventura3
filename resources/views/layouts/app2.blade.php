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
    <!-- Bootstrap 5 JS -->
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.instalable')
    @stack('head')
</head>
<body class="font-sans antialiased">

    <div class="min-h-screen flex flex-col">
        @include('layouts.navigation2')

        <!-- Page Heading -->
        @if (isset($header))
            <header class="bg-white shadow">
                <div class="w-full py-6 px-3 sm:px-4">
                    {{ $header }}
                </div>
            </header>
        @endif

        <!-- Page Content -->
        <main class="flex-grow w-full app-content">
            <div class="w-full text-[15px] sm:text-base leading-relaxed">
                @include('partials.avisos')
                @yield('content')
    {{ $slot ?? '' }}
            </div>
        </main>        
    </div>
    @yield('scripts')
</body>
</html>
