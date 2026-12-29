@extends('layouts.app3')

@section('content')
<div class="w-full mt-8 bg-white shadow-md rounded-lg p-6">
<div class="text-right mb-3">
    <a href="{{ url('lang/es') }}" class="px-3 py-1 border rounded {{ app()->getLocale() === 'es' ? 'bg-gray-800 text-white' : 'bg-gray-200' }}">
        🇪🇸 ES
    </a>
    <a href="{{ url('lang/en') }}" class="px-3 py-1 border rounded {{ app()->getLocale() === 'en' ? 'bg-gray-800 text-white' : 'bg-gray-200' }}">
        🇬🇧 EN
    </a>
</div>

<!-- Enlace, título y logo; en el móvil el título baja a su propia línea -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
    <a href="https://aventurabike.es/" class="text-sm text-blue-600 hover:underline">← {{ __('messages.back_link') }}</a>
    <h1 class="order-last basis-full text-center text-2xl font-bold sm:order-none sm:flex-1 sm:basis-0">{{ __('messages.title') }}</h1>
    <img src="{{ asset('images/logo_taller_1.png') }}" alt="Logo Aventura Bike" class="h-20 w-auto">
</div>

    <!-- Texto introductorio -->
<div class="text-center my-4">
{{--     <p class="mb-3">
        {{ __('messages.form_intro') }}
    </p> --}}

    <!-- AVISO IMPORTANTE -->
    <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 mb-4" role="alert">
        <p class="font-bold text-base" style="color: red">
            {{ __('messages.recogida') }}:
        </p>
        <p class="font-bold text-base">
            🕒 {{ __('messages.important') }}:
        </p>
        <ul class="text-sm mt-2 text-left sm:text-center">
            <li class="mb-1">
                📅 <strong>{{ __('messages.saturday_hours') }}.</strong><br>
                🕛 <strong>{{ __('messages.sunday_closed') }}.</strong>
            </li>
            <li class="mb-1">
                🚲 {{ __('messages.pickup_option') }}
            </li>
        </ul>
        <p class="text-xs text-gray-600 mt-2 sm:text-center">{{ __('messages.saturday_time') }}</p>
    </div>

    <p class="mb-3">
        {!! __('messages.contact_info') !!}
    </p>

    <p class="mb-4">
        {{ __('messages.stock_notice') ?? 'En caso de problemas de stock o disponibilidad, nos pondremos en contacto contigo lo antes posible.' }}
    </p>

    <a href="#modelos" class="btn btn-primary btn-sm">{{ __('messages.see_models') }}</a>
</div>


    @include('alquiler.aventurabike.partials.formulario', ['bilingue' => false])
</div>

<div>
    <main class="flex-grow" id="modelos">
    <div class="w-full py-4">
        <div class="row g-3">

            <!-- MTB 29 -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">{{ __('messages.mtb_29') }}</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>{{ __('messages.model') }}</th><th>{{ __('messages.size') }}</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Scott Spark RC WC</td><td>L</td></tr>
                                <tr><td>Scott Scale RC Team</td><td>L, M</td></tr>
                                <tr><td>Specialized Chamber</td><td>XL</td></tr>
                                <tr><td>Orbea Oiz</td><td>M, L</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- MTB 26 -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">{{ __('messages.mtb_26') }}</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>{{ __('messages.model') }}</th><th>{{ __('messages.size') }}</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Scott spark rc</td><td>M</td></tr>
                                <tr><td>Mondraker Factor LSR</td><td>M, L</td></tr>
                                <tr><td>Diamond Back Titanio</td><td>S</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Carretera -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">{{ __('messages.road') }}</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>{{ __('messages.model') }}</th><th>{{ __('messages.size') }}</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Giant Propel</td><td>S</td></tr>
                                <tr><td>BH Prisma Carbono</td><td>M</td></tr>
                                <tr><td>Pinarello Dogma</td><td>XS</td></tr>
                                <tr><td>Wilier</td><td>M</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Eléctricas -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">{{ __('messages.electric-doble') }}</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>{{ __('messages.model') }}</th><th>{{ __('messages.size') }}</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>SCOTT STRIKE 930</td><td>M</td></tr>
                                <tr><td>OLYMPIA EX900 TRAIL</td><td>M</td></tr>
                                <tr><td>OLYMPIA EX900 SPORT</td><td>M</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

                        <!-- Eléctricas -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">{{ __('messages.electric') }}</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>{{ __('messages.model') }}</th><th>{{ __('messages.size') }}</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>OLYMPIA BLAKE</td><td>S</td></tr>
                                <tr><td>OLIMPIA MASTER 630</td><td>M</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Paseo -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">{{ __('messages.city') }}</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('messages.model') }}</th>
                                    <th>{{ __('messages.size') }}</th>
                                    <th>{{ __('messages.price') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Sonora Domingos</td><td>S, M, L</td><td>18€</td></tr>
                                <tr><td>Bicicleta de niño</td><td>-</td><td>18€</td></tr>
                                <tr><td>Paseo eléctrica</td><td>-</td><td>35€</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <p class="text-muted mt-3 small fst-italic">
            {{ __('messages.availability_note') }}
        </p>
    </div>
    </main>

</div>
@endsection
