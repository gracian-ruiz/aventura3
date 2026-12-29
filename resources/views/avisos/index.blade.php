@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera titulo="Historial de Avisos Enviados" :buscar="route('avisos.index')" :lista="$avisos" :nombres="['aviso', 'avisos']"
        ayuda="Buscar por usuario, teléfono, bicicleta o componente…">
        <x-slot:acciones>
            <a href="{{ route('enviar.recordatorios') }}" data-envio class="app-btn app-btn-success">📩 Enviar Mensajes</a>
        </x-slot:acciones>
    </x-cabecera>

    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Componente</th>
                    <th scope="col" class="whitespace-nowrap">Enviado</th>
                    <th scope="col">Mensaje</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($avisos as $aviso)
                    <tr>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $aviso->user->name ?? '—' }}</span>
                            <span class="app-list-sub">{{ $aviso->telefono }}</span>
                        </td>
                        <td data-label="Bicicleta">
                            {{ $aviso->bike->nombre ?? '—' }}
                        </td>
                        <td data-label="Componente">
                            {{ $aviso->componente->nombre ?? '—' }}
                        </td>
                        <td data-label="Enviado" class="whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($aviso->enviado_en)->format('d/m/Y H:i') }}
                        </td>
                        <td data-label="Mensaje">
                            <span class="app-list-text">{{ $aviso->mensaje }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="app-list-empty">No hay mensajes enviados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-4">
        {{ $avisos->appends(['search' => request('search')])->links() }}
    </div>
</div>
@endsection
