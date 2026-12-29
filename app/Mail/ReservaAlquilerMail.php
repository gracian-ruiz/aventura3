<?php

namespace App\Mail;

use App\Models\Material;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Confirmación de una reserva hecha en la web: la recibe el cliente, con copia a la tienda */
class ReservaAlquilerMail extends Mailable
{
    use Queueable, SerializesModels;

    public $alquiler;
    public $usuario;
    public $bicicletas;
    public $observaciones;

    public function __construct($alquiler, $usuario, $bicicletas, $observaciones)
    {
        $this->alquiler = $alquiler;
        $this->usuario = $usuario;
        $this->observaciones = $observaciones;
        $this->bicicletas = collect($bicicletas)->map(fn ($bici) => $bici + [
            'tipo_bonito' => Material::TIPOS[$bici['tipo'] === 'ninos' ? 'niños' : $bici['tipo']] ?? $bici['tipo'],
        ])->all();
    }

    public function build()
    {
        return $this->subject('Confirmación de reserva de bicicletas')
                    ->bcc(['aventurabikepk@gmail.com'])
                    ->view('emails.reserva2');
    }
}
