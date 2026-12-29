<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_no_se_puede_borrar_la_cuenta_con_trabajo_en_marcha_ni_siendo_personal(): void
    {
        $cliente = User::factory()->create(['role' => 'user']);
        $bici = \App\Models\Bike::factory()->create(['user_id' => $cliente->id]);
        \App\Models\Appointment::create(['user_id' => $cliente->id, 'bike_id' => $bici->id, 'estado' => 'pendiente', 'prioridad' => 'normal', 'estimacion_reparacion' => '']);

        foreach ([$cliente, User::factory()->create(['role' => 'admin'])] as $usuario) {
            $this->actingAs($usuario)->from('/profile')->delete('/profile', ['password' => 'password'])->assertRedirect('/profile')->assertSessionHas('error');
            $this->assertModelExists($usuario);
        }
    }

    public function test_el_cliente_puede_cambiar_su_telefono(): void
    {
        $user = User::factory()->create(['role' => 'user', 'telefono' => '600000000']);
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'telefono' => '611 222 333'])->assertSessionHasNoErrors();
        $this->assertSame('611 222 333', $user->fresh()->telefono);
    }
}
