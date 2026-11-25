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
        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->text('descripcion');
            $table->integer('duracion_dias');
            $table->string('estado', 20)->default('activo');
            // Pasos del tratamiento
            $table->string('paso_1', 255);
            $table->string('paso_2', 255)->nullable();
            $table->string('paso_3', 255)->nullable();
            $table->string('paso_4', 255)->nullable();
            $table->string('paso_5', 255)->nullable();

            // Creo la llave foránea para Plagas
            $table->unsignedBigInteger('plaga_id');

            $table->foreign('plaga_id')
                ->references('id')
                ->on('plagas')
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
        Schema::dropIfExists('tratamientos');
    }
};
