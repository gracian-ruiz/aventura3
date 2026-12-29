{{-- Bicis terminadas cuyo aviso por WhatsApp no ha llegado al cliente. Recibe $sinAvisar. --}}
<section class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">
    <h2 class="font-semibold">{{ $sinAvisar->count() === 1 ? 'A este cliente no le ha llegado el WhatsApp' : 'A estos clientes no les ha llegado el WhatsApp' }} de que su bici está lista. Hay que llamar:</h2>
    <ul class="mt-2 divide-y divide-red-200">
        @foreach ($sinAvisar as $orden)
            @php $cliente = $orden->bike?->user; @endphp
            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2">
                <span class="min-w-0 break-words">
                    <strong>{{ $cliente?->name ?? 'Sin cliente' }}</strong> · {{ trim("{$orden->bike?->marca} {$orden->bike?->nombre}") ?: 'Sin bicicleta' }}
                    @if (filled($cliente?->telefono)) · <a href="tel:{{ preg_replace('/[^+\d]/', '', $cliente->telefono) }}" class="font-semibold underline">{{ $cliente->telefono }}</a>@endif
                </span>
                <form action="{{ route('appointments.avisado', $orden) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="app-act">Ya está avisado</button>
                </form>
            </li>
        @endforeach
    </ul>
</section>
