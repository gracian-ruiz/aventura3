{{-- Calendario común. Recibe $titulo, $eventos y, si los títulos llevan formato, $tituloHtml = true. --}}
@push('head')
    <script defer src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
@endpush

<h1 class="app-title mb-4">{{ $titulo }}</h1>
<div class="app-calendar-shell">
    <div id="calendar" class="app-calendar"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const conFormato = @json($tituloHtml ?? false);
    const claros = ['#facc15', '#FFD700', '#F6C90E', '#FFA552', '#E0E0E0', '#fcd34d', '#93c5fd', '#fca5a5', '#4ade80', '#e5e7eb', '#ffffff'];

    const calendario = new FullCalendar.Calendar(document.getElementById('calendar'), {
        // En el móvil no caben los nombres en las casillas del mes: se abre como lista
        initialView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
        locale: 'es',
        firstDay: 1,
        height: 'auto',
        eventDisplay: 'block',
        displayEventTime: false,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
        buttonText: { today: 'Hoy', month: 'Mes', list: 'Lista' },
        allDayText: '',
        noEventsText: 'No hay nada este mes',
        events: @json($eventos),
        eventContent: function (arg) {
            const caja = document.createElement('div');
            caja.className = 'app-calendar-event';
            if (conFormato) caja.innerHTML = arg.event.title; // el servidor ya limpia los nombres
            else caja.textContent = arg.event.title;
            if (arg.view.type.startsWith('dayGrid') && claros.includes(arg.event.backgroundColor)) caja.style.color = '#111827';
            return { domNodes: [caja] };
        },
        eventClick: function (info) {
            window.open(info.event.url, '_blank');
            info.jsEvent.preventDefault();
        },
    });
    calendario.render();
    // Al pintarse puede salir la barra lateral de la página: se vuelve a medir para que no se corte el domingo
    requestAnimationFrame(() => calendario.updateSize());
});
</script>
