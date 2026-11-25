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
        Schema::create('plaga_jardins', function (Blueprint $table) {
            $table->id();
            // Creo la llave foránea para Plantas_jardin
            $table->unsignedBigInteger('planta_jardin_id');

            $table->foreign('planta_jardin_id')
                ->references('id')
                ->on('planta_jardins')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para Plagas
            $table->unsignedBigInteger('plaga_id');

            $table->foreign('plaga_id')
                ->references('id')
                ->on('plagas')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Estado de la plaga en la planta
            $table->string('estado', 20)->default('activa');

            // Evita registrar dos veces la misma plaga
            // para un mismo ejemplar de planta
            $table->unique(
                ['planta_jardin_id', 'plaga_id'],
                'uq_plaga_planta_jardin'
            );
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plaga_jardins');
    }
};
