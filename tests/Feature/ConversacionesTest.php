<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Bike;
use App\Models\Component;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Los mensajes de WhatsApp de cada cliente, en su presupuesto, en su orden y en la bandeja */
class ConversacionesTest extends TestCase
{
    use RefreshDatabase;

    private function mensaje(string $sentido, string $telefono, string $texto, $cuando = null): WhatsAppMessage
    {
        $cuando ??= now();

        return WhatsAppMessage::create([
            'direction' => $sentido,
            'from_phone' => $sentido === 'inbound' ? $telefono : '34900000000',
            'to_phone' => $sentido === 'inbound' ? '34900000000' : $telefono,
            'message_type' => 'text',
            'body' => $texto,
            $sentido === 'inbound' ? 'received_at' : 'sent_at' => $cuando,
        ]);
    }

    /** @test */
    public function se_ve_la_conversacion_del_cliente_y_solo_la_suya()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cliente = User::factory()->create(['role' => 'user', 'telefono' => '600 111 222']);
        $bici = Bike::factory()->create(['user_id' => $cliente->id]);
        $cita = Appointment::create([
            'user_id' => $cliente->id, 'bike_id' => $bici->id, 'estado' => 'presupuesto', 'prioridad' => 'normal', 'estimacion_reparacion' => '', 'token_presupuesto' => 'secreto',
        ]);
        $suyo = $this->mensaje('inbound', '34600111222', 'Hola, soy el cliente');
        $this->mensaje('outbound', '600111222', 'Te contesto desde la tienda'); // guardado sin el 34
        $ajeno = $this->mensaje('inbound', '34600999888', 'Mensaje de otra persona');

        $this->actingAs($admin);
        foreach ([route('presupuestos.factura', $cita->id), "/citas/{$cita->id}/reparacion", route('whatsapp.show', '34600111222')] as $pagina) {
            $this->get($pagina)->assertOk()
                ->assertSee('Hola, soy el cliente')->assertSee('Te contesto desde la tienda')->assertDontSee('Mensaje de otra persona');
        }
        $this->assertTrue($suyo->fresh()->is_read, 'Al abrir la conversación queda leída');
        $this->assertFalse($ajeno->fresh()->is_read);
    }

    /** @test */
    public function la_ventana_de_24_horas_cuenta_desde_el_ultimo_mensaje_del_cliente()
    {
        $this->travelTo(now()->startOfSecond());
        $motivo = fn (string $telefono = '34600111222') => WhatsAppMessage::ventana($telefono)['reason'];

        $this->assertSame('no_phone', $motivo(''));
        $this->mensaje('outbound', '34600111222', 'Lo que escribe la tienda no abre la ventana');
        $this->assertSame('no_inbound', $motivo());
        $this->mensaje('inbound', '34600111222', 'Ayer', now()->subHours(25));
        $this->assertSame('expired', $motivo());
        $this->mensaje('inbound', '600111222', 'Hoy', now()->subHours(23));
        $ventana = WhatsAppMessage::ventana('34600111222');
        $this->assertSame([true, 'open', 3600], [$ventana['is_open'], $ventana['reason'], $ventana['seconds_remaining']]);
    }

    /** @test */
    public function si_whatsapp_no_acepta_la_foto_se_avisa_y_no_se_da_por_enviado()
    {
        Storage::fake('local');
        config(['services.whatsapp.access_token' => 'x', 'services.whatsapp.phone_number_id' => '1']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'fallo']], 500)]);

        $this->actingAs(User::factory()->create(['role' => 'taller']))->from('/whatsapp/34600111222')
            ->post(route('whatsapp.template', '34600111222'), [
                'template_key' => 'comversacion_problema_taller', 'issue_area' => 'el freno', 'customer_reply_request' => 'si lo cambiamos',
                'template_image' => UploadedFile::fake()->image('freno.jpg'),
            ])->assertRedirect('/whatsapp/34600111222')->assertSessionHas('error');
        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    /** Mensaje recibido con un archivo, tal y como lo manda Meta */
    private function recibido(string $clase, array $archivo, string $texto = ''): WhatsAppMessage
    {
        $mensaje = $this->mensaje('inbound', '34600111222', $texto);
        $mensaje->update(['message_type' => $clase, 'payload' => ['type' => $clase, $clase => $archivo + ['id' => 'meta-1']]]);

        return $mensaje;
    }

    /** @test */
    public function se_ven_las_fotos_se_oyen_los_audios_y_no_se_abre_ningun_documento_solo()
    {
        $foto = $this->recibido('image', ['mime_type' => 'image/jpeg'], '[imagen] Mira el freno');
        $audio = $this->recibido('audio', ['mime_type' => 'audio/ogg; codecs=opus'], '[audio]');
        $video = $this->recibido('video', ['mime_type' => 'video/mp4'], '[video] ');
        $documento = $this->recibido('document', ['mime_type' => 'application/pdf', 'filename' => 'factura.pdf'], '[documento] factura.pdf');

        $this->actingAs(User::factory()->create(['role' => 'taller']))->get(route('whatsapp.show', '34600111222'))->assertOk()
            ->assertSee('<img src="' . route('whatsapp.media', $foto) . '"', false)->assertSee('Mira el freno')->assertDontSee('[imagen]')
            ->assertSee('<audio controls preload="none" src="' . route('whatsapp.media', $audio) . '"', false)
            ->assertSee('<video controls preload="none" src="' . route('whatsapp.media', $video) . '"', false)
            ->assertSee('href="' . route('whatsapp.media', $documento) . '"', false)->assertSee('Abrir factura.pdf')
            ->assertDontSee('<iframe', false);
        $this->get(route('whatsapp.index'))->assertSee('Documento: factura.pdf');
    }

    /** @test */
    public function los_archivos_se_piden_a_meta_una_sola_vez_y_una_pagina_web_no_se_abre_aqui()
    {
        Storage::fake('local');
        config(['services.whatsapp.access_token' => 'x']);
        Http::fake(['graph.facebook.com/*' => Http::response(['url' => 'https://meta.example/archivo']), 'meta.example/*' => Http::response('contenido')]);
        $this->actingAs(User::factory()->create(['role' => 'taller']));

        $foto = $this->recibido('image', ['mime_type' => 'image/jpeg']);
        $this->get(route('whatsapp.media', $foto))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('whatsapp.media', $foto))->assertOk();
        Http::assertSentCount(2); // la dirección y el archivo, solo la primera vez

        $pagina = $this->recibido('document', ['mime_type' => 'text/html', 'filename' => 'presupuesto/enero.html']);
        $respuesta = $this->get(route('whatsapp.media', $pagina))->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertStringStartsWith('attachment', $respuesta->headers->get('Content-Disposition'));
        $dibujo = $this->recibido('document', ['mime_type' => 'image/svg+xml', 'filename' => 'dibujo.svg']);
        $this->assertStringStartsWith('attachment', $this->get(route('whatsapp.media', $dibujo))->headers->get('Content-Disposition'));

        // Un mensaje sin archivo no tiene nada que enseñar
        $this->get(route('whatsapp.media', $this->mensaje('inbound', '34600111222', 'Hola')))->assertNotFound();
    }

    /** @test */
    public function se_ve_si_cada_mensaje_ha_llegado_y_por_que_no()
    {
        $enviar = function (string $id, string $texto, array $avisos, ?int $error = null) {
            $this->mensaje('outbound', '34600111222', $texto)->update(['wa_id' => $id]);
            foreach ($avisos as $aviso) {
                $this->mensaje('outbound', '34600111222', $aviso)->update(['wa_id' => $id, 'message_type' => 'status', 'status' => $aviso, 'payload' => ['errors' => [['code' => $error]]]]);
            }
        };
        $enviar('a', 'Este lo ha leído', ['sent', 'delivered', 'read']);
        $enviar('b', 'Este no le ha llegado', ['sent', 'failed'], 131026);
        $this->actingAs(User::factory()->create(['role' => 'taller']));

        $chat = fn (string $firma = '') => $this->get(route('whatsapp.show', ['phone' => '34600111222', 'partial' => 1, 'firma' => $firma]));
        $chat()->assertOk()->assertSeeInOrder(['Este no le ha llegado', 'No entregado', 'Comprueba que el teléfono', 'Este lo ha leído', 'Leído']);

        // La página pregunta cada 5 segundos: sin nada nuevo no se vuelve a montar la conversación
        $firma = WhatsAppMessage::firma('34600111222');
        $chat($firma)->assertNoContent();
        $nuevo = $this->mensaje('inbound', '34600111222', 'Hola de nuevo');
        $chat($firma)->assertOk()->assertSee('Hola de nuevo')->assertSee('data-abierta="1"', false);
        $this->assertFalse($nuevo->fresh()->is_read);
        $this->get(route('whatsapp.show', ['phone' => '34600111222', 'partial' => 1, 'leer' => 1]))->assertOk();
        $this->assertTrue($nuevo->fresh()->is_read, 'Con la conversación abierta, lo que llega queda leído');
    }

    /** @test */
    public function insistir_desde_el_chat_recuerda_el_presupuesto_que_tiene_sin_contestar()
    {
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        config(['services.whatsapp.access_token' => 'x', 'services.whatsapp.phone_number_id' => '1']);
        $cliente = User::factory()->create(['role' => 'user', 'name' => 'Ana', 'telefono' => '600111222']);
        $bici = Bike::factory()->create(['user_id' => $cliente->id, 'marca' => 'Orbea', 'nombre' => 'Alma']);
        $crear = fn (string $estado) => Appointment::create([
            'user_id' => $cliente->id, 'bike_id' => $bici->id, 'estado' => $estado, 'prioridad' => 'normal', 'estimacion_reparacion' => '', 'token_presupuesto' => 'secreto' . Appointment::count(),
        ]);
        $trabajo = ['componente_id' => Component::factory()->create()->id, 'horas_trabajo' => 30, 'total_precio' => 20, 'precio_material' => 0, 'descuento' => 0, 'texto' => ''];
        $sinTrabajos = $crear('presupuesto');
        ($enTaller = $crear('en proceso'))->guardarTrabajos([$trabajo]);
        $chat = route('whatsapp.show', '34600111222');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get($chat)->assertOk()->assertDontSee('Insistir presupuesto');

        ($pendiente = $crear('presupuesto'))->guardarTrabajos([$trabajo]);
        $this->get($chat)->assertOk()->assertSee("Insistir presupuesto {$pendiente->id}")
            ->assertDontSee("Insistir presupuesto {$sinTrabajos->id}")->assertDontSee("Insistir presupuesto {$enTaller->id}");

        // Lleva el nombre, la bici y el enlace, que es lo que pide la plantilla
        $this->from($chat)->post(route('presupuesto.reenviar', [$cliente->id, $pendiente->id]))->assertRedirect($chat)->assertSessionHas('success');
        Http::assertSentCount(1);
        Http::assertSent(function ($peticion) use ($pendiente) {
            $partes = collect($peticion['template']['components'])->keyBy('type');

            return $peticion['template']['name'] === 'repetir_envio_presupuesto'
                && array_column($partes['body']['parameters'], 'text') === ['Ana', 'Orbea Alma']
                && str_contains($partes['button']['parameters'][0]['text'], "{$pendiente->id}?token={$pendiente->token_presupuesto}");
        });
    }

    /** @test */
    public function al_contestar_quedan_leidos_sus_mensajes()
    {
        config(['services.whatsapp.access_token' => 'x', 'services.whatsapp.phone_number_id' => '1']);
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid']]])]);
        $suyo = $this->mensaje('inbound', '34600111222', '¿Está ya?');
        $otro = $this->mensaje('inbound', '34600999888', 'Otra persona');

        $this->actingAs(User::factory()->create(['role' => 'taller']))
            ->post(route('whatsapp.reply', '34600111222'), ['body' => 'Mañana'], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertTrue($suyo->fresh()->is_read);
        $this->assertFalse($otro->fresh()->is_read);
    }

    /** @test */
    public function se_avisa_de_los_clientes_a_los_que_no_les_ha_llegado_el_whatsapp()
    {
        $cliente = User::factory()->create(['role' => 'user', 'name' => 'Ana Sin Aviso', 'telefono' => '600111222']);
        $bici = Bike::factory()->create(['user_id' => $cliente->id]);
        $orden = fn (string $estado) => Appointment::create([
            'user_id' => $cliente->id, 'bike_id' => $bici->id, 'estado' => $estado, 'prioridad' => 'normal', 'estimacion_reparacion' => '', 'presupuesto_enviado' => true,
        ]);
        $enviar = function (Appointment $orden, string $id, string $aviso) {
            $this->mensaje('outbound', '34600111222', 'Plantilla')->update(['wa_id' => $id, 'message_type' => 'template', 'appointment_id' => $orden->id]);
            $this->mensaje('outbound', '34600111222', $aviso)->update(['wa_id' => $id, 'message_type' => 'status', 'status' => $aviso, 'appointment_id' => $orden->id]);
        };
        [$terminada, $presupuesto, $bien] = [$orden('completada'), $orden('presupuesto'), $orden('presupuesto')];
        $presupuesto->guardarTrabajos([[
            'componente_id' => \App\Models\Component::factory()->create()->id, 'horas_trabajo' => 30, 'total_precio' => 20, 'precio_material' => 0, 'descuento' => 0, 'texto' => '',
        ]]);
        $enviar($terminada, 'a', 'failed');
        $enviar($presupuesto, 'b', 'failed');
        // Falló, pero al reenviarlo llegó
        $enviar($bien, 'c', 'failed');
        $enviar($bien, 'd', 'delivered');

        // Falló en un aparato del cliente, pero le llegó a otro con el mismo mensaje
        $movil = $orden('completada');
        $enviar($movil, 'e', 'failed');
        $this->mensaje('outbound', '34600111222', 'read')->update(['wa_id' => 'e', 'message_type' => 'status', 'status' => 'read']);
        $this->assertCount(0, WhatsAppMessage::noEntregados([$movil->id]));
        $this->assertSame('Leído', WhatsAppMessage::entregas(WhatsAppMessage::where('wa_id', 'e')->get())['e']['estado']);
        $movil->delete();

        $this->assertEqualsCanonicalizing([$terminada->id, $presupuesto->id], WhatsAppMessage::noEntregados([$terminada->id, $presupuesto->id, $bien->id])->all());

        $this->actingAs(User::factory()->create(['role' => 'taller']));
        $lista = $this->get(route('presupuestos.index'))->assertOk();
        $this->assertSame(1, substr_count($lista->getContent(), 'WhatsApp no entregado'));
        $this->get(route('presupuestos.factura', $presupuesto->id))->assertOk()->assertSee('WhatsApp no entregado');
        $this->get(route('appointments.historico'))->assertOk()->assertSee('WhatsApp no entregado');

        // Sale en las dos zonas hasta que alguien apunta que ya le ha llamado
        $fecha = $terminada->fresh()->updated_at;
        $this->travel(2)->days();
        foreach (['appointments.index', 'mecanico.index'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('Ana Sin Aviso')->assertSee('Hay que llamar');
        }
        $this->patch(route('appointments.avisado', $terminada))->assertSessionHas('success');
        $this->get(route('appointments.index'))->assertDontSee('Ana Sin Aviso');
        $this->get(route('appointments.historico'))->assertDontSee('WhatsApp no entregado');
        $this->assertEquals($fecha, $terminada->fresh()->updated_at);
    }
}
