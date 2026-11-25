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
        Schema::create('aplicacion_tratamientos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('duracion_dias');

            // Creo la llave foránea para Historial_plagas
            $table->unsignedBigInteger('historial_plaga_id');

            $table->foreign('historial_plaga_id')
                ->references('id')
                ->on('historial_plagas')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para Tratamientos
            $table->unsignedBigInteger('tratamiento_id');

            $table->foreign('tratamiento_id')
                ->references('id')
                ->on('tratamientos')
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
        Schema::dropIfExists('aplicacion_tratamientos');
    }
};
