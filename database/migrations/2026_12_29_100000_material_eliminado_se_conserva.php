<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** El material eliminado deja de verse, pero se conserva para los alquileres en los que salió */
    public function up(): void
    {
        Schema::table('materials', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('materials', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
