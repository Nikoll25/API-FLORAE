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
        Schema::create('medicamento_tratamientos', function (Blueprint $table) {
            $table->id();
            // Creo la llave foránea para Tratamientos
            $table->unsignedBigInteger('tratamiento_id');

            $table->foreign('tratamiento_id')
                ->references('id')
                ->on('tratamientos')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para Medicamentos
            $table->unsignedBigInteger('medicamento_id');

            $table->foreign('medicamento_id')
                ->references('id')
                ->on('medicamentos')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Evita repetir el mismo medicamento dentro de un tratamiento
            $table->unique(
                ['tratamiento_id', 'medicamento_id'],
                'uq_medicamento_tratamiento'
            );
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicamento_tratamientos');
    }
};
