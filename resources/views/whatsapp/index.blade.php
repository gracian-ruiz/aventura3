@extends('layouts.app')

@section('content')
<div class="w-full py-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">WhatsApp</h1>
            <p class="text-sm text-gray-600">Conversaciones recientes con clientes y mecánica de respuesta rápida.</p>
        </div>

        <form method="GET" class="w-full sm:w-96">
            <input type="search" name="search" aria-label="Buscar" value="{{ $search }}" placeholder="Buscar por teléfono, nombre o mensaje"
                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500">
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 font-semibold text-gray-800">Conversaciones</div>
            <div class="divide-y divide-gray-100 max-h-[70vh] overflow-y-auto">
                @forelse($conversations as $conversation)
                    @php($phone = $conversation['phone'] ?? '')
                    @php($displayName = $conversation['display_name'] ?? ($conversation['user']->name ?? ''))
                    <a href="{{ route('whatsapp.show', ['phone' => $phone]) }}" class="block px-4 py-4 hover:bg-green-50 transition-colors {{ !empty($conversation['has_unread']) ? 'bg-emerald-50/60' : '' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-gray-900">
                                    {{ $displayName !== '' ? $displayName : $phone }}
                                </div>
                                <div class="mt-1 text-sm text-gray-500">{{ $phone }}</div>
                                @if(!empty($conversation['bike']))
                                    @php($bikeLabel = trim((string) ($conversation['bike']->marca ?? '') . ' ' . (string) ($conversation['bike']->nombre ?? '')))
                                    <div class="mt-1 flex items-center gap-1 text-[11px] text-gray-500">
                                        @if($displayName !== '')
                                            <span class="text-gray-400">•</span>
                                        @endif
                                        <span class="truncate">{{ $bikeLabel !== '' ? $bikeLabel : 'Sin bicicleta' }}</span>
                                    </div>
                                @endif
                            </div>
                            @if(!empty($conversation['unread_count']))
                                <span class="text-xs rounded-full bg-emerald-600 text-white px-2 py-1 whitespace-nowrap">
                                    {{ $conversation['unread_count'] }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-2 text-sm text-gray-600 line-clamp-2">
                            {{ $conversation['last_message']->body ?? 'Sin contenido' }}
                        </p>
                        @if($conversation['delivery_failed'])
                            <p class="mt-1 text-sm font-semibold text-red-700">No se pudo entregar</p>
                        @endif
                        <p class="mt-2 text-xs text-gray-500">
                            {{ optional($conversation['last_message']->received_at ?? $conversation['last_message']->sent_at)->format('d/m/Y H:i') }}
                        </p>
                    </a>
                @empty
                    <div class="p-6 text-sm text-gray-500">Todavía no hay conversaciones registradas.</div>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 p-6 flex items-center justify-center min-h-[50vh]">
            <div class="text-center max-w-md">
                <div class="text-5xl mb-4">💬</div>
                <h2 class="text-xl font-semibold text-gray-900 mb-2">Abre una conversación</h2>
                <p class="text-sm text-gray-600">Selecciona un cliente para ver el hilo completo y responder desde el panel.</p>
            </div>
        </div>
    </div>
</div>
@endsection