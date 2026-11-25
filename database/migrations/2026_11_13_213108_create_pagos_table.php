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
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->decimal('monto', 10, 2);
            $table->string('metodo_pago', 50);
            $table->string('referencia_pago', 150)->unique();
            $table->timestamp('fecha_pago')->useCurrent();

             // Creo la llave foránea para suscripciones
            $table->unsignedBigInteger('suscripcion_id');

            $table->foreign('suscripcion_id')
                ->references('id')
                ->on('suscripcions')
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
        Schema::dropIfExists('pagos');
    }
};
