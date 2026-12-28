{{-- Página de error sencilla: no usa la base de datos ni la sesión, por si son lo que falla. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #f1f5f9; color: #0f172a; font: 1rem/1.6 system-ui, sans-serif; }
        main { width: min(30rem, 100%); padding: 2rem; border: 1px solid #cbd5e1; border-radius: .85rem; background: #fff; }
        h1 { margin: 0 0 .5rem; font-size: 1.4rem; }
        p { margin: 0 0 1.5rem; color: #475569; }
        a { display: inline-block; margin: 0 .5rem .5rem 0; padding: .6rem 1rem; border-radius: .5rem; background: #0369a1; color: #fff; font-weight: 600; text-decoration: none; }
        a.otra { background: #e2e8f0; color: #0f172a; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $titulo }}</h1>
        <p>{{ $texto }}</p>
        <a href="{{ url('/') }}">Ir al inicio</a>
        <a href="javascript:history.back()" class="otra">Volver atrás</a>
    </main>
</body>
</html>
