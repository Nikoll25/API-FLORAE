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
        Schema::create('plant_cares', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->text('descripcion');
            $table->integer('frecuencia_dias')->nullable();
            // Evita repetir el mismo tipo de cuidado para una misma planta
            $table->unique( ['plant_id', 'tipo'],'uq_cuidado_planta_tipo');

            // Creo la llave foránea para Plants
            $table->unsignedBigInteger('plant_id');

            $table->foreign('plant_id')
                ->references('id')
                ->on('plants')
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
        Schema::dropIfExists('plant_cares');
    }
};
