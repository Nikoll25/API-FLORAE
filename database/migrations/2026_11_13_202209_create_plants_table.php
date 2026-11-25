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
        Schema::create('plants', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_comun', 100);
            $table->string('nombre_cientifico', 150)->unique();
            $table->text('descripcion');
            $table->string('origen', 100);
            $table->string('tipo', 50);
            $table->string('clima', 50);
            $table->string('size', 50);
            // Estado de la planta en el catálogo
            $table->string('estado', 20)->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plants');
    }
};
