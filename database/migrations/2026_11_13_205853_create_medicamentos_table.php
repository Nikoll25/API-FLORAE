<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medicamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->text('descripcion');
            $table->text('instrucciones');
            // Imagen del medicamento
            $table->string('imagen', 255)->nullable();
            // Estado en el catálogo
            $table->string('estado', 20)->default('activo');
            // Dosis y frecuencia de aplicación
            $table->string('dosis', 100);
            $table->string('frecuencia', 100);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicamentos');
    }
};
