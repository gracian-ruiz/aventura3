{{-- Páginas que abre el cliente desde un enlace, sin entrar en la aplicación --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titulo') · Aventura Bike</title>
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-2xl flex-col justify-center px-4 py-6 sm:py-10">
        <div class="app-panel p-5 text-base leading-relaxed sm:p-8">
            <img src="{{ asset('images/logo_taller_1.png') }}" alt="Aventura Bike" width="72" height="72" class="mb-4 h-[72px] w-[72px]">
            @yield('content')
        </div>
    </main>
</body>
</html>
