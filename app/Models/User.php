<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'nombre',
        'email',
        'password',
        'imagen_url',
        'imagen_public_id',
        'estado',
        'creado_por',
        'fecha_registro',
        'notificaciones_cuidados',
        'notificaciones_tratamientos',
        'terminos_aceptados_en',
        'version_terminos',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verificado_en' => 'datetime',
        'password' => 'hashed',
        'fecha_registro' => 'datetime',
        'notificaciones_cuidados' => 'boolean',
        'notificaciones_tratamientos' => 'boolean',
        'terminos_aceptados_en' => 'datetime',
    ];

    // Relación con el rol
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // Jardín personal del usuario
    public function jardin()
    {
        return $this->hasOne(Jardin::class);
    }

    // Suscripciones del usuario
    public function suscripciones()
    {
        return $this->hasMany(Suscripcion::class, 'usuario_id');
    }

    // Notificaciones del usuario
    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'usuario_id');
    }

    // Consumos del asistente de IA
    public function consumosIa()
    {
        return $this->hasMany(ConsumoIa::class, 'usuario_id');
    }

    // Sugerencias revisadas como administrador
    public function sugerenciasRevisadas()
    {
        return $this->hasMany(SugerenciaIa::class, 'administrador_id');
    }

    // Administrador que creó esta cuenta
    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    // Usuarios creados por este administrador
    public function usuariosCreados()
    {
        return $this->hasMany(User::class, 'creado_por');
    }

    // Comprobar si la cuenta está activa
    public function estaActivo(): bool
    {
        return $this->estado === 'activa';
    }

    // Comprobar si el usuario suspendió su cuenta voluntariamente
    public function suspensionVoluntaria(): bool
    {
        return $this->estado === 'susp_voluntaria';
    }

    // Comprobar si un administrador suspendió la cuenta
    public function suspensionAdministrativa(): bool
    {
        return $this->estado === 'suspendida';
    }

    // Comprobar si el usuario puede reactivar su cuenta
    public function puedeReactivarse(): bool
    {
        return $this->suspensionVoluntaria();
    }

    // Comprobar si el usuario es administrador
    public function esAdministrador(): bool
    {
        return strtolower($this->role?->nombre ?? '') === 'administrador';
    }
}
