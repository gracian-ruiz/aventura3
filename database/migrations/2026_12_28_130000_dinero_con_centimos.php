<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Importes que se guardaban como números enteros: 12,50 € se quedaba en 13 € */
    private const COLUMNAS = [
        'appointments' => ['precio_total' => 'DECIMAL(10,2)', 'descuento' => 'DECIMAL(10,2)'],
        'appointment_component' => ['total_precio' => 'DECIMAL(10,2)', 'descuento' => 'DECIMAL(5,2)'], // el descuento es un %
        'components' => ['precio' => 'DECIMAL(10,2)'],
        'alquileres' => ['reserva_precio' => 'DECIMAL(10,2)'],
        'alquiler_material' => ['reserva_precio' => 'DECIMAL(10,2)'],
        'materials' => ['reserva_precio' => 'DECIMAL(10,2)'],
    ];

    public function up(): void
    {
        // SQLite (las pruebas) ya guarda decimales en estas columnas
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (self::COLUMNAS as $tabla => $columnas) {
            foreach ($columnas as $columna => $tipo) {
                $actual = DB::selectOne(
                    'select data_type as tipo, is_nullable as nulo, column_default as defecto from information_schema.columns
                     where table_schema = database() and table_name = ? and column_name = ?',
                    [$tabla, $columna]
                );
                if (! $actual || $actual->tipo === 'decimal') {
                    continue;
                }

                // Solo cambia el tipo: si admite vacío y su valor por defecto se quedan como estén
                $resto = ($actual->nulo === 'YES' ? 'NULL' : 'NOT NULL')
                    . (is_numeric($actual->defecto) ? " DEFAULT {$actual->defecto}" : '');
                DB::statement("ALTER TABLE `{$tabla}` MODIFY `{$columna}` {$tipo} {$resto}");
            }
        }
    }

    public function down(): void
    {
        // No se vuelve a números enteros: se perderían los céntimos ya guardados
    }
};
