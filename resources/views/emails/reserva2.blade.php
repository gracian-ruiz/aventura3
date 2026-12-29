<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reserva de bicicletas</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; line-height: 1.5; color: #222; background: #f8f9fa; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #fff; border: 1px solid #e1e1e1; border-radius: 8px; padding: 20px;">
        <h2 style="margin-top: 0;">Hola {{ $usuario->nombre }}:</h2>
        <p>Hemos recibido tu reserva (n.º {{ $alquiler->id }}). Esto es lo que nos has pedido:</p>

        <ul>
            @foreach ($bicicletas as $bici)
                <li style="margin-bottom: 6px;">
                    <strong>{{ $bici['cantidad'] }} × {{ $bici['tipo_bonito'] }}</strong>, talla {{ $bici['talla'] === 'XSS' ? 'de niño' : $bici['talla'] }},
                    del {{ \Carbon\Carbon::parse($bici['fecha_inicio'])->format('d/m/Y') }}
                    al {{ \Carbon\Carbon::parse($bici['fecha_fin'])->format('d/m/Y') }}
                </li>
            @endforeach
        </ul>

        @if ($alquiler->fallo)
            <p style="background: #fff8e1; border: 1px solid #ffe082; border-radius: 6px; padding: 12px;">
                Alguna de estas bicicletas te la tenemos que confirmar. Nos pondremos en contacto contigo lo antes posible.
            </p>
        @endif

        <h3 style="margin-bottom: 4px;">Tus datos</h3>
        <p style="margin-top: 0;">
            Teléfono: {{ $usuario->telefono }}<br>
            Correo: {{ $usuario->email }}<br>
            DNI: {{ $usuario->dni }}
            @if ($usuario->direccion)<br>Dirección: {{ $usuario->direccion }}@endif
        </p>

        @if (filled($observaciones))
            <h3 style="margin-bottom: 4px;">Observaciones</h3>
            <p style="margin-top: 0;">{!! nl2br(e($observaciones)) !!}</p>
        @endif

        <p>¿Alguna duda o quieres cambiar algo? Llámanos al <a href="tel:+34950013448">950 01 34 48</a>.</p>
        <p style="color: #666;">Gracias por confiar en <strong>Aventura Bike</strong>.</p>
    </div>
</body>
</html>
