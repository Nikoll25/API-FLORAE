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
        Schema::create('imagen_plagas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_archivo', 150);
            $table->string('ruta', 255);
            // Indica si es la imagen principal
            $table->boolean('es_principal')->default(false);
            $table->string('public_id', 255);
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
        Schema::dropIfExists('imagen_plagas');
    }
};
