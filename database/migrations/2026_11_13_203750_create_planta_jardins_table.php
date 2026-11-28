<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planta_jardins', function (Blueprint $table) {
            $table->id();

            // Llave foránea para jardines
            $table->unsignedBigInteger('jardin_id');

            $table->foreign('jardin_id')
                ->references('id')
                ->on('jardins')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Llave foránea para plantas
            $table->unsignedBigInteger('planta_id');

            $table->foreign('planta_id')
                ->references('id')
                ->on('plants')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Nombre personalizado del ejemplar
            $table->string('alias', 100)->nullable();

            // Fecha en que se agregó la planta
            $table->timestamp('fecha_agregada')->useCurrent();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planta_jardins');
    }
};
