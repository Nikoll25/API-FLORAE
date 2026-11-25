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
        Schema::create('imagen_plantas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_archivo', 150);
            $table->string('ruta', 255);
            $table->string('public_id', 255);

            // Indica si es la imagen principal
            $table->boolean('es_principal')->default(false);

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
        Schema::dropIfExists('imagen_plantas');
    }
};
