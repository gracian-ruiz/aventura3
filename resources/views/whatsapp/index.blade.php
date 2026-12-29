@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-cabecera titulo="WhatsApp" :buscar="route('whatsapp.index')" :lista="$conversations" :nombres="['conversación', 'conversaciones']" ayuda="Buscar por cliente, teléfono o mensaje…" />

    <div class="app-list-wrap">
        <table class="app-list">
            <thead>
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col">Bicicleta</th>
                    <th scope="col">Último mensaje</th>
                    <th scope="col">Fecha</th>
                    <th scope="col" class="app-list-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($conversations as $chat)
                    @php $ultimo = $chat['last_message']; @endphp
                    <tr @class(['app-row-success' => $chat['has_unread']])>
                        <td data-label="Cliente">
                            <span class="app-list-main">{{ $chat['display_name'] ?: 'Sin nombre' }}</span>
                            <span class="app-list-sub">{{ $chat['phone'] }}</span>
                        </td>
                        <td data-label="Bicicleta">{{ trim("{$chat['bike']?->marca} {$chat['bike']?->nombre}") ?: '—' }}</td>
                        <td data-label="Último mensaje">
                            <span class="app-list-text line-clamp-2">{{ $ultimo->direction === 'outbound' ? 'Taller: ' : '' }}{{ $ultimo->resumen() }}</span>
                            @if ($chat['delivery_failed'])
                                <span class="app-list-issue">No se pudo entregar</span>
                            @endif
                        </td>
                        <td data-label="Fecha" class="whitespace-nowrap">{{ ($ultimo->received_at ?? $ultimo->sent_at)?->format('d/m/Y H:i') }}</td>
                        <td data-label="Acciones" class="app-list-actions">
                            <div class="app-acts">
                                @if ($chat['has_unread'])
                                    <span class="app-status app-status-success">{{ $chat['unread_count'] }} sin leer</span>
                                @endif
                                <a href="{{ route('whatsapp.show', ['phone' => $chat['phone']]) }}" class="app-act app-act-primary">Abrir</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="app-list-empty">{{ $search !== '' ? 'No hay conversaciones que coincidan.' : 'Todavía no hay conversaciones.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $conversations->links() }}</div>
</div>
@endsection
