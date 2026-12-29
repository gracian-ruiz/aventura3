<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sin el DNI a mano había que escribir «-», «--», «---»… porque no puede repetirse. Ahora se deja vacío. */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('usuarios_alquiler', fn (Blueprint $table) => $table->string('dni')->nullable()->change());

            return;
        }

        // Todo igual que estaba, salvo que ahora admite vacío. No se toca ningún dato.
        $columna = DB::selectOne("SHOW FULL COLUMNS FROM usuarios_alquiler WHERE Field = 'dni'");
        DB::statement("ALTER TABLE usuarios_alquiler MODIFY dni {$columna->Type} COLLATE {$columna->Collation} NULL");
    }

    /** Sin vuelta atrás: habría clientes sin DNI */
    public function down(): void
    {
    }
};
