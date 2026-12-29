@extends('layouts.app3')

@section('content')

<div id="reserva">
<div class="w-full mt-0 bg-white shadow-md rounded-lg p-4">

    @include('alquiler.aventurabike.partials.formulario', ['bilingue' => true])
</div>

@unless (session('reserva_enviada'))
<div>
    <main class="flex-grow" id="modelos">
    <div class="w-full py-4">
        <div class="row g-3">

            <!-- MTB 29 -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">MTB 29” – 25€/día / €25 per day</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Modelo / Model</th>
                                    <th>Talla / Size</th>
                                </tr>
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
                        <h6 class="mb-0">MTB 26” – 15€/día / €15 per day</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Modelo / Model</th>
                                    <th>Talla / Size</th>
                                </tr>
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

            <!-- Carretera / Road -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">Carretera – 25€/día / Road – €25 per day</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Modelo / Model</th>
                                    <th>Talla / Size</th>
                                </tr>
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

            <!-- E-bikes dobles -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">Eléctricas Doble Suspensión – 65€/día / Electric Full Suspension – €65 per day</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Modelo / Model</th>
                                    <th>Talla / Size</th>
                                </tr>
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

            <!-- E-bikes rígidas -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">Eléctricas – 45€/día / Electric – €45 per day</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Modelo / Model</th>
                                    <th>Talla / Size</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>OLYMPIA BLAKE</td><td>S</td></tr>
                                <tr><td>OLIMPIA MASTER 630</td><td>M</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Paseo / City -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white p-2">
                        <h6 class="mb-0">Paseo / City</h6>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Modelo / Model</th>
                                    <th>Talla / Size</th>
                                    <th>Precio / Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Sonora Domingos</td><td>S, M, L</td><td>18€</td></tr>
                                <tr><td>Bicicleta de niño / Kids bike</td><td>-</td><td>18€</td></tr>
                                <tr><td>Paseo eléctrica / Electric city bike</td><td>-</td><td>35€</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <p class="text-muted mt-3 small fst-italic">
            Las bicicletas se entregan según disponibilidad.  
            Bicycles will be provided depending on availability.
        </p>
    </div>
    </main>
</div>
@endunless
</div>

<script>
// Esta página va dentro de aventurabike.es: le dice cuánto ocupa, también al añadir bicis o abrir las condiciones
(function () {
    const contenido = document.getElementById('reserva');
    const enviarAltura = () => parent.postMessage({ height: Math.ceil(contenido.getBoundingClientRect().bottom + window.scrollY) + 16 }, '*');
    new ResizeObserver(enviarAltura).observe(contenido);
    window.addEventListener('load', enviarAltura);
})();
</script>
@endsection
