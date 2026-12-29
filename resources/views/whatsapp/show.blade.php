@extends('layouts.app')

@section('content')
@php
    $bici = trim("{$conversationBike?->marca} {$conversationBike?->nombre}");
    $sueltas = collect($starterTemplates)->reject(fn ($plantilla) => $plantilla['uses_issue_area']);
@endphp

<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <h1 class="app-title break-words">{{ $conversationTitle }}</h1>
        <p class="break-words text-slate-600">
            <a href="tel:+{{ $normalizedPhone }}" class="font-medium text-sky-700 hover:underline">{{ $normalizedPhone }}</a>@if ($bici) · {{ $bici }}@endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('whatsapp.index') }}" class="app-act">Volver a WhatsApp</a>
        @if ($conversationUser)
            <a href="{{ route('users.bikes', $conversationUser) }}" class="app-act">Ver cliente</a>
        @endif
        @if ($conversationAppointment)
            <a href="{{ route('presupuestos.factura', $conversationAppointment->id) }}" class="app-act">Ver presupuesto {{ $conversationAppointment->id }}</a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
    <section class="app-panel min-w-0 overflow-hidden pt-4 lg:col-span-2">
        @include('whatsapp.partials.chat', [
            'telefono' => $normalizedPhone, 'mensajes' => $messages, 'ventana' => $conversationWindow, 'buscado' => $messageSearch, 'leer' => 1,
            'alto' => 'h-[calc(100vh-24rem)] min-h-[320px]', 'paraEmpezar' => 'Envíale un mensaje preparado',
        ])
    </section>

    <div class="min-w-0 space-y-5">
        <form method="GET" action="{{ route('whatsapp.show', ['phone' => $normalizedPhone]) }}" class="app-panel p-4 sm:p-6">
            <label for="buscar-mensaje" class="mb-2 block text-lg font-semibold">Buscar en la conversación</label>
            <div class="app-search-row">
                <input type="search" id="buscar-mensaje" name="q" value="{{ $messageSearch }}" class="app-search-input" placeholder="Una palabra…">
                <button type="submit" class="app-btn app-btn-primary">Buscar</button>
            </div>
            @if ($messageSearch !== '')
                <a href="{{ route('whatsapp.show', ['phone' => $normalizedPhone]) }}" class="mt-2 inline-block text-sm font-semibold text-sky-700 hover:underline">Ver todos los mensajes</a>
            @endif
        </form>

        <section class="app-panel p-4 sm:p-6">
            <h2 class="text-lg font-semibold">Mensajes preparados</h2>
            <p class="mb-3 text-sm text-slate-600">Se pueden enviar aunque hayan pasado más de 24 h. Se mandan al pulsarlos.</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($sueltas as $plantilla)
                    <form method="POST" action="{{ route('whatsapp.template', ['phone' => $normalizedPhone]) }}"
                        onsubmit="return confirm(@js("¿Enviar «{$plantilla['label']}» a {$conversationTitle}?"))">
                        @csrf
                        <input type="hidden" name="template_key" value="{{ $plantilla['key'] }}">
                        <button type="submit" class="app-act">{{ $plantilla['label'] }}</button>
                    </form>
                @endforeach
                @foreach ($porContestar as $pendiente)
                    <form method="POST" action="{{ route('presupuesto.reenviar', ['clienteId' => $conversationUser->id, 'presupuestoId' => $pendiente->id]) }}"
                        onsubmit="return confirm(@js("¿Recordarle el presupuesto {$pendiente->id} a {$conversationTitle}?"))">
                        @csrf
                        <button type="submit" class="app-act">Insistir presupuesto {{ $pendiente->id }}</button>
                    </form>
                @endforeach
            </div>
        </section>

        <details class="app-panel group" @if (old('template_key')) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 text-lg font-semibold sm:px-6">
                Avisar de un problema
                <svg class="h-5 w-5 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8l4 4 4-4"/></svg>
            </summary>
            @include('whatsapp.partials.aviso-problema', ['telefono' => $normalizedPhone, 'cliente' => $conversationUser?->name ?? 'cliente'])
        </details>
    </div>
</div>
@endsection
