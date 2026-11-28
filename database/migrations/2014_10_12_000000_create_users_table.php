<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // Llave foránea para roles
            $table->unsignedBigInteger('role_id');

            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Información personal
            $table->string('nombre', 100);
            $table->string('email', 150)->unique();
            $table->string('password', 255);
            $table->string('imagen_url')->nullable();
            $table->string('imagen_public_id')->nullable();

            // Verificación del correo electrónico
            $table->timestamp('email_verificado_en')->nullable();

            // Aceptación de términos y condiciones
            $table->timestamp('terminos_aceptados_en')->nullable();
            $table->string('version_terminos', 20)->nullable();

            // Estado de la cuenta
            $table->string('estado', 20)->default('activa');

            // Administrador que creó la cuenta
            $table->unsignedBigInteger('creado_por')->nullable();

            $table->foreign('creado_por')
                ->references('id')
                ->on('users')
                ->onDelete('set null')
                ->onUpdate('cascade');

            // Fecha de registro
            $table->timestamp('fecha_registro')->useCurrent();

            // Preferencias de notificaciones
            $table->boolean('notificaciones_cuidados')->default(true);
            $table->boolean('notificaciones_tratamientos')->default(true);

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
