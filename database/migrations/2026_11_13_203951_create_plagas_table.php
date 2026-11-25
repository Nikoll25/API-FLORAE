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
        Schema::create('plagas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_comun', 100);
            $table->string('nombre_cientifico', 150);
            $table->text('descripcion');
            // Síntomas principales
            $table->string('sintoma_1', 255);
            $table->string('sintoma_2', 255)->nullable();
            $table->string('sintoma_3', 255)->nullable();
            $table->string('sintoma_4', 255)->nullable();
            // Estado de la plaga en el catálogo
            $table->string('estado', 20)->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plagas');
    }
};
