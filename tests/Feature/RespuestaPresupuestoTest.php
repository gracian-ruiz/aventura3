<?php

namespace Tests\Feature;

use App\Mail\CitaCompletadaMail;
use App\Mail\PresupuestoMail;
use App\Models\Appointment;
use App\Models\Bike;
use App\Models\Component;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/** Lo que pasa con un presupuesto desde que se prepara hasta que el cliente responde */
class RespuestaPresupuestoTest extends TestCase
{
    use RefreshDatabase;

    private User $cliente;
    private User $admin;
    private Bike $bici;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        Mail::fake();
        config(['services.whatsapp.access_token' => 'x', 'services.whatsapp.phone_number_id' => '1']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->cliente = User::factory()->create(['role' => 'user', 'name' => 'Ana', 'telefono' => '600111222']);
        $this->bici = Bike::factory()->create(['user_id' => $this->cliente->id, 'marca' => 'Orbea', 'nombre' => 'Alma']);
    }

    private function presupuesto(array $datos = [], bool $conTrabajo = true): Appointment
    {
        $presupuesto = Appointment::create($datos + [
            'bike_id' => $this->bici->id, 'user_id' => $this->cliente->id, 'estado' => 'presupuesto',
            'prioridad' => 'normal', 'estimacion_reparacion' => '', 'token_presupuesto' => 'secreto' . Appointment::count(),
        ]);

        if ($conTrabajo) {
            $presupuesto->guardarTrabajos([[
                'componente_id' => Component::factory()->create(['nombre' => 'Cadena'])->id, 'horas_trabajo' => 30,
                'total_precio' => 20.5, 'precio_material' => 12.25, 'descuento' => 10, 'texto' => 'Shimano',
            ]]);
        }

        return $presupuesto;
    }

    private function enlace(Appointment $presupuesto): string
    {
        return "/confirmacion/presupuesto/{$presupuesto->id}?token={$presupuesto->token_presupuesto}";
    }

    public function test_el_enlace_ensena_los_trabajos_el_total_y_el_pdf(): void
    {
        $presupuesto = $this->presupuesto();

        // 32,75 € menos el 10 %
        $this->get($this->enlace($presupuesto))->assertOk()
            ->assertSee('Cadena')->assertSee('Shimano')->assertSee('29,47 €')
            ->assertSee('pdf-publico?token=secreto0', false)->assertDontSee('699 99 99 99');
        $this->get(route('presupuestos.pdf.publico', ['presupuestoId' => $presupuesto->id, 'token' => 'secreto0']))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_sin_codigo_no_se_abre_ni_se_responde_ningun_presupuesto(): void
    {
        // Las citas pedidas por la web no tienen código hasta que se envía el presupuesto
        $presupuesto = $this->presupuesto(['token_presupuesto' => null]);

        foreach (['', '?token=', '?token[]=x', '?token=otro'] as $final) {
            $this->get("/confirmacion/presupuesto/{$presupuesto->id}$final")->assertForbidden();
            $this->post("/confirmacion/presupuesto/{$presupuesto->id}$final", ['accion' => 'aprobado'])->assertForbidden();
        }
        $this->get("/presupuestos/{$presupuesto->id}/pdf-publico")->assertForbidden();
        $this->get("/presupuestos/{$presupuesto->id}/pdf-publico?token=otro")->assertForbidden();
        $this->assertSame('presupuesto', $presupuesto->fresh()->estado);
    }

    public function test_un_enlace_ya_respondido_no_cambia_la_orden(): void
    {
        foreach (['pendiente' => 'ya está aceptado', 'en proceso' => 'ya está aceptado', 'completada' => 'ya está terminada', 'denegado' => 'está rechazado'] as $estado => $texto) {
            $orden = $this->presupuesto(['estado' => $estado]);

            $this->get($this->enlace($orden))->assertOk()->assertSee($texto)->assertDontSee('name="accion"', false);
            foreach (['aprobado', 'denegado'] as $accion) {
                $this->post($this->enlace($orden), ['accion' => $accion])->assertOk()->assertSee($texto);
            }
            $this->assertSame($estado, $orden->fresh()->estado);
        }
    }

    public function test_no_se_puede_aceptar_un_presupuesto_sin_preparar(): void
    {
        $presupuesto = $this->presupuesto([], false);

        $this->get($this->enlace($presupuesto))->assertOk()->assertSee('Todavía estamos preparando')->assertDontSee('name="accion"', false);
        $this->post($this->enlace($presupuesto), ['accion' => 'aprobado'])->assertRedirect();
        $this->actingAs($this->cliente)->post(route('cliente.aprobarPresupuesto', $presupuesto))->assertSessionHas('error');
        $this->assertSame('presupuesto', $presupuesto->fresh()->estado);
    }

    public function test_desde_su_perfil_el_cliente_ve_lo_mismo_y_rechazar_no_borra_nada(): void
    {
        $presupuesto = $this->presupuesto(['calendario' => now()->addDay()->toDateString()]);
        $this->actingAs($this->cliente);

        $this->get(route('cliente.perfil'))->assertOk()->assertSee('Tu presupuesto está listo');
        $this->get(route('cliente.presupuesto', $presupuesto))->assertOk()->assertSee('29,47 €')->assertSee('Aceptar presupuesto');
        $this->post(route('cliente.denegarPresupuesto', $presupuesto))->assertRedirect(route('cliente.perfil'))->assertSessionHas('success');
        $this->assertSame('denegado', $presupuesto->fresh()->estado);

        // Ya respondido: ni se puede cambiar ni sigue en el calendario del taller
        $this->post(route('cliente.aprobarPresupuesto', $presupuesto))->assertSessionHas('error');
        $this->assertSame('denegado', $presupuesto->fresh()->estado);
        $this->get(route('cliente.presupuesto', $presupuesto))->assertOk()->assertDontSee('Aceptar presupuesto');
        $this->actingAs($this->admin)->get(route('calendario-citas'))->assertOk()->assertViewHas('eventos', fn ($eventos) => $eventos->isEmpty());

        $ajeno = User::factory()->create(['role' => 'user']);
        $this->actingAs($ajeno)->get(route('cliente.presupuesto', $presupuesto))->assertForbidden();
        $this->post(route('cliente.aprobarPresupuesto', $presupuesto))->assertForbidden();
    }

    public function test_solo_se_anuncia_como_lista_una_reparacion_reciente(): void
    {
        $orden = $this->presupuesto(['estado' => 'completada']);
        $this->actingAs($this->cliente)->get(route('cliente.perfil'))->assertSee('ya puedes recogerla');

        DB::table('appointments')->where('id', $orden->id)->update(['updated_at' => '2026-03-05 10:00:00']);
        $this->get(route('cliente.perfil'))->assertDontSee('ya puedes recogerla')->assertSee('Última reparación: 05/03/2026');
    }

    public function test_pedir_cita_solo_para_sus_bicis_y_en_los_dias_que_se_ofrecen(): void
    {
        $this->travelTo('2026-12-28 10:00:00'); // lunes
        $ajena = Bike::factory()->create();
        $this->actingAs($this->cliente);
        $dias = $this->get(route('cliente.cita', $this->bici))->assertOk()->viewData('fechasDisponibles');
        $this->assertSame('2026-12-30', $dias[0]);
        $this->assertNotContains('2027-01-03', $dias); // domingo

        $pedir = fn (array $datos) => $this->post(route('cliente.guardarCita'), $datos + [
            'bike_id' => $this->bici->id, 'fecha' => $dias[1], 'descripcion_problema' => 'Salta la cadena',
        ]);
        $pedir(['bike_id' => $ajena->id])->assertSessionHasErrors('bike_id');
        foreach (['2027-01-03', '2026-12-28', '2030-01-01', '2026-01-01'] as $fecha) {
            $pedir(['fecha' => $fecha])->assertSessionHasErrors('fecha');
        }
        $this->assertSame(0, Appointment::count());

        $pedir([])->assertRedirect(route('cliente.perfil'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointments', ['bike_id' => $this->bici->id, 'estado' => 'presupuesto', 'web' => true]);

        // El primer día nunca queda en el pasado, aunque lo último repartido sea antiguo
        $this->presupuesto(['estado' => 'en proceso', 'fecha_asignada' => '2026-12-01']);
        $this->assertSame('2026-12-30', $this->get(route('cliente.cita', $this->bici))->viewData('fechasDisponibles')[0]);
        $this->presupuesto(['estado' => 'pendiente', 'fecha_asignada' => '2027-01-04']);
        $this->assertSame('2027-01-06', $this->get(route('cliente.cita', $this->bici))->viewData('fechasDisponibles')[0]);
    }

    public function test_el_primer_whatsapp_de_una_cita_web_lleva_su_codigo(): void
    {
        $presupuesto = $this->presupuesto(['token_presupuesto' => null, 'web' => true]);

        $this->actingAs($this->admin)
            ->get(route('presupuesto.enviar', ['clienteId' => $this->cliente->id, 'presupuestoId' => $presupuesto->id]))
            ->assertSessionHas('success');

        $token = $presupuesto->fresh()->token_presupuesto;
        $this->assertNotEmpty($token);
        Http::assertSent(fn ($peticion) => substr_count($peticion->body(), "token=$token") === 2);
    }

    public function test_el_presupuesto_por_correo_queda_como_enviado_y_si_falla_se_dice(): void
    {
        $presupuesto = $this->presupuesto();
        $this->actingAs($this->admin)->get(route('enviar.presupuesto.correo', $presupuesto->id))->assertSessionHas('success');
        Mail::assertSent(PresupuestoMail::class, 1);
        $this->assertTrue((bool) $presupuesto->fresh()->presupuesto_enviado);

        $otro = $this->presupuesto();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp caído'));
        $this->get(route('enviar.presupuesto.correo', $otro->id))->assertSessionHas('error');
        $this->assertFalse((bool) $otro->fresh()->presupuesto_enviado);
    }

    public function test_un_presupuesto_rechazado_se_puede_volver_a_ofrecer(): void
    {
        $this->actingAs($this->admin);

        // Al enviárselo otra vez, por WhatsApp o por correo, el mismo enlace le deja contestar
        foreach (['presupuesto.enviar', 'presupuesto.reenviar', 'enviar.presupuesto.correo'] as $ruta) {
            $presupuesto = $this->presupuesto(['estado' => 'denegado']);
            $this->get(route('presupuestos.factura', $presupuesto->id))->assertOk()->assertSee('podrá volver a contestar');
            $this->get(route($ruta, $ruta === 'enviar.presupuesto.correo' ? $presupuesto->id : [$this->cliente->id, $presupuesto->id]))->assertSessionHas('success');
            $this->assertSame('presupuesto', $presupuesto->fresh()->estado, $ruta);
            $this->post($this->enlace($presupuesto), ['accion' => 'aprobado'])->assertOk();
            $this->assertSame('pendiente', $presupuesto->fresh()->estado, $ruta);
        }

        // Al cambiarlo queda por enviar
        $presupuesto = $this->presupuesto(['estado' => 'denegado', 'presupuesto_enviado' => true]);
        $this->put(route('presupuestos.update', $presupuesto), [
            'bike_id' => $this->bici->id, 'prioridad' => 'normal', 'componentes' => [Component::factory()->create()->id],
            'horas_trabajo' => ['30'], 'precio' => ['15'], 'precio_material' => ['0'], 'descuento' => ['0'], 'textos' => [''],
        ])->assertSessionHas('success');
        $this->assertSame(['presupuesto', false], [$presupuesto->fresh()->estado, (bool) $presupuesto->fresh()->presupuesto_enviado]);

        // Enviar otra vez uno ya terminado no lo cambia
        $terminado = $this->presupuesto(['estado' => 'completada']);
        $this->get(route('presupuesto.enviar', [$this->cliente->id, $terminado->id]))->assertSessionHas('success');
        $this->assertSame('completada', $terminado->fresh()->estado);
    }

    public function test_si_el_envio_falla_un_presupuesto_rechazado_sigue_rechazado(): void
    {
        $presupuesto = $this->presupuesto(['estado' => 'denegado']);
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*' => Http::response(['error' => ['code' => 190]], 401)]);

        $this->actingAs($this->admin)->get(route('presupuesto.enviar', [$this->cliente->id, $presupuesto->id]))->assertSessionHas('error');
        $this->assertSame(['denegado', false], [$presupuesto->fresh()->estado, (bool) $presupuesto->fresh()->presupuesto_enviado]);
    }

    public function test_el_taller_solo_aprueba_lo_que_sigue_siendo_presupuesto(): void
    {
        $this->actingAs($this->admin);
        foreach (['presupuesto' => 'pendiente', 'vacia' => 'pendiente', 'denegado' => 'pendiente', 'en proceso' => 'en proceso', 'completada' => 'completada'] as $antes => $despues) {
            $orden = $this->presupuesto(['estado' => $antes]);
            $this->patch(route('presupuestos.actualizarEstado', $orden), ['estado' => 'aprobado'])
                ->assertSessionHas($antes === $despues ? 'error' : 'success');
            $this->assertSame($despues, $orden->fresh()->estado);
        }
    }

    public function test_guardar_un_presupuesto_nuevo_y_anadirle_trabajos_despues(): void
    {
        $cadena = Component::factory()->create();
        $this->actingAs($this->admin)->post(route('presupuestos.store'), ['bike_id' => $this->bici->id])->assertSessionHas('success');
        $presupuesto = Appointment::sole();
        $this->assertSame('vacia', $presupuesto->estado);

        $datos = [
            'bike_id' => $this->bici->id, 'prioridad' => 'normal', 'componentes' => [$cadena->id], 'horas_trabajo' => ['45'],
            'precio' => ['12.50'], 'precio_material' => ['0.25'], 'descuento' => ['0'], 'textos' => [''],
        ];
        foreach (['precio' => ['doce'], 'horas_trabajo' => ['-1'], 'textos' => [str_repeat('a', 256)], 'componentes' => [9999], 'calendario' => 'mañana'] as $campo => $mal) {
            $this->put(route('presupuestos.update', $presupuesto), [$campo => $mal] + $datos)->assertSessionHasErrors();
        }
        $this->assertSame(0, DB::table('appointment_component')->count());

        $this->put(route('presupuestos.update', $presupuesto), $datos)->assertSessionHasNoErrors()->assertSessionHas('success');
        $presupuesto->refresh();
        $this->assertSame('presupuesto', $presupuesto->estado);
        $this->assertEquals(12.75, $presupuesto->precio_total);
        $this->assertEquals(45, $presupuesto->tiempo_reparacion);
    }

    public function test_al_terminar_desde_ordenes_se_manda_un_solo_correo_y_un_solo_whatsapp(): void
    {
        $orden = $this->presupuesto(['estado' => 'en proceso']);
        $trabajo = DB::table('appointment_component')->where('appointment_id', $orden->id)->first();
        $datos = [
            'revisiones' => [$trabajo->componente_id],
            'descripcion_revisiones' => [$trabajo->componente_id => 'Cadena'],
            'tipo_fecha' => [$trabajo->componente_id => 'fija'],
        ];
        $this->actingAs($this->admin);

        // Con trabajos sin hacer no se termina, aunque se salte el botón
        $this->put(route('appointments.complete', $orden), $datos)->assertSessionHas('error');
        $this->assertSame('en proceso', $orden->fresh()->estado);
        Mail::assertNothingSent();

        DB::table('appointment_component')->update(['checked' => true]);
        $this->put(route('appointments.complete', $orden), $datos)->assertSessionHas('success');
        $this->put(route('appointments.complete', $orden), $datos)->assertSessionHas('error');
        $this->put(route('appointments.updateEstado', $orden), ['estado' => 'en proceso'])->assertSessionHas('error');

        $this->assertSame('completada', $orden->fresh()->estado);
        $this->assertDatabaseCount('revisions', 1);
        Mail::assertSent(CitaCompletadaMail::class, 1);
        Http::assertSentCount(1);
    }

    public function test_cada_trabajo_conserva_el_mecanico_que_lo_hizo(): void
    {
        $orden = $this->presupuesto(['estado' => 'en proceso']);
        $trabajo = DB::table('appointment_component')->first();
        $guardar = fn (User $quien, bool $hecho) => $this->actingAs($quien)->put(route('mecanico.updateReparacion', $orden), [
            'componentes' => [$trabajo->componente_id => ['id' => $trabajo->componente_id] + ($hecho ? ['checked' => 1] : [])],
        ])->assertSessionHasNoErrors();
        $quien = fn () => DB::table('appointment_component')->value('usuario_taller_id');

        $guardar($this->admin, true);
        $this->assertSame(0, (int) $orden->fresh()->tiempo_reparacion);
        $guardar(User::factory()->create(['role' => 'taller']), true);
        $this->assertEquals($this->admin->id, $quien());
        $guardar($this->admin, false);
        $this->assertNull($quien());
        $this->assertSame(30, (int) $orden->fresh()->tiempo_reparacion);
    }

    public function test_el_reparto_por_dias_salta_el_domingo_y_solo_escribe_lo_que_cambia(): void
    {
        $this->travelTo('2027-01-01 09:00:00'); // viernes
        $orden = fn (int $minutos, array $datos = []) => $this->presupuesto($datos + ['estado' => 'pendiente', 'horas_total' => $minutos], false)->id;
        $ids = [$orden(300), $orden(200), $orden(300), $orden(100), $orden(60, ['fecha_fija' => true, 'calendario' => '2027-01-20'])];

        $this->actingAs($this->admin)->get(route('appointments.index'))->assertOk();
        $fechas = DB::table('appointments')->pluck('fecha_asignada', 'id')->map(fn ($fecha) => substr($fecha, 0, 10));
        // Viernes 300, sábado 200, lunes 300 (el domingo no), martes lo que queda, y la del cliente en su día
        $this->assertSame(['2027-01-01', '2027-01-02', '2027-01-04', '2027-01-05', '2027-01-20'], array_map(fn ($id) => $fechas[$id], $ids));

        DB::enableQueryLog();
        $this->get(route('mecanico.index'))->assertOk();
        $this->assertEmpty(array_filter(DB::getQueryLog(), fn ($q) => str_starts_with($q['query'], 'update')));
    }

    public function test_eliminar_una_orden_elimina_sus_trabajos(): void
    {
        $orden = $this->presupuesto(['estado' => 'pendiente']);
        $this->actingAs($this->admin)->delete(route('appointments.destroy', $orden))->assertSessionHas('success');
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_component', 0);
    }

    public function test_el_buscador_encuentra_por_cliente_telefono_bici_o_trabajo(): void
    {
        $orden = $this->presupuesto(['estado' => 'en proceso', 'asignacion_taller' => ['1']]);
        $otro = User::factory()->create(['role' => 'user', 'name' => 'Luis', 'telefono' => '699000000']);
        Appointment::create(['bike_id' => Bike::factory()->create(['user_id' => $otro->id, 'marca' => 'Trek', 'nombre' => 'Marlin'])->id, 'user_id' => $otro->id, 'estado' => 'en proceso', 'prioridad' => 'normal', 'estimacion_reparacion' => '', 'asignacion_taller' => ['1']]);
        $this->actingAs($this->admin);

        foreach (['appointments.index', 'mecanico.index'] as $ruta) {
            foreach (['ana', '600111', 'orbea alma', 'alma ana', 'cadena'] as $texto) {
                $this->assertSame([$orden->id], $this->get(route($ruta, ['search' => $texto]))->viewData('appointments')->pluck('id')->all(), "$ruta: $texto");
            }
            $this->assertCount(0, $this->get(route($ruta, ['search' => 'orbea luis']))->viewData('appointments'));
        }
    }
}
