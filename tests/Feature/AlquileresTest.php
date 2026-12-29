<?php

namespace Tests\Feature;

use App\Mail\ReservaAlquilerMail;
use App\Models\Alquiler;
use App\Models\Material;
use App\Models\User;
use App\Models\UsuarioAlquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alquileres: no alquilar dos veces lo mismo, importes, devoluciones y reservas de la web */
class AlquileresTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private UsuarioAlquiler $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->cliente = UsuarioAlquiler::create(['nombre' => 'Ana Ruiz', 'dni' => '12345678-a', 'telefono' => '600 111 222', 'email' => 'ana@example.com']);
    }

    private function bici(array $datos = []): Material
    {
        return Material::create($datos + ['nombre' => 'TREK', 'tipo' => 'carretera', 'talla' => 'M', 'precio_dia' => 25, 'reserva_precio' => 5, 'estado' => 'disponible']);
    }

    private function dia(int $dias): string
    {
        return today()->addDays($dias)->toDateString();
    }

    private function alquilar(Material $bici, int $desde, int $hasta, string $estado = 'reservado'): Alquiler
    {
        $alquiler = $this->cliente->alquileres()->create([
            'fecha_inicio' => $this->dia($desde), 'fecha_fin' => $this->dia($hasta), 'estado' => $estado,
            'total_precio' => 75, 'descuento' => 0, 'reserva_precio' => 15,
        ]);
        $alquiler->lineas()->create([
            'material_id' => $bici->id, 'fecha_inicio' => $this->dia($desde), 'fecha_fin' => $this->dia($hasta),
            'precio_unitario' => 75, 'descuento' => 0, 'subtotal' => 75, 'reserva_precio' => 15,
        ]);

        return $alquiler;
    }

    private function formulario(array $bicis, int $desde, int $hasta, array $extra = []): array
    {
        return $extra + [
            'fecha_inicio' => $this->dia($desde),
            'fecha_fin' => $this->dia($hasta),
            'estado' => 'reservado',
            'materiales' => collect($bicis)->mapWithKeys(fn ($bici) => [$bici->id => [
                'selected' => 'on', 'id' => $bici->id, 'precio_unitario' => 75, 'descuento' => 10, 'reserva_precio' => 15,
            ]])->all(),
        ];
    }

    private function reservaWeb(array $bici = [], array $extra = []): array
    {
        $this->get('/aventura-alquiler');

        return $extra + [
            'form_submission_token' => session('alquiler_form_token'),
            'nombre' => 'Luis', 'apellido' => 'Gómez', 'email' => 'luis@example.com', 'telefono' => '611222333',
            'dni' => '87654321B', 'direccion' => 'Calle Sol 1', 'acepta_condiciones' => '1',
            'imagenes_dni' => [UploadedFile::fake()->image('dni.jpg')],
            'bicicletas' => [$bici + ['tipo' => 'carretera', 'talla' => 'M', 'cantidad' => 1, 'fecha_inicio' => $this->dia(1), 'fecha_fin' => $this->dia(3)]],
        ];
    }

    // ─── Qué está libre ──────────────────────────────────────────────────────

    /** @test */
    public function una_bici_solo_esta_libre_si_nadie_la_tiene_esos_dias()
    {
        $libre = $this->bici(['nombre' => 'LIBRE']);
        $ocupada = $this->bici(['nombre' => 'OCUPADA']);
        $this->bici(['nombre' => 'EN TALLER', 'estado' => 'mantenimiento']);
        $devuelta = $this->bici(['nombre' => 'DEVUELTA']);
        $this->alquilar($ocupada, 2, 5);
        $this->alquilar($devuelta, 2, 5, 'activo')->lineas()->update(['estado' => 'finalizado']);

        $libres = fn ($desde, $hasta) => Material::libres($this->dia($desde), $this->dia($hasta))->orderBy('id')->pluck('nombre')->all();
        $this->assertSame(['LIBRE', 'DEVUELTA'], $libres(5, 8)); // coincide el último día
        $this->assertSame(['LIBRE', 'DEVUELTA'], $libres(3, 4)); // dentro del otro alquiler
        $this->assertSame(['LIBRE', 'OCUPADA', 'DEVUELTA'], $libres(6, 8));

        $this->actingAs($this->admin)
            ->getJson(route('alquileres.disponible', ['fecha_inicio' => $this->dia(2), 'fecha_fin' => $this->dia(4)]))
            ->assertOk()->assertJsonCount(2)
            ->assertJsonFragment(['nombre' => 'LIBRE', 'tipo' => 'Carretera', 'precio' => 75, 'reserva' => 15]);
        $this->getJson(route('alquileres.disponible', ['fecha_inicio' => $this->dia(4), 'fecha_fin' => $this->dia(2)]))->assertStatus(422);
        $this->assertNotNull($libre);
    }

    /** @test */
    public function no_se_puede_alquilar_dos_veces_la_misma_bici()
    {
        $bici = $this->bici();
        $this->alquilar($bici, 2, 5);

        $this->actingAs($this->admin)->post(route('alquiler.store', $this->cliente), $this->formulario([$bici], 4, 6))
            ->assertSessionHasErrors(['materiales' => 'No está libre en esas fechas: TREK (M).']);
        $this->assertDatabaseCount('alquileres', 1);

        $this->post(route('alquiler.store', $this->cliente), $this->formulario([$bici], 6, 8))->assertRedirect(route('alquileres.index'));
        $this->assertDatabaseCount('alquileres', 2);
    }

    // ─── Alta y cambios ──────────────────────────────────────────────────────

    /** @test */
    public function al_guardar_se_suman_los_importes_y_se_guardan_las_fotos()
    {
        $bicis = [$this->bici(), $this->bici(['nombre' => 'ORBEA'])];
        $this->actingAs($this->admin)->post(route('alquiler.store', $this->cliente), $this->formulario($bicis, 1, 3, [
            'estado' => 'activo', 'observaciones' => 'Con casco',
            'imagenes_dni' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('a.jpg')],
        ]))->assertRedirect(route('alquileres.index'));

        $alquiler = Alquiler::with('fotos')->sole();
        $this->assertSame(['activo', 130.0, 20.0, 30.0], [$alquiler->estado, (float) $alquiler->total_precio, (float) $alquiler->descuento, (float) $alquiler->reserva_precio]);
        $this->assertCount(2, $alquiler->fotos->pluck('ruta')->unique());
        $alquiler->fotos->each(fn ($foto) => Storage::assertExists($foto->ruta));
    }

    /** @test */
    public function el_descuento_no_puede_superar_el_precio()
    {
        $bici = $this->bici();
        $datos = $this->formulario([$bici], 1, 3);
        $datos['materiales'][$bici->id]['descuento'] = 80;

        $this->actingAs($this->admin)->post(route('alquiler.store', $this->cliente), $datos)
            ->assertSessionHasErrors()->assertSessionHasInput('materiales');
        $this->assertDatabaseCount('alquileres', 0);
    }

    /** @test */
    public function anadir_y_quitar_material_ajusta_total_y_fechas()
    {
        $alquiler = $this->alquilar($this->bici(), 2, 4);
        $otra = $this->bici(['nombre' => 'ORBEA']);

        $this->actingAs($this->admin)->post(route('alquileres.addMateriales', $alquiler), $this->formulario([$otra], 3, 7))->assertSessionHasNoErrors();
        $alquiler->refresh();
        $this->assertSame([140.0, $this->dia(2), $this->dia(7)], [(float) $alquiler->total_precio, $alquiler->fecha_inicio, $alquiler->fecha_fin]);

        // Quitar el último material no rompe nada: conserva las fechas
        foreach ($alquiler->lineas as $linea) {
            $this->delete(route('alquileres.materiales.destroy', $linea->id))->assertRedirect(route('alquileres.edit', $alquiler));
        }
        $alquiler->refresh();
        $this->assertSame([0.0, 0], [(float) $alquiler->total_precio, $alquiler->lineas()->count()]);
        $this->assertNotNull($alquiler->fecha_inicio);
        $this->get(route('alquileres.edit', $alquiler))->assertOk()->assertSee('Todavía no tiene material');
        $this->get(route('alquileres.show', $alquiler))->assertOk();
    }

    /** @test */
    public function corregir_un_alquiler_finalizado_no_lo_vuelve_a_abrir()
    {
        $alquiler = $this->alquilar($this->bici(), -5, -2, 'finalizado');

        $this->actingAs($this->admin)->get(route('alquileres.edit', $alquiler))->assertOk()->assertDontSee('Añadir material');
        $this->put(route('alquileres.update', $alquiler), ['estado' => 'reservado', 'total_precio' => 60, 'observaciones' => 'Corregido'])
            ->assertRedirect(route('alquileres.finalizado'));
        $this->assertDatabaseHas('alquileres', ['id' => $alquiler->id, 'estado' => 'finalizado', 'observaciones' => 'Corregido']);

        $this->post(route('alquileres.addMateriales', $alquiler), $this->formulario([$this->bici()], 1, 2))->assertSessionHas('error');
        $this->assertSame(1, $alquiler->lineas()->count());
    }

    // ─── Entregar, devolver y finalizar ──────────────────────────────────────

    /** @test */
    public function un_doble_clic_no_entrega_y_finaliza_a_la_vez()
    {
        $alquiler = $this->alquilar($this->bici(), 0, 2);
        $this->actingAs($this->admin);

        $this->patch(route('alquileres.finalizar', $alquiler), ['nuevo' => 'activo'])->assertSessionHas('success');
        $this->patch(route('alquileres.finalizar', $alquiler), ['nuevo' => 'activo'])->assertSessionHas('warning');
        $this->assertSame('activo', $alquiler->fresh()->estado);
    }

    /** @test */
    public function al_finalizar_cuenta_todo_lo_ganado_y_borra_las_fotos()
    {
        $bici = $this->bici(['amortizacion' => 100]);
        $alquiler = $this->alquilar($bici, 0, 2, 'activo');
        // La misma bici otra semana, en el mismo alquiler
        $alquiler->lineas()->create(['material_id' => $bici->id, 'fecha_inicio' => $this->dia(7), 'fecha_fin' => $this->dia(8), 'precio_unitario' => 50, 'descuento' => 0, 'subtotal' => 50, 'reserva_precio' => 0]);
        $alquiler->guardarFotosDni([UploadedFile::fake()->image('dni.jpg')]);
        $foto = $alquiler->fotos()->sole();
        $this->actingAs($this->admin);

        $linea = $alquiler->lineas()->first();
        $this->patch(route('alquileres.material.devolver', $linea->id))->assertSessionHas('success', 'Devuelto. Falta por devolver: 1.');
        $this->patch(route('alquileres.material.devolver', $linea->id))->assertSessionHas('warning');
        $this->assertEquals(175, $bici->fresh()->amortizacion);

        $this->patch(route('alquileres.finalizar', $alquiler), ['nuevo' => 'finalizado']);
        $this->assertEquals(225, $bici->fresh()->amortizacion);
        $this->assertSame('finalizado', $alquiler->fresh()->estado);
        Storage::assertMissing($foto->ruta);
        $this->assertDatabaseCount('usuario_alquiler_fotos', 0);
    }

    /** @test */
    public function al_eliminar_un_alquiler_se_borran_sus_fotos()
    {
        $alquiler = $this->alquilar($this->bici(), 0, 2);
        $alquiler->guardarFotosDni([UploadedFile::fake()->image('dni.jpg')]);
        $ruta = $alquiler->fotos()->sole()->ruta;

        $this->actingAs($this->admin)->get(route('admin.dni.mostrar', $alquiler->fotos()->sole()->id))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->delete(route('alquileres.destroy', $alquiler))->assertRedirect(route('alquileres.index'));
        Storage::assertMissing($ruta);
        $this->assertDatabaseCount('alquiler_material', 0);
    }

    // ─── Material y clientes ─────────────────────────────────────────────────

    /** @test */
    public function el_material_solo_admite_estados_y_tipos_que_existen()
    {
        $datos = ['nombre' => 'BH', 'tipo' => 'carretera', 'talla' => ' m ', 'estado' => 'disponible', 'precio_dia' => 25, 'reserva_precio' => 5];
        $this->actingAs($this->admin)->post(route('material.store'), $datos)->assertRedirect(route('material.index'));
        $this->assertDatabaseHas('materials', ['nombre' => 'BH', 'talla' => 'M']);

        $this->post(route('material.store'), ['estado' => 'alquilado'] + $datos)->assertSessionHasErrors('estado');
        $this->post(route('material.store'), ['tipo' => 'patinete'] + $datos)->assertSessionHasErrors('tipo');
        $this->assertDatabaseCount('materials', 1);
    }

    /** @test */
    public function el_material_eliminado_sigue_en_sus_alquileres_y_los_clientes_con_alquileres_no_se_borran()
    {
        $bici = $this->bici();
        $viejo = $this->alquilar($bici, -9, -8, 'finalizado');
        $viejo->lineas()->update(['estado' => 'finalizado']);
        $abierto = $this->alquilar($bici, 3, 4);
        $this->actingAs($this->admin);

        // Con una reserva pendiente no se puede; sin ella, sí
        $this->delete(route('material.destroy', $bici))->assertSessionHas('error');
        $this->assertNotSoftDeleted($bici);
        $abierto->delete();
        $abierto->lineas()->delete();
        $this->delete(route('material.destroy', $bici))->assertSessionHas('success');
        $this->assertSoftDeleted($bici);

        // Ya no se ve ni se alquila, pero sigue en el alquiler antiguo
        $this->get(route('material.index'))->assertOk()->assertDontSee('TREK</span>', false);
        $this->assertCount(0, Material::libres($this->dia(1), $this->dia(2))->get());
        $this->post(route('alquiler.store', $this->cliente), $this->formulario([$bici], 1, 2, ['usuario_id' => $this->cliente->id]))->assertSessionHasErrors('materiales.0.id');
        $this->get(route('alquileres.show', $viejo))->assertOk()->assertSee('TREK (M)');

        $this->delete(route('usuarios_alquiler.destroy', $this->cliente))->assertSessionHas('error');
        $this->assertModelExists($this->cliente);

        $sinUsar = $this->bici();
        $this->delete(route('material.destroy', $sinUsar))->assertSessionHas('success');
        $this->assertModelMissing($sinUsar);
    }

    /** @test */
    public function el_cliente_nuevo_lleva_al_alquiler_y_el_dni_no_se_repite()
    {
        $this->actingAs($this->admin);
        $this->post(route('usuarios_alquiler.store'), ['nombre' => 'Otra', 'dni' => '12345678 A', 'telefono' => '699999999'])->assertSessionHasErrors('dni');

        $this->post(route('usuarios_alquiler.store'), ['nombre' => 'Eva', 'dni' => '11.111.111-h', 'telefono' => '699999999'])
            ->assertRedirect(route('alquiler.create', UsuarioAlquiler::where('nombre', 'Eva')->sole()));
        $this->assertDatabaseHas('usuarios_alquiler', ['nombre' => 'Eva', 'dni' => '11111111H', 'email' => null]);

        // Se puede corregir un DNI mal escrito
        $this->put(route('usuarios_alquiler.update', $this->cliente), ['nombre' => 'Ana Ruiz', 'dni' => '12345678Z', 'telefono' => '600111222'])->assertSessionHasNoErrors();
        $this->assertSame('12345678Z', $this->cliente->fresh()->dni);
    }

    /** @test */
    public function sin_dni_se_deja_vacio_y_un_guion_no_identifica_a_nadie()
    {
        $this->actingAs($this->admin);
        $antiguo = UsuarioAlquiler::create(['nombre' => 'Ficha antigua', 'dni' => '--', 'telefono' => '600']); // así se guardaban
        foreach (['Uno', 'Dos'] as $nombre) {
            $this->post(route('usuarios_alquiler.store'), ['nombre' => $nombre, 'dni' => '', 'telefono' => '611'])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, UsuarioAlquiler::whereNull('dni')->count());
        $this->post(route('usuarios_alquiler.store'), ['nombre' => 'Tres', 'dni' => '-', 'telefono' => '611'])->assertSessionHasErrors('dni');
        $this->assertSame(0, UsuarioAlquiler::conDni('-')->count());

        // En la web tiene que ser de verdad: antes la reserva acababa en la ficha de otra persona
        $this->bici();
        $this->post(route('addbicismontaña'), $this->reservaWeb([], ['dni' => '---']))->assertSessionHasErrors('dni');
        $this->assertSame(0, $antiguo->alquileres()->count());
    }

    /** @test */
    public function los_listados_buscan_por_cliente_telefono_y_bici()
    {
        $this->alquilar($this->bici(['nombre' => 'MADONE']), 1, 3);
        $this->alquilar($this->bici(['nombre' => 'PROPEL']), -9, -8, 'finalizado');
        $this->actingAs($this->admin);

        foreach (['ana', '600111', 'madone', 'ruiz madone'] as $texto) {
            $this->get(route('alquileres.index', ['search' => $texto]))->assertOk()->assertSee('MADONE');
        }
        $this->get(route('alquileres.index', ['search' => 'propel']))->assertSee('No hay ningún alquiler con esa búsqueda');
        $this->get(route('alquileres.finalizado', ['search' => 'propel']))->assertSee('PROPEL')->assertSee('2 días');
        $this->get(route('material.index', ['search' => 'carretera m']))->assertSee('MADONE');
        $this->get(route('usuarios_alquiler.index', ['search' => '600111222']))->assertSee('Ana Ruiz');
        $this->get(route('calendarioAlquiler'))->assertOk()->assertSee('MADONE')->assertDontSee('PROPEL');
        $this->get(route('alquiler.create', $this->cliente))->assertOk()->assertSee('Ana Ruiz');
    }

    // ─── Reservas de la web ──────────────────────────────────────────────────

    /** @test */
    public function la_reserva_web_aparta_la_bici_y_avisa_al_cliente()
    {
        Mail::fake();
        $this->app['env'] = 'production'; // en pruebas no se manda ningún correo
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $bici = $this->bici();
        $datos = $this->reservaWeb();

        $this->from('/aventura-alquiler')->post(route('addbicismontaña'), $datos)->assertRedirect('/aventura-alquiler')->assertSessionHas('reserva_enviada');
        $alquiler = Alquiler::with(['usuario', 'fotos', 'lineas'])->sole();
        $this->assertSame(['Luis Gómez', '87654321B', 75.0, false], [$alquiler->usuario->nombre, $alquiler->usuario->dni, (float) $alquiler->total_precio, (bool) $alquiler->fallo]);
        $this->assertSame($bici->id, $alquiler->lineas->sole()->material_id);
        Storage::assertExists($alquiler->fotos->sole()->ruta);
        Mail::assertSent(ReservaAlquilerMail::class, fn ($mail) => $mail->hasTo('luis@example.com') && str_contains($mail->render(), 'Carretera'));

        // El mismo formulario no vale dos veces
        $this->post(route('addbicismontaña'), $datos)->assertSessionHas('error');
        $this->assertDatabaseCount('alquileres', 1);
    }

    /** @test */
    public function si_no_queda_bici_la_reserva_se_guarda_con_el_problema_anotado()
    {
        $this->alquilar($this->bici(), 2, 2);
        $this->bici(['estado' => 'mantenimiento']);

        $this->postJson(route('bicicletas.disponibilidad'), ['tipo' => 'carretera', 'talla' => 'M', 'cantidad' => 1, 'fecha_inicio' => $this->dia(1), 'fecha_fin' => $this->dia(3)])->assertExactJson(['disponible' => false]);
        $this->postJson(route('bicicletas.disponibilidad'), ['tipo' => 'carretera', 'talla' => 'M', 'cantidad' => 1, 'fecha_inicio' => $this->dia(3), 'fecha_fin' => $this->dia(3)])->assertExactJson(['disponible' => true]);

        $this->post(route('addbicismontaña'), $this->reservaWeb())->assertSessionHas('reserva_enviada');
        $alquiler = Alquiler::where('web', true)->sole();
        $this->assertTrue((bool) $alquiler->fallo);
        $this->assertStringContainsString('Carretera talla M', $alquiler->incidencia);
        $this->assertStringContainsString('pide 1 y hay 0 libres', $alquiler->incidencia);
        $this->actingAs($this->admin)->get(route('alquileres.show', $alquiler))->assertOk()->assertSee('Problema de stock')->assertSee('Luis Gómez');
    }

    /** @test */
    public function consultar_que_queda_libre_no_gasta_los_envios_de_la_reserva()
    {
        $this->bici();
        $datos = $this->reservaWeb();
        foreach (range(1, 15) as $vez) {
            $this->postJson(route('bicicletas.disponibilidad'), $datos['bicicletas'][0])->assertOk();
        }

        $this->post(route('addbicismontaña'), $datos)->assertSessionHas('reserva_enviada');
    }

    /** @test */
    public function quien_ya_era_cliente_no_se_duplica_ni_se_cambia_su_ficha()
    {
        $this->bici();
        $this->post(route('addbicismontaña'), $this->reservaWeb([], ['dni' => '12.345.678 A', 'observaciones' => 'Llego tarde']))->assertSessionHas('reserva_enviada');

        $this->assertDatabaseCount('usuarios_alquiler', 1);
        $this->assertSame('600 111 222', $this->cliente->fresh()->telefono);
        $notas = Alquiler::sole()->observaciones;
        $this->assertStringContainsString('Llego tarde', $notas);
        $this->assertStringContainsString('611222333 · luis@example.com', $notas);
    }

    /** @test */
    public function el_formulario_web_no_admite_fechas_pasadas_y_conserva_lo_escrito()
    {
        $this->from('/aventura-bike-alquiler')->post(route('addbicismontaña'), $this->reservaWeb(['fecha_inicio' => $this->dia(-3), 'fecha_fin' => $this->dia(-1)]))
            ->assertRedirect('/aventura-bike-alquiler')->assertSessionHasErrors('bicicletas.0.fecha_inicio');
        $this->assertDatabaseCount('alquileres', 0);

        $this->get('/aventura-bike-alquiler')->assertOk()
            ->assertSee('La fecha de inicio ya ha pasado.')->assertSee('value="Gómez"', false)->assertSee('value="' . $this->dia(-3) . '"', false)
            ->assertSee('Nombre / Name');
    }

    /** @test */
    public function el_formulario_web_sale_en_el_idioma_elegido()
    {
        $this->get('/lang/en');
        $this->get('/aventura-alquiler')->assertOk()->assertSee('Submit Booking')->assertDontSee('Enviar Reserva');
        $this->post(route('addbicismontaña'), ['form_submission_token' => 'x'])->assertSessionHasErrors(['imagenes_dni' => 'Please upload at least one photo of your ID.']);
        $this->get('/lang/xx')->assertNotFound();
    }
}
