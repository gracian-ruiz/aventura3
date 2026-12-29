<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Un cliente puede no tener correo: así no hay que inventarse uno */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('users', fn (Blueprint $table) => $table->string('email')->nullable()->change());

            return;
        }

        // Todo igual que estaba, salvo que ahora admite vacío. No se toca ningún dato.
        $columna = DB::selectOne("SHOW FULL COLUMNS FROM users WHERE Field = 'email'");
        DB::statement("ALTER TABLE users MODIFY email {$columna->Type} COLLATE {$columna->Collation} NULL");
    }

    /** Sin vuelta atrás: habría clientes sin correo */
    public function down(): void
    {
    }
};
