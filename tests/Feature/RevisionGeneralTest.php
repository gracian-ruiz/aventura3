<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Bike;
use App\Models\Component;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RevisionGeneralTest extends TestCase
{
    use RefreshDatabase;

    private function orden(User $cliente, array $datos = [], array $bici = []): Appointment
    {
        return Appointment::create($datos + [
            'bike_id' => Bike::factory()->create($bici + ['user_id' => $cliente->id])->id,
            'user_id' => $cliente->id,
            'estado' => 'en proceso',
            'prioridad' => 'normal',
            'estimacion_reparacion' => '',
        ]);
    }

    public function test_mi_perfil_muestra_sus_formularios_con_el_menu_de_cada_uno(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'taller']))->get('/profile')->assertOk()
            ->assertSee('update_password_current_password')->assertSee('Cambiar contraseña')->assertSee('Presupuestos');

        $this->actingAs(User::factory()->create(['role' => 'user']))->get('/profile')->assertOk()
            ->assertSee('update_password_current_password')->assertDontSee('Presupuestos')->assertDontSee('Ir a Alquiler');
    }

    public function test_un_cliente_ve_el_estado_de_todas_sus_bicis(): void
    {
        $cliente = User::factory()->create(['role' => 'user']);
        $primera = $this->orden($cliente, ['estado' => 'completada']);
        Appointment::create(['bike_id' => $primera->bike_id, 'user_id' => $cliente->id, 'estado' => 'en proceso', 'prioridad' => 'normal', 'estimacion_reparacion' => '']);
        $this->orden($cliente, ['estado' => 'pendiente']);

        $bicis = $this->actingAs($cliente)->get(route('cliente.perfil'))->assertOk()->viewData('bikes');

        $this->assertSame([['en proceso'], ['pendiente']], $bicis->map(fn ($bici) => $bici->appointments->pluck('estado')->values()->all())->all());
    }

    public function test_la_bandeja_agrupa_por_cliente_y_ensena_el_ultimo_mensaje_real(): void
    {
        $ana = User::factory()->create(['name' => 'Ana', 'role' => 'user', 'telefono' => '600 111 222']);
        Bike::factory()->create(['user_id' => $ana->id, 'nombre' => 'Vieja']);
        Bike::factory()->create(['user_id' => $ana->id, 'nombre' => 'Nueva']);
        $mensaje = fn (array $datos) => WhatsAppMessage::create($datos + ['from_phone' => '34600111222', 'to_phone' => '34999', 'direction' => 'inbound', 'message_type' => 'text', 'received_at' => now()]);
        $mensaje(['body' => 'Hola', 'received_at' => now()->subHour()]);
        $mensaje(['body' => 'failed', 'message_type' => 'status', 'direction' => 'outbound', 'from_phone' => '34999', 'to_phone' => '34600111222', 'received_at' => null, 'sent_at' => now()]);
        $mensaje(['body' => 'Otro', 'from_phone' => '34600999888', 'received_at' => now()->subDay()]);

        DB::enableQueryLog();
        $chats = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('whatsapp.index'))->assertOk()->assertSee('No se pudo entregar')->viewData('conversations');

        $this->assertLessThan(20, count(DB::getQueryLog()));
        $this->assertSame(['Ana', '34600999888'], $chats->pluck('display_name')->all());
        $this->assertSame('Hola', $chats[0]['last_message']->body);
        $this->assertSame('Nueva', $chats[0]['bike']->nombre);
        $this->assertSame(1, $chats[0]['unread_count']);
    }

    public function test_ficha_y_finalizar_muestran_lo_necesario_en_las_dos_pantallas(): void
    {
        $mecanico = User::factory()->create(['role' => 'taller', 'name' => 'Mecánico Uno']);
        $cliente = User::factory()->create(['role' => 'user', 'name' => 'Cliente Uno']);
        $orden = $this->orden($cliente);
        foreach ([['Frenos', true], ['Cadena', false]] as [$nombre, $hecho]) {
            DB::table('appointment_component')->insert([
                'appointment_id' => $orden->id, 'componente_id' => Component::factory()->create(['nombre' => $nombre])->id,
                'total_precio' => 40, 'precio_material' => 10, 'descuento' => 10, 'horas_trabajo' => 15,
                'checked' => $hecho, 'usuario_taller_id' => $hecho ? $mecanico->id : null,
            ]);
        }

        foreach (['appointments', 'mecanico'] as $zona) {
            $this->actingAs($mecanico)->get(route("$zona.show", $orden))->assertOk()
                ->assertSee('Cliente Uno')->assertSee('Mecánico Uno')->assertSee('45,00 €')->assertSee('90,00 €');
            $this->get(route("$zona.confirmCompletion", $orden))->assertOk()
                ->assertSee('Falta 1 trabajo')->assertSee(route("$zona.complete", $orden->id));
        }
    }

    public function test_los_calendarios_no_ejecutan_codigo_puesto_en_un_nombre(): void
    {
        $cliente = User::factory()->create(['role' => 'user', 'name' => '<img src=x onerror=alert(1)>']);
        $this->orden($cliente, ['calendario' => now()->toDateString(), 'fecha_asignada' => now()->toDateString()]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['calendario-citas', 'calendario-asignado'] as $ruta) {
            $titulo = $this->get(route($ruta))->assertOk()->viewData('eventos')[0]['title'];
            $this->assertStringNotContainsString('<img', $titulo);
            $this->assertStringContainsString('&lt;img', $titulo);
        }
    }

    public function test_los_errores_salen_en_espanol(): void
    {
        $this->from('/login')->post('/login', ['email' => 'nadie@test.com', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
        $this->get('/no-existe')->assertNotFound()->assertSee('No encontramos esta página');
        $this->actingAs(User::factory()->create(['role' => 'taller']))->get(route('components.create'))
            ->assertForbidden()->assertSee('Solo un administrador puede hacer esto.');
    }
}
