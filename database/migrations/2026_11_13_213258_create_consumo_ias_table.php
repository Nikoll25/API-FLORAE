<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumo_ias', function (Blueprint $table) {
            $table->id();

            // Fecha en la que se consumieron los créditos
            $table->timestamp('fecha_consumo')->useCurrent();

            // Cantidad de créditos utilizados
            $table->integer('cantidad_creditos')->default(1);

            // Llave foránea del usuario
            $table->unsignedBigInteger('usuario_id');

            $table->foreign('usuario_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Suscripción utilizada para consumir los créditos
            $table->unsignedBigInteger('suscripcion_id')->nullable();

            $table->foreign('suscripcion_id')
                ->references('id')
                ->on('suscripcions')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumo_ias');
    }
};
