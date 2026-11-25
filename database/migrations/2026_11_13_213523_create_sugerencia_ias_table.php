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
        Schema::create('sugerencia_ias', function (Blueprint $table) {
            $table->id();
            // Tipo de sugerencia: planta o plaga
            $table->string('tipo', 20);
            $table->string('nombre_comun', 100);
            $table->string('nombre_cientifico', 150)->nullable();
            $table->text('descripcion')->nullable();
            // Estado de revisión
            $table->string('estado', 20)->default('pendiente');

            // Creo la llave foránea para Users
            // Administrador que revisó la sugerencia
            $table->unsignedBigInteger('administrador_id')->nullable();

            $table->foreign('administrador_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null')
                ->onUpdate('cascade');

            // Fecha en que se revisó la sugerencia
            $table->timestamp('fecha_revision')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sugerencia_ias');
    }
};
