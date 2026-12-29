<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppCloudApiTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function webhook_de_meta_devuelve_el_challenge_con_token_valido()
    {
        config()->set('services.whatsapp.verify_token', 'token-de-prueba');

        $response = $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=token-de-prueba&hub.challenge=12345');

        $response->assertOk();
        $response->assertSeeText('12345');
    }

    /** @test */
    public function un_admin_puede_enviar_un_mensaje_de_prueba_por_whatsapp_cloud_api()
    {
        config()->set('services.whatsapp.access_token', 'token-permanente');
        config()->set('services.whatsapp.phone_number_id', '123456789');

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [
                    ['id' => 'wamid.test'],
                ],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('pruebas.whatsapp.send'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v23.0/123456789/messages'
                && $request->hasHeader('Authorization', 'Bearer token-permanente')
                && $request['messaging_product'] === 'whatsapp'
                && $request['to'] === '34637319765'
                && $request['type'] === 'text';
        });
    }

    /** @test */
    public function una_plantilla_con_boton_url_envia_el_componente_button_a_meta()
    {
        config()->set('services.whatsapp.access_token', 'token-permanente');
        config()->set('services.whatsapp.phone_number_id', '123456789');

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [
                    ['id' => 'wamid.test'],
                ],
            ], 200),
        ]);

        $service = new \App\Services\WhatsAppCloudApiService();

        $service->sendTemplateMessage(
            '34637319765',
            'presupuesto_reparacion',
            'es',
            ['super Admin', 'BH Quark'],
            ['link' => 'https://example.test/pdf', 'filename' => 'presupuesto.pdf'],
            [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => '0',
                'parameters' => [
                    ['type' => 'text', 'text' => 'https://example.test/confirmacion'],
                ],
            ]
        );

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return $request->url() === 'https://graph.facebook.com/v23.0/123456789/messages'
                && ($payload['template']['components'][0]['type'] ?? null) === 'header'
                && ($payload['template']['components'][1]['type'] ?? null) === 'body'
                && ($payload['template']['components'][2]['type'] ?? null) === 'button'
                && ($payload['template']['components'][2]['parameters'][0]['text'] ?? null) === 'https://example.test/confirmacion';
        });
    }

    /** @test */
    public function el_webhook_de_meta_acepta_status_failed_y_responde_ok()
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '2207697569983804',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.test',
                            'status' => 'failed',
                            'timestamp' => '1788804732',
                            'recipient_id' => '34637319765',
                            'errors' => [[
                                'code' => 131026,
                                'title' => 'Message Undeliverable',
                                'message' => 'No se pudo entregar el mensaje',
                            ]],
                        ]],
                    ],
                ]],
            ]],
        ];

        $response = $this->enviarWebhookFirmado($payload);

        $response->assertOk();
        $response->assertJson(['status' => 'ok']);
    }

    /** @test */
    public function el_webhook_guarda_mensajes_entrantes_en_el_inbox()
    {
        // En la ficha está sin el 34, como casi todos
        $cliente = User::factory()->create(['role' => 'user', 'telefono' => '637 31 97 65']);

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '2207697569983804',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'metadata' => [
                            'display_phone_number' => '34600111222',
                        ],
                        'messages' => [[
                            'id' => 'wamid.inbound',
                            'from' => '34637319765',
                            'type' => 'text',
                            'text' => [
                                'body' => 'Hola',
                            ],
                        ]],
                    ],
                ]],
            ]],
        ];

        $response = $this->enviarWebhookFirmado($payload);

        $response->assertOk();
        $this->assertDatabaseHas('whatsapp_messages', [
            'wa_id' => 'wamid.inbound',
            'from_phone' => '34637319765',
            'to_phone' => '34600111222',
            'direction' => 'inbound',
            'body' => 'Hola',
            'user_id' => $cliente->id,
        ]);

        // Si Meta repite el aviso, el mensaje no sale dos veces
        $this->enviarWebhookFirmado($payload)->assertOk();
        $this->assertDatabaseCount('whatsapp_messages', 1);
    }

    /** @test */
    public function el_webhook_rechaza_avisos_sin_firma_o_con_firma_falsa()
    {
        config()->set('services.whatsapp.app_secret', 'clave-de-prueba');
        $payload = ['object' => 'whatsapp_business_account', 'entry' => []];

        $this->postJson('/api/whatsapp/webhook', $payload)->assertForbidden();

        $this->postJson('/api/whatsapp/webhook', $payload, [
            'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', json_encode($payload), 'otra-clave'),
        ])->assertForbidden();

        // Firma auténtica, pero de otro contenido: el mensaje se ha manipulado.
        $this->postJson('/api/whatsapp/webhook', $payload, [
            'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', '{}', 'clave-de-prueba'),
        ])->assertForbidden();
    }

    /** @test */
    public function el_webhook_no_acepta_nada_si_falta_la_clave_secreta()
    {
        config()->set('services.whatsapp.app_secret', null);

        $this->postJson('/api/whatsapp/webhook', ['entry' => []], [
            'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', '{"entry":[]}', ''),
        ])->assertStatus(503);
    }

    /** @test */
    public function la_verificacion_del_webhook_falla_si_no_hay_token_configurado()
    {
        config()->set('services.whatsapp.verify_token', null);

        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.challenge=12345')->assertForbidden();
    }

    private function enviarWebhookFirmado(array $payload)
    {
        config()->set('services.whatsapp.app_secret', 'clave-de-prueba');

        return $this->postJson('/api/whatsapp/webhook', $payload, [
            'X-Hub-Signature-256' => 'sha256=' . hash_hmac('sha256', json_encode($payload), 'clave-de-prueba'),
        ]);
    }
}
