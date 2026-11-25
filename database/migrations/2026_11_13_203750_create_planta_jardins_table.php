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
        Schema::create('planta_jardins', function (Blueprint $table) {
            $table->id();
            // Creo la llave foránea para Jardines
            $table->unsignedBigInteger('jardin_id');

            $table->foreign('jardin_id')
                ->references('id')
                ->on('jardins')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para Plants
            $table->unsignedBigInteger('planta_id');

            $table->foreign('planta_id')
                ->references('id')
                ->on('plants')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Fecha en que se agregó la planta
            $table->timestamp('fecha_agregada')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planta_jardins');
    }
};
