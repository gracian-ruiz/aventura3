<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_index_muestra_listado_de_usuarios(): void
    {
        $user = $this->adminUser();
        $response = $this->actingAs($user)->get(route('users.index'));
        $response->assertStatus(200);
    }

    public function test_store_crea_usuario_correctamente(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => 'Nuevo Usuario',
            'email'                 => 'nuevo@test.com',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'role'                  => 'user',
            'telefono'              => '600000000',
        ]);

        // De ahí a su ficha de bicicletas, que es lo siguiente
        $response->assertRedirect(route('users.bikes', User::where('email', 'nuevo@test.com')->sole()));
    }

    public function test_store_falla_con_email_duplicado(): void
    {
        $admin = $this->adminUser();
        User::factory()->create(['email' => 'duplicado@test.com']);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => 'Otro',
            'email'                 => 'duplicado@test.com',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'role'                  => 'user',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_update_modifica_usuario(): void
    {
        $admin  = $this->adminUser();
        $target = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)->put(route('users.update', $target), [
            'name'     => 'Nombre Cambiado',
            'email'    => $target->email,
            'role'     => 'user',
            'telefono' => '611111111',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['name' => 'Nombre Cambiado']);
    }

    public function test_destroy_elimina_usuario(): void
    {
        $admin  = $this->adminUser();
        $target = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)->delete(route('users.destroy', $target));

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_usuario_no_autenticado_es_redirigido(): void
    {
        $response = $this->get(route('users.index'));
        $response->assertRedirect('/login');
    }

    private function datos(User $user, array $extra = []): array
    {
        return array_merge(['name' => $user->name, 'email' => $user->email, 'role' => 'user', 'telefono' => '611111111'], $extra);
    }

    public function test_el_dni_es_opcional_al_crear_y_al_editar(): void
    {
        $admin = $this->adminUser();
        $alta = ['name' => 'Ana', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'role' => 'user', 'telefono' => '600000000'];

        $this->actingAs($admin)->post(route('users.store'), $alta + ['email' => 'sin@test.com', 'dni' => ''])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('users.store'), $alta + ['email' => 'con@test.com', 'dni' => ' 12345678z '])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'sin@test.com', 'dni' => null]);
        $this->assertDatabaseHas('users', ['email' => 'con@test.com', 'dni' => '12345678Z']);

        $user = User::where('email', 'con@test.com')->first();
        $this->actingAs($admin)->get(route('users.edit', $user))->assertOk()->assertSee('12345678Z');
        $this->actingAs($admin)->put(route('users.update', $user), $this->datos($user, ['dni' => 'X1234567L']));
        $this->assertSame('X1234567L', $user->fresh()->dni);
        $this->actingAs($admin)->put(route('users.update', $user), $this->datos($user, ['dni' => '']));
        $this->assertNull($user->fresh()->dni);
    }

    public function test_un_cliente_puede_no_tener_correo_ni_contrasena(): void
    {
        $admin = $this->adminUser();
        $alta = fn (array $extra) => $this->actingAs($admin)->post(route('users.store'), $extra + ['name' => 'Ana', 'role' => 'user', 'telefono' => '600000000', 'email' => '', 'password' => '', 'password_confirmation' => '']);

        $alta([])->assertSessionHasNoErrors();
        $alta(['name' => 'Luis'])->assertSessionHasNoErrors(); // dos sin correo no chocan entre sí
        $ana = User::where('name', 'Ana')->sole();
        $this->assertNull($ana->email);
        $this->assertFalse(Hash::check('', $ana->password));
        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('Luis');

        // Quitar un correo inventado también se puede
        $luis = User::where('name', 'Luis')->sole();
        $luis->update(['email' => 'luis@test.com']);
        $this->actingAs($admin)->put(route('users.update', $luis), $this->datos($luis, ['email' => '']))->assertSessionHasNoErrors();
        $this->assertNull($luis->fresh()->email);

        $alta(['telefono' => ''])->assertSessionHasErrors('telefono');
        $alta(['role' => 'taller'])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_la_contrasena_solo_cambia_si_se_escribe_una_nueva(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create(['role' => 'user', 'password' => Hash::make('antigua1')]);
        $url = route('users.update', $user);

        $this->actingAs($admin)->put($url, $this->datos($user, ['password' => '', 'password_confirmation' => '']))->assertSessionHasNoErrors();
        $this->actingAs($admin)->put($url, $this->datos($user, ['password' => 'nueva123', 'password_confirmation' => 'distinta']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->put($url, $this->datos($user, ['password' => '', 'password_confirmation' => 'nueva123']))->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('antigua1', $user->fresh()->password));

        $this->actingAs($admin)->put($url, $this->datos($user, ['password' => 'nueva123', 'password_confirmation' => 'nueva123']))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nueva123', $user->fresh()->password));
    }

    public function test_un_mecanico_no_puede_cambiar_la_contrasena_del_personal(): void
    {
        $mecanico = User::factory()->create(['role' => 'taller']);
        $admin = $this->adminUser();

        $this->actingAs($mecanico)->put(route('users.update', $admin), $this->datos($admin, ['password' => 'nueva123', 'password_confirmation' => 'nueva123']))->assertForbidden();
    }
}
