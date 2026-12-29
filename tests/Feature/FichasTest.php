<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Bike;
use App\Models\Component;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Usuarios, bicis, componentes y revisiones: guardar, avisar de los errores y no borrar lo que está en uso */
class FichasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
    }

    private function orden(Bike $bici, string $estado): Appointment
    {
        return Appointment::create([
            'bike_id' => $bici->id, 'user_id' => $bici->user_id, 'estado' => $estado, 'prioridad' => 'normal', 'estimacion_reparacion' => '',
        ]);
    }

    public function test_se_anade_una_bici_sin_kilometros_y_del_ano_que_viene(): void
    {
        $cliente = User::factory()->create(['role' => 'user']);
        $datos = ['nombre' => 'Alma', 'marca' => 'Orbea', 'anio_modelo' => date('Y') + 1, 'kilometros' => ''];

        $this->post(route('users.bikes.store', $cliente), $datos)->assertRedirect(route('users.bikes', $cliente))->assertSessionHasNoErrors();
        $this->post(route('bikes.store'), ['user_id' => $cliente->id] + $datos)->assertRedirect(route('bikes.index'))->assertSessionHasNoErrors();
        $this->assertSame([0, 0], Bike::pluck('kilometros')->map(fn ($km) => (int) $km)->all());

        // Si algo falla se explica y no se pierde lo escrito
        $this->followingRedirects()->from(route('bikes.create'))->post(route('bikes.store'), ['anio_modelo' => 1800] + $datos)
            ->assertSee('Revisa estos datos')->assertSee('value="Orbea"', false);
    }

    public function test_no_se_borra_un_cliente_ni_una_bici_con_trabajos_sin_terminar(): void
    {
        $bici = Bike::factory()->create(['user_id' => User::factory()->create(['role' => 'user'])->id]);
        $orden = $this->orden($bici, 'en proceso');

        $this->delete(route('bikes.destroy', $bici))->assertSessionHas('error');
        $this->delete(route('users.destroy', $bici->user_id))->assertSessionHas('error');
        $this->assertModelExists($bici);
        $this->assertDatabaseHas('users', ['id' => $bici->user_id]);

        $orden->update(['estado' => 'completada']);
        $this->delete(route('bikes.destroy', $bici))->assertSessionHas('success');
        $this->delete(route('users.destroy', $bici->user_id))->assertSessionHas('success');
        $this->get(route('appointments.historico'))->assertOk()->assertSee('Sin bicicleta');
    }

    public function test_un_administrador_no_puede_borrarse_ni_quitarse_el_rol(): void
    {
        $this->delete(route('users.destroy', $this->admin))->assertSessionHas('error');
        $this->get(route('users.edit', $this->admin))->assertOk()->assertSee('Administrador')->assertDontSee('<select id="role"', false);
        $this->put(route('users.update', $this->admin), ['name' => 'Nuevo', 'email' => $this->admin->email, 'telefono' => '600', 'role' => 'user'])->assertSessionHasNoErrors();
        $this->assertSame(['Nuevo', 'admin'], [$this->admin->fresh()->name, $this->admin->fresh()->role]);
    }

    public function test_no_se_borra_un_componente_usado(): void
    {
        $bici = Bike::factory()->create();
        [$enOrden, $enRevision, $libre] = Component::factory()->count(3)->create();
        DB::table('appointment_component')->insert(['appointment_id' => $this->orden($bici, 'completada')->id, 'componente_id' => $enOrden->id, 'total_precio' => 10, 'horas_trabajo' => 5]);
        Revision::factory()->create(['bike_id' => $bici->id, 'componente_id' => $enRevision->id]);

        $this->delete(route('components.destroy', $enOrden))->assertSessionHas('error');
        $this->delete(route('components.destroy', $enRevision))->assertSessionHas('error');
        $this->delete(route('components.destroy', $libre))->assertSessionHas('success');
        $this->assertSame(2, Component::count());
    }

    public function test_un_componente_guarda_centimos_y_no_exige_descripcion(): void
    {
        $datos = ['nombre' => 'Cable', 'fecha_revision' => 90, 'hora_taller' => 10, 'precio' => '12.50'];
        $this->post(route('components.store'), $datos)->assertSessionHasNoErrors()->assertRedirect(route('components.index'));
        $this->assertEquals(12.5, Component::sole()->precio);
        $this->get(route('components.edit', Component::sole()))->assertOk()->assertSee('value="12.5"', false);

        $this->followingRedirects()->from(route('components.create'))->post(route('components.store'), ['precio' => 'x'] + $datos)
            ->assertSee('Revisa estos datos')->assertSee('value="Cable"', false);
    }

    public function test_anadir_revisiones_desde_su_formulario(): void
    {
        $bici = Bike::factory()->create();
        $cadena = Component::factory()->create(['fecha_revision' => 90]);
        $frenos = Component::factory()->create(['fecha_revision' => 30]);
        $this->get(route('bikes.revisions.create', $bici))->assertOk()->assertSee('name="componentes[]"', false);

        $datos = ['componentes' => [$cadena->id, $frenos->id], 'fecha_revision' => '2026-12-01', 'descripcion' => 'Cambio', 'tipo_fecha' => 'fija', 'from' => 'user_bikes'];
        $this->post(route('bikes.revisions.store', $bici), $datos)
            ->assertSessionHasNoErrors()->assertRedirect(route('bikes.revisions.index', ['bike' => $bici->id, 'from' => 'user_bikes']));
        // El intervalo del componente son días
        $proximas = Revision::pluck('proxima_revision', 'componente_id')->map(fn ($fecha) => substr($fecha, 0, 10));
        $this->assertSame(['2027-03-01', '2026-12-31'], [$proximas[$cadena->id], $proximas[$frenos->id]]);

        $this->post(route('bikes.revisions.store', $bici), ['tipo_fecha' => 'opcional'] + $datos)->assertSessionHasErrors('proxima_revision');
        $this->post(route('bikes.revisions.store', $bici), ['componentes' => ['']] + $datos)->assertSessionHasErrors();

        $revision = Revision::first();
        $this->get(route('bikes.revisions.edit', [$bici, $revision]))->assertOk()->assertSee('name="proxima_revision"', false);
        $this->put(route('bikes.revisions.update', [$bici, $revision]), ['componente_id' => $frenos->id, 'fecha_revision' => '2026-12-02', 'descripcion' => 'Otra', 'proxima_revision' => '2027-01-15'])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('2027-01-15', $revision->fresh()->proxima_revision);
    }

    public function test_los_listados_ensenan_primero_lo_ultimo_y_buscan_por_mas_datos(): void
    {
        $ana = User::factory()->create(['role' => 'user', 'name' => 'Ana Ruiz', 'telefono' => '600 111 222', 'dni' => '12345678Z']);
        $bici = Bike::factory()->create(['user_id' => $ana->id, 'marca' => 'Orbea', 'nombre' => 'Alma']);
        Bike::factory()->create(['marca' => 'Trek', 'nombre' => 'Marlin']);

        foreach (['ruiz ana', '600111222', '600 111', '12345678z'] as $texto) {
            $this->assertSame([$ana->id], $this->get(route('users.index', ['search' => $texto]))->viewData('users')->pluck('id')->all(), $texto);
        }
        $this->assertSame(User::max('id'), $this->get(route('users.index'))->viewData('users')->first()->id);
        $this->assertSame(['Marlin', 'Alma'], $this->get(route('bikes.index'))->viewData('bikes')->pluck('nombre')->all());
        foreach (['orbea alma', 'ruiz'] as $texto) {
            $this->assertSame([$bici->id], $this->get(route('bikes.index', ['search' => $texto]))->assertSee('Ana Ruiz')->viewData('bikes')->pluck('id')->all(), $texto);
        }
    }

    public function test_el_boton_de_recordatorios_dice_lo_que_ha_pasado(): void
    {
        $this->get(route('enviar.recordatorios'))->assertSessionHas('success', 'Hoy no hay ningún recordatorio que enviar.');

        // Toca hoy, pero sin servicio de mensajes configurado no puede salir
        config(['services.twilio.sid' => null, 'services.twilio.token' => null]);
        Revision::factory()->create(['componente_id' => Component::factory()->create(['fecha_preaviso' => 5])->id, 'proxima_revision' => today()->addDays(5)->toDateString()]);
        $this->get(route('enviar.recordatorios'))->assertRedirect(route('avisos.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('avisos_enviados', 0);
    }

    public function test_las_ordenes_se_ven_aunque_falte_la_bici(): void
    {
        $orden = $this->orden(Bike::factory()->create(), 'pendiente');
        $orden->update(['asignacion_taller' => ['1'], 'calendario' => now()->toDateString()]);
        DB::table('bikes')->delete();

        foreach (['appointments.index', 'mecanico.index', 'calendario-asignado', 'calendario-citas', 'presupuestos.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }
    }
}
