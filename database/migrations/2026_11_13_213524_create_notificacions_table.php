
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
        Schema::create('notificacions', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->string('titulo', 150);
            $table->text('mensaje');
            $table->timestamp('fecha_envio')->useCurrent();
            $table->timestamp('fecha_lectura')->nullable();

            // Creo la llave foránea para Users
            $table->unsignedBigInteger('usuario_id');

            $table->foreign('usuario_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para actividades_cuidado
            $table->unsignedBigInteger('actividad_cuidado_id')
                ->nullable();

            $table->foreign('actividad_cuidado_id')
                ->references('id')
                ->on('actividad_cuidados')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para aplicaciones_tratamiento
            $table->unsignedBigInteger('aplicacion_tratamiento_id')
                ->nullable();

            $table->foreign('aplicacion_tratamiento_id')
                ->references('id')
                ->on('aplicacion_tratamientos')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            // Creo la llave foránea para sugerencias de IA
            $table->unsignedBigInteger('sugerencia_ia_id')
                ->nullable();

            $table->foreign('sugerencia_ia_id')
                ->references('id')
                ->on('sugerencia_ias')
                ->onDelete('set null')
                ->onUpdate('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificacions');
    }
};
