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
        Schema::create('historial_plagas', function (Blueprint $table) {
            $table->id();
            // Creo la llave foránea para Plagas_jardin
            $table->unsignedBigInteger('plaga_jardin_id');

            $table->foreign('plaga_jardin_id')
                ->references('id')
                ->on('plaga_jardins')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Fecha en la que se detectó la plaga
            $table->timestamp('fecha_deteccion')->useCurrent();

            // Fecha en la que se erradicó la plaga
            $table->timestamp('fecha_erradicacion')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_plagas');
    }
};
