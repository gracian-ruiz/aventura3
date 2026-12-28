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
