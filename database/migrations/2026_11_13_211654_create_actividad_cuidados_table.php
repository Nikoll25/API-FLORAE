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
        Schema::create('actividad_cuidados', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_programada');
            $table->date('fecha_realizacion')->nullable();
            $table->string('estado', 20)->default('pendiente');

            // Creo la llave foránea para Plantas_jardin
            $table->unsignedBigInteger('planta_jardin_id');

            $table->foreign('planta_jardin_id')
                ->references('id')
                ->on('planta_jardins')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para plants_cares
            $table->unsignedBigInteger('plant_care_id');

            $table->foreign('plant_care_id')
                ->references('id')
                ->on('plant_cares')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('actividad_cuidados');
    }
};
