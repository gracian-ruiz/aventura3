<?php

namespace App\Models\Concerns;

/** Buscador de los listados: cada palabra escrita tiene que aparecer en alguno de los datos */
trait BuscaPorPalabras
{
    /** Datos en los que se busca cada palabra */
    abstract protected function buscarPalabra($query, string $palabra): void;

    public function scopeBuscar($query, $texto)
    {
        foreach (preg_split('/\s+/', trim((string) $texto), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $query->where(fn ($q) => $this->buscarPalabra($q, $palabra));
        }

        return $query;
    }
}
