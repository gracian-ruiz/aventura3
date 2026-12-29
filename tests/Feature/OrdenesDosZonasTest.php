<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Bike;
use App\Models\Component;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Órdenes (/citas) y Orden taller asignado (/mecanico) comparten el código: deben comportarse igual. */
class OrdenesDosZonasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Mail::fake();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
    }

    public static function zonas(): array
    {
        return ['Órdenes' => ['appointments', '/citas'], 'Orden taller asignado' => ['mecanico', '/mecanico']];
    }

    private function orden(array $datos = []): Appointment
    {
        return Appointment::create($datos + [
            'bike_id' => Bike::factory()->create(['user_id' => $this->admin->id])->id,
            'user_id' => $this->admin->id,
            'estado' => 'en proceso',
            'prioridad' => 'normal',
            'estimacion_reparacion' => '',
            'calendario' => '2026-12-30',
        ]);
    }

    /** @dataProvider zonas */
    public function test_cambiar_estado_vuelve_a_su_listado(string $zona, string $url): void
    {
        $orden = $this->orden(['estado' => 'pendiente']);

        $this->put(route("$zona.updateEstado", $orden), ['estado' => 'en proceso', 'return_url' => url("$url?page=2")])
            ->assertRedirect(url("$url?page=2"));
        $this->assertSame('en proceso', $orden->fresh()->estado);

        // Una dirección de fuera no se acepta como vuelta
        $this->put(route("$zona.updateEstado", $orden), ['estado' => 'pendiente', 'return_url' => 'https://otra.example/x', 'return_page' => 3])
            ->assertRedirect(route("$zona.index", ['page' => 3]));

        $this->put(route("$zona.updateEstado", $orden), ['estado' => 'inventado'])->assertSessionHas('error');
        $this->assertSame('pendiente', $orden->fresh()->estado);
    }

    /** @dataProvider zonas */
    public function test_eliminar_vuelve_a_su_listado_o_al_historico(string $zona): void
    {
        $this->delete(route("$zona.destroy", $this->orden()))->assertRedirect(route("$zona.index"));
        $this->delete(route("$zona.destroy", $this->orden(['estado' => 'completada'])))->assertRedirect(route('appointments.historico'));
        $this->assertSame(0, Appointment::count());
    }

    /** @dataProvider zonas */
    public function test_completar_crea_la_revision_y_solo_ordenes_vacia_el_calendario(string $zona): void
    {
        $orden = $this->orden();
        $componente = Component::factory()->create(['fecha_revision' => 180]);

        $this->put(route("$zona.complete", $orden), [
            'revisiones' => [$componente->id],
            'descripcion_revisiones' => [$componente->id => 'Revisión'],
            'tipo_fecha' => [$componente->id => 'fija'],
        ])->assertRedirect(route("$zona.index"));

        $this->assertSame('completada', $orden->fresh()->estado);
        $this->assertEquals($this->admin->id, $orden->fresh()->usuario_taller_id);
        $this->assertDatabaseHas('revisions', ['componente_id' => $componente->id, 'descripcion' => 'Revisión']);
        $this->assertSame($zona === 'appointments', $orden->fresh()->calendario === null);
    }

    /** @dataProvider zonas */
    public function test_una_pantalla_abierta_hace_rato_no_pisa_lo_de_otro_mecanico(string $zona): void
    {
        $orden = $this->orden();
        [$cadena, $frenos] = Component::factory()->count(2)->create()->all();
        foreach ([$cadena, $frenos] as $componente) {
            DB::table('appointment_component')->insert(['appointment_id' => $orden->id, 'componente_id' => $componente->id, 'total_precio' => 10, 'horas_trabajo' => 30]);
        }
        $hechos = fn () => DB::table('appointment_component')->where('checked', true)->pluck('componente_id')->sort()->values()->all();

        // Lo que enviaría una pantalla abierta con los dos sin hacer y sin incidencia
        $this->get(route("$zona.reparacion.show", $orden))->assertOk()
            ->assertSee('name="componentes[' . $cadena->id . '][antes]" value="0"', false)->assertSee('name="incidencia_antes" value=""', false);
        $guardar = fn (array $marcados, array $datos = []) => $this->put(route("$zona.updateReparacion", $orden), $datos + [
            'componentes' => collect([$cadena, $frenos])->mapWithKeys(fn ($c) => [$c->id => ['id' => $c->id, 'antes' => '0'] + (in_array($c->id, $marcados) ? ['checked' => '1'] : [])])->all(),
            'descripcion_problema' => '', 'incidencia_antes' => '',
        ])->assertSessionHas('success');

        $guardar([$cadena->id], ['descripcion_problema' => 'Falta una pieza']);
        $guardar([$frenos->id]);
        $this->assertSame([$cadena->id, $frenos->id], $hechos());
        $this->assertSame('Falta una pieza', $orden->fresh()->descripcion_problema);
        $this->assertSame(0, (int) $orden->fresh()->tiempo_reparacion);

        // Quitarla a propósito sí la quita
        $guardar([], ['incidencia_antes' => 'Falta una pieza']);
        $this->assertNull($orden->fresh()->descripcion_problema);
        $this->assertSame([$cadena->id, $frenos->id], $hechos());
    }

    /** @dataProvider zonas */
    public function test_una_orden_terminada_no_cambia_desde_una_pantalla_antigua(string $zona): void
    {
        $orden = $this->orden(['estado' => 'completada']);
        $componente = Component::factory()->create();
        DB::table('appointment_component')->insert(['appointment_id' => $orden->id, 'componente_id' => $componente->id, 'total_precio' => 10, 'horas_trabajo' => 30, 'checked' => true]);

        $this->put(route("$zona.updateReparacion", $orden), ['componentes' => [['id' => $componente->id, 'antes' => '1']]])->assertSessionHas('error');
        $this->put(route("$zona.updatedos", $orden), ['bike_id' => $orden->bike_id, 'componentes' => [$componente->id, Component::factory()->create()->id]])->assertSessionHas('error');
        $this->assertSame(1, DB::table('appointment_component')->where('checked', true)->count());
        $this->assertDatabaseCount('appointment_component', 1);

        // Y no se termina por un atajo que se salte los trabajos y el aviso
        $abierta = $this->orden();
        $this->put(route("$zona.updateEstado", $abierta), ['estado' => 'completada'])->assertSessionHas('error');
        $this->assertSame('en proceso', $abierta->fresh()->estado);
    }

    public function test_la_ficha_de_una_terminada_vuelve_a_su_pagina_del_historico(): void
    {
        $orden = $this->orden(['estado' => 'completada']);
        $pagina = route('appointments.historico', ['search' => 'orbea', 'page' => 3]);

        $this->get(route('appointments.show', ['appointment' => $orden->id, 'return_url' => $pagina]))->assertOk()
            ->assertSee('href="' . e($pagina) . '"', false)->assertDontSee('Quitar del taller');
        $this->get(route('appointments.show', $this->orden()))->assertOk()->assertSee('Quitar del taller');
    }

    public function test_el_historico_solo_encuentra_ordenes_completadas_que_coinciden(): void
    {
        $bici = fn (string $nombre) => Bike::factory()->create(['user_id' => $this->admin->id, 'nombre' => $nombre])->id;
        $buscada = $this->orden(['estado' => 'completada', 'bike_id' => $bici('Orbea Alma')]);
        $this->orden(['estado' => 'completada', 'bike_id' => $bici('Trek Marlin')]);
        $this->orden(['estado' => 'en proceso', 'bike_id' => $bici('Orbea Oiz')]);
        $cadena = Component::factory()->create(['nombre' => 'Cadena']);
        Appointment::all()->each(fn ($orden) => DB::table('appointment_component')->insert([
            'appointment_id' => $orden->id, 'componente_id' => $cadena->id, 'total_precio' => 0, 'horas_trabajo' => 0,
        ]));

        $ids = $this->get(route('appointments.historico', ['search' => 'Orbea']))->assertOk()
            ->viewData('completedAppointments')->pluck('id')->all();

        $this->assertSame([$buscada->id], $ids);
    }
}
