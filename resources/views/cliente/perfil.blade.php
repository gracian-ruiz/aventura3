@extends('layouts.app-cliente')

@section('content')
    <h1 class="app-title mb-4">Mis bicicletas</h1>

    @if ($bikes->isEmpty())
        <p class="app-panel p-5 text-slate-600">Todavía no tienes bicicletas registradas. Cuando traigas una al taller aparecerá aquí.</p>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($bikes as $bike)
            @php
                $cita = $bike->cita;
                $dia = fn ($fecha) => \Carbon\Carbon::parse($fecha)->locale('es')->translatedFormat('l j \d\e F');
                $fechaCita = $cita?->calendario;
                $fechaEstimada = $cita?->fecha_asignada ?: $cita?->calendario;
                // Una reparación terminada hace tiempo ya está recogida: no se anuncia como lista
                $listaParaRecoger = $cita?->estado === 'completada' && $cita->updated_at?->gt(now()->subDays(15));
                $tono = match (true) {
                    $listaParaRecoger => 'border-green-300 bg-green-50 text-green-900',
                    $cita?->estado === 'presupuesto' && $cita->componentes_count > 0 => 'border-amber-300 bg-amber-50 text-amber-900',
                    default => 'border-slate-200 bg-slate-50 text-slate-800',
                };
            @endphp
            <article class="app-panel flex flex-col p-5">
                <h2 class="text-lg font-semibold break-words">{{ trim($bike->marca . ' ' . $bike->nombre) }}</h2>
                <p class="text-sm text-slate-600">{{ collect([$bike->color, $bike->anio_modelo, $bike->kilometros ? number_format($bike->kilometros, 0, ',', '.') . ' km' : null])->filter()->implode(' · ') }}</p>

                <div class="my-4 rounded-lg border p-4 {{ $tono }}">
                    @if (!$cita)
                        <p>Sin citas todavía.</p>
                    @elseif ($cita->estado === 'presupuesto' && $cita->componentes_count > 0)
                        <p class="font-semibold">Tu presupuesto está listo</p>
                        <p>Míralo y dinos si lo aceptas.</p>
                        <a href="{{ route('cliente.presupuesto', $cita->id) }}" class="app-act app-act-primary mt-3">Ver presupuesto</a>
                    @elseif ($cita->estado === 'presupuesto')
                        <p class="font-semibold">Pendiente de revisión en el taller</p>
                        <p>{{ $fechaCita ? 'Tráela el ' . $dia($fechaCita) . '.' : 'Te confirmaremos el día.' }}</p>
                    @elseif ($cita->estado === 'pendiente')
                        <p class="font-semibold">Presupuesto aceptado, en cola para reparar</p>
                        <p>{{ $fechaEstimada ? 'Fecha prevista: ' . $dia($fechaEstimada) . '.' : 'El taller todavía no ha puesto fecha.' }}</p>
                        <a href="{{ route('cliente.reparacion_completa', $cita->id) }}" class="app-act mt-3">Ver reparación</a>
                    @elseif ($cita->estado === 'completada')
                        @if ($listaParaRecoger)
                            <p class="font-semibold">Reparación terminada: ya puedes recogerla</p>
                            <p>Pásate en nuestro horario habitual.</p>
                        @else
                            <p>Última reparación: {{ $cita->updated_at?->format('d/m/Y') ?? 'sin fecha' }}</p>
                        @endif
                        <a href="{{ route('cliente.reparacion_completa', $cita->id) }}" class="app-act mt-3">Ver reparación</a>
                    @else
                        <p class="font-semibold">La estamos reparando</p>
                        <p>{{ $fechaEstimada ? 'Fecha prevista: ' . $dia($fechaEstimada) . '.' : 'Te avisaremos cuando esté lista.' }}</p>
                        <a href="{{ route('cliente.reparacion_completa', $cita->id) }}" class="app-act mt-3">Ver cómo va</a>
                    @endif

                    @if ($cita?->descripcion_cliente && $cita->estado !== 'completada')
                        <p class="mt-3 text-sm break-words">Nos dijiste: {{ Str::limit($cita->descripcion_cliente, 120) }}</p>
                    @endif
                </div>

                <div class="mt-auto flex flex-wrap gap-2">
                    <a href="{{ route('cliente.cita', $bike->id) }}" class="app-act app-act-primary">Pedir cita</a>
                    <a href="{{ route('cliente.historial', $bike->id) }}" class="app-act">Historial</a>
                    <a href="{{ route('cliente.revisiones', $bike->id) }}" class="app-act">Revisiones</a>
                </div>
            </article>
        @endforeach
    </div>
@endsection
