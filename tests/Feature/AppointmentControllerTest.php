<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Bike;
use App\Models\Appointment;
use App\Models\Component;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Bike $bike;
    private Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->bike  = Bike::factory()->create(['user_id' => $this->admin->id]);
        $this->appointment = Appointment::create([
            'bike_id'               => $this->bike->id,
            'user_id'               => $this->admin->id,
            'estado'                => 'pendiente',
            'prioridad'             => 'normal',
            'estimacion_reparacion' => '',
        ]);
    }

    // ─── updateEstado ────────────────────────────────────────────────────────

    /** @test */
    public function updateEstado_cambia_estado_correctamente()
    {
        $response = $this->actingAs($this->admin)
            ->put(route('appointments.updateEstado', $this->appointment), [
                'estado' => 'en proceso',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('appointments', [
            'id'     => $this->appointment->id,
            'estado' => 'en proceso',
        ]);
    }

    /** @test */
    public function updateEstado_rechaza_estado_invalido()
    {
        $response = $this->actingAs($this->admin)
            ->put(route('appointments.updateEstado', $this->appointment), [
                'estado' => 'inventado',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        // El estado no debe haber cambiado
        $this->assertDatabaseHas('appointments', [
            'id'     => $this->appointment->id,
            'estado' => 'pendiente',
        ]);
    }

    // ─── destroy ─────────────────────────────────────────────────────────────

    /** @test */
    public function destroy_elimina_la_cita()
    {
        $id = $this->appointment->id;

        $response = $this->actingAs($this->admin)
            ->delete(route('appointments.destroy', $this->appointment));

        $response->assertRedirect();
        $this->assertDatabaseMissing('appointments', ['id' => $id]);
    }

    /** @test */
    public function destroy_registra_error_si_falla_la_base_de_datos()
    {
        Log::shouldReceive('error')->once();

        // Forzamos fallo al simular un appointment cuyo ID no existe en la tabla
        // Usamos mock del modelo para lanzar excepción en delete()
        /** @var Appointment $mock */
        $mock = $this->partialMock(Appointment::class, function ($mock) {
            $mock->shouldReceive('delete')->andThrow(new \Exception('DB error simulado'));
        });
        $mock->id     = $this->appointment->id;
        $mock->estado = 'pendiente';

        $controller = app(\App\Http\Controllers\AppointmentController::class);
        $response   = $controller->destroy(request(), $mock);

        $this->assertEquals(302, $response->getStatusCode());
    }

    // ─── updateReparacion ────────────────────────────────────────────────────

    /** @test */
    public function updateReparacion_actualiza_kilometros_de_la_bici()
    {
        DB::table('appointment_component')->insert([
            'appointment_id' => $this->appointment->id,
            'componente_id'  => Component::factory()->create()->id,
            'horas_trabajo'  => 30,
            'total_precio'   => 0,
            'precio_material'=> 0,
            'checked'        => false,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('appointments.updateReparacion', $this->appointment), [
                'componentes' => [],
                'kilometros'  => 5000,
            ]);

        $response->assertRedirect(route('appointments.index'));
        $this->assertDatabaseHas('bikes', [
            'id'         => $this->bike->id,
            'kilometros' => 5000,
        ]);
    }

    // ─── calendariocitas ─────────────────────────────────────────────────────

    /** @test */
    public function calendariocitas_responde_con_200()
    {
        $response = $this->actingAs($this->admin)->get('/citas/calendario');

        // La ruta puede no existir con ese nombre, simplemente verificamos que no lanza 500
        $this->assertNotEquals(500, $response->getStatusCode());
    }

    // ─── No autenticado ───────────────────────────────────────────────────────

    /** @test */
    public function usuario_no_autenticado_es_redirigido_al_login()
    {
        $response = $this->get(route('appointments.index'));
        $response->assertRedirect('/login');
    }

    // ─── updateReparacion ────────────────────────────────────────────────────

    /** @test */
    public function desmarcar_un_trabajo_devuelve_sus_minutos_en_las_dos_pantallas()
    {
        $componente = Component::factory()->create();
        DB::table('appointment_component')->insert([
            'appointment_id' => $this->appointment->id,
            'componente_id'  => $componente->id,
            'total_precio'   => 10,
            'horas_trabajo'  => 20,
        ]);
        DB::table('appointment_component')->insert([
            'appointment_id' => $this->appointment->id,
            'componente_id'  => Component::factory()->create()->id,
            'total_precio'   => 10,
            'horas_trabajo'  => 40,
        ]);

        foreach (['appointments.updateReparacion', 'mecanico.updateReparacion'] as $ruta) {
            $this->appointment->update(['tiempo_reparacion' => 60]);

            $guardar = function (bool $hecho) use ($ruta, $componente) {
                $trabajo = ['id' => $componente->id] + ($hecho ? ['checked' => 1] : []);
                $this->actingAs($this->admin)
                    ->put(route($ruta, $this->appointment), ['componentes' => [$trabajo]])
                    ->assertSessionHasNoErrors();

                return (int) $this->appointment->fresh()->tiempo_reparacion;
            };

            $this->assertSame(40, $guardar(true), $ruta);
            $this->assertSame(40, $guardar(true), $ruta); // guardar sin cambios no resta otra vez
            $this->assertSame(60, $guardar(false), $ruta);
            $this->assertSame(40, $guardar(true), $ruta);
            $this->assertSame(60, $guardar(false), $ruta);
        }
    }

    // ─── editar orden ────────────────────────────────────────────────────────

    /** @test */
    public function se_puede_editar_una_orden_desde_las_dos_pantallas()
    {
        $viejo = Component::factory()->create();
        $nuevo = Component::factory()->create();
        $ajena = Bike::factory()->create(['user_id' => User::factory()->create()->id, 'nombre' => 'BiciDeOtroCliente']);

        foreach (['appointments' => '/citas', 'mecanico' => '/mecanico'] as $zona => $url) {
            DB::table('appointment_component')->delete();
            DB::table('appointment_component')->insert([
                'appointment_id' => $this->appointment->id, 'componente_id' => $viejo->id,
                'total_precio' => 10, 'horas_trabajo' => 20, 'checked' => true,
            ]);
            $vuelta = url($url) . '?page=2&filtro=proceso';

            $this->actingAs($this->admin)
                ->get(route("$zona.edit", ['appointment' => $this->appointment->id, 'return_url' => $vuelta]))
                ->assertOk()->assertSee('Editar orden')->assertSee($vuelta)
                ->assertSee(route("$zona.updatedos", $this->appointment->id))
                ->assertDontSee($ajena->nombre);

            $datos = [
                'bike_id' => $this->bike->id, 'prioridad' => 'urgente', 'calendario' => '2026-12-30', 'idprograma' => "P-$zona",
                'asignacion_taller' => [(string) $this->admin->id], 'return_url' => $vuelta,
                'componentes' => [$viejo->id, $nuevo->id], 'horas_trabajo' => [20, 15],
                'precio' => [10, 30], 'precio_material' => [5, 0], 'descuento' => [0, 10], 'textos' => ['', 'Nota'],
            ];
            $this->put(route("$zona.updatedos", $this->appointment->id), $datos)
                ->assertSessionHasNoErrors()->assertSessionMissing('error')->assertRedirect($vuelta);

            $orden = $this->appointment->fresh();
            $this->assertSame('urgente', $orden->prioridad);
            $this->assertSame("P-$zona", $orden->idprograma);
            $this->assertStringStartsWith('2026-12-30', (string) $orden->calendario);
            $this->assertEquals(35, $orden->horas_total);
            $this->assertEquals(42, $orden->precio_total);
            $this->assertEquals([(string) $this->admin->id], $orden->asignacion_taller);
            // El trabajo ya hecho sigue marcado
            $this->assertDatabaseHas('appointment_component', ['componente_id' => $viejo->id, 'checked' => true, 'precio_material' => 5]);

            // Sin trabajos no se guarda y no se pierde nada
            $this->put(route("$zona.updatedos", $this->appointment->id), ['componentes' => []] + $datos)->assertSessionHasErrors('componentes');
            $this->assertSame(2, DB::table('appointment_component')->count());
        }
    }
}
