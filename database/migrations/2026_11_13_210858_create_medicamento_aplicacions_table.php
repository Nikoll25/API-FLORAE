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
        Schema::create('medicamento_aplicacions', function (Blueprint $table) {
            $table->id();
             // Creo la llave foránea para aplicaciones_tratamiento
            $table->unsignedBigInteger('aplicacion_tratamiento_id');

            $table->foreign('aplicacion_tratamiento_id')
                ->references('id')
                ->on('aplicacion_tratamientos')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para Medicamentos
            $table->unsignedBigInteger('medicamento_id');

            $table->foreign('medicamento_id')
                ->references('id')
                ->on('medicamentos')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Evita repetir el mismo medicamento
            // en una misma aplicación de tratamiento
            $table->unique(['aplicacion_tratamiento_id', 'medicamento_id'],'uq_medicamento_aplicacion');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicamento_aplicacions');
    }
};
