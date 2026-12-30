<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La web se puede instalar en el móvil */
class InstalableTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function las_pantallas_enlazan_lo_necesario_y_los_iconos_existen()
    {
        $this->get('/login')->assertOk()->assertSee('manifest.webmanifest')->assertSee('sw.js');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['appointments.index', 'material.index'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('manifest.webmanifest');
        }

        $datos = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($datos['icons'] as $icono) {
            [$ancho, $alto] = getimagesize(public_path($icono['src']));
            $this->assertSame($icono['sizes'], "{$ancho}x{$alto}");
        }
        $this->assertFileExists(public_path('sin-conexion.html'));
    }
}
