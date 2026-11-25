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
        Schema::create('suscripcions', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_inicio');
            $table->date('fecha_vencimiento');
            // Estado de la suscripción
            $table->string('estado', 20)->default('activa');

            // Creo la llave foránea para Users
            $table->unsignedBigInteger('usuario_id');

            $table->foreign('usuario_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para planes
            $table->unsignedBigInteger('plan_id');

            $table->foreign('plan_id')
                ->references('id')
                ->on('plans')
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
        Schema::dropIfExists('suscripcions');
    }
};
