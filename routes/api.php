
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\ImagenPlantaController;
use App\Http\Controllers\PlantCareController;
use App\Http\Controllers\JardinController;
use App\Http\Controllers\PlantaJardinController;
use App\Http\Controllers\ActividadCuidadoController;
use App\Http\Controllers\PlagaController;
use App\Http\Controllers\ImagenPlagaController;
use App\Http\Controllers\TratamientoController;
use App\Http\Controllers\PlagaJardinController;
use App\Http\Controllers\AplicacionTratamientoController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\MedicamentoAplicacionController;
use App\Http\Controllers\HistorialPlagaController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\AsistenteIAController;
use App\Http\Controllers\SugerenciaIaController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ConsumoIaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecuperarPasswordController;

// Registro e inicio de sesión
Route::post('/register', [AuthController::class, 'register'])->name('api.v1.auth.register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.v1.auth.login');
Route::post('/cuenta/reactivar', [AuthController::class, 'reactivarCuenta'])->middleware('throttle:5,1')->name('api.v1.auth.reactivar');
// Recuperación de contraseña
Route::post('/recuperar-password', [RecuperarPasswordController::class, 'solicitarEnlace'])->middleware('throttle:5,1');
Route::post('/restablecer-password', [RecuperarPasswordController::class, 'restablecerPassword'])->middleware('throttle:5,1');

// Catálogo público de plantas
Route::get('/plant', [PlantController::class, 'index'])->name('api.v1.plant.index');
Route::get('/plant/{id}', [PlantController::class, 'show'])->name('api.v1.plant.show');

// Catálogo público de cuidados
Route::get('/plant/{plantId}/cuidados', [PlantCareController::class, 'index'])->name('api.v1.plantcare.index');
Route::get('/plantcare/{id}', [PlantCareController::class, 'show'])->name('api.v1.plantcare.show');

// Catálogo público de plagas
Route::get('/plagas', [PlagaController::class, 'publicIndex'])->name('api.v1.plagas.index');
Route::get('/plagas/{id}', [PlagaController::class, 'publicShow'])->name('api.v1.plagas.show');

// Catálogo público de tratamientos
Route::get('/tratamientos', [TratamientoController::class, 'publicIndex'])->name('api.v1.tratamientos.index');
Route::get('/tratamientos/{id}', [TratamientoController::class, 'publicShow'])->name('api.v1.tratamientos.show');

// Catálogo público de medicamentos
Route::get('/medicamentos', [MedicamentoController::class, 'index']);
Route::get('/medicamentos/{id}', [MedicamentoController::class, 'show']);

// Rutas para usuarios autenticados
Route::middleware('auth:sanctum')->group(function () {

    // Autenticación
    Route::get('/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
    Route::put('/perfil', [AuthController::class, 'actualizarPerfil']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Perfil del usuario
    Route::put('/profile', [UserController::class, 'update'])->name('api.v1.user.update');
    Route::post('/profile', [UserController::class, 'update'])->name('api.v1.user.updatePhoto');
    Route::put('/profile/password', [AuthController::class, 'cambiarPassword'])->name('api.v1.user.changePassword');
    Route::delete('/profile', [UserController::class, 'destroy'])->name('api.v1.user.destroy');
    Route::post('/cuenta/suspender', [AuthController::class, 'suspenderCuenta']);

    // Notificaciones del usuario
    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::get('/notificaciones/sin-leer', [NotificacionController::class, 'sinLeer']);
    Route::patch('/notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas']);
    Route::patch('/notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);

    // Preferencias de notificaciones
    Route::get('/notificaciones/preferencias', [NotificacionController::class, 'preferencias']);
    Route::put('/notificaciones/preferencias', [NotificacionController::class, 'actualizarPreferencias']);

    // Asistente de inteligencia artificial
    Route::post('/asistente/consultar', [AsistenteIAController::class, 'consultar'])
        ->middleware('throttle:10,1');

    // Jardín personal
    Route::get('/jardin', [JardinController::class, 'show'])->name('api.v1.jardin.show');

    // Plantas del jardín
    Route::get('/jardin/plantas', [PlantaJardinController::class, 'index']);
    Route::post('/jardin/plantas', [PlantaJardinController::class, 'store']);
    Route::get('/jardin/plantas/{id}', [PlantaJardinController::class, 'show']);
    Route::patch('/jardin/plantas/{id}/alias', [PlantaJardinController::class, 'actualizarAlias']);
    Route::delete('/jardin/plantas/{id}', [PlantaJardinController::class, 'destroy']);

    // Actividades de cuidado
    Route::get('/actividades', [ActividadCuidadoController::class, 'index']);
    Route::get('/actividades/fecha', [ActividadCuidadoController::class, 'porFecha']);
    Route::get('/jardin/plantas/{plantaJardinId}/actividades', [ActividadCuidadoController::class, 'porPlanta']);
    Route::patch('/actividades/{id}/completar', [ActividadCuidadoController::class, 'completar']);

    // Plagas del jardín
    Route::get('/jardin/plagas', [PlagaJardinController::class, 'index']);
    Route::post('/jardin/plagas', [PlagaJardinController::class, 'store']);
    Route::get('/jardin/plagas/{id}', [PlagaJardinController::class, 'show']);
    Route::patch('/jardin/plagas/{id}/erradicar', [PlagaJardinController::class, 'erradicar']);
    Route::patch('/jardin/plagas/{id}/reactivar', [PlagaJardinController::class, 'reactivar']);

    // Historial de plagas
    Route::get('/jardin/historial-plagas', [HistorialPlagaController::class, 'index']);
    Route::get('/jardin/plagas/{plagaJardinId}/historial', [HistorialPlagaController::class, 'porPlaga']);
    Route::get('/jardin/historial-plagas/{id}', [HistorialPlagaController::class, 'show']);

    // Tratamientos del jardín
    Route::get('/jardin/tratamientos', [AplicacionTratamientoController::class, 'index']);
    Route::post('/jardin/tratamientos', [AplicacionTratamientoController::class, 'store']);
    Route::get('/jardin/tratamientos/{id}', [AplicacionTratamientoController::class, 'show']);

    // Medicamentos aplicados en los tratamientos
    Route::get('/jardin/tratamientos/{aplicacionId}/medicamentos', [MedicamentoAplicacionController::class, 'index']);
    Route::post('/jardin/medicamentos', [MedicamentoAplicacionController::class, 'store']);
    Route::delete('/jardin/medicamentos/{id}', [MedicamentoAplicacionController::class, 'destroy']);

    // Planes disponibles
    Route::get('/planes', [PlanController::class, 'index']);
    Route::get('/planes/{id}', [PlanController::class, 'show'])->whereNumber('id');

    // Suscripciones del usuario
    Route::get('/suscripciones/actual', [SuscripcionController::class, 'actual']);
    Route::get('/suscripciones', [SuscripcionController::class, 'index']);
    Route::post('/suscripciones/contratar', [SuscripcionController::class, 'contratar']);
    Route::post('/suscripciones/renovar', [SuscripcionController::class, 'renovar']);
    // Pagos del usuario
    Route::get('/pagos', [PagoController::class, 'index']);
    Route::get('/pagos/{id}', [PagoController::class, 'show'])->whereNumber('id');
    // Créditos del asistente de IA
    Route::get('/creditos', [ConsumoIaController::class, 'index']);
});

// Rutas para administradores
Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    Route::get('/admin/dashboard', [DashboardController::class, 'index']);

    // Administración de plantas
    Route::get('/admin/plant', [PlantController::class, 'adminIndex'])->name('api.v1.plant.adminIndex');
    Route::get('/admin/plant/{id}', [PlantController::class, 'adminShow'])->name('api.v1.plant.adminShow');
    Route::post('/plant', [PlantController::class, 'store'])->name('api.v1.plant.store');
    Route::put('/plant/{plant}', [PlantController::class, 'update'])->name('api.v1.plant.update');
    Route::patch('/plant/{plant}', [PlantController::class, 'update'])->name('api.v1.plant.patch');
    Route::patch('/plant/{plant}/suspend', [PlantController::class, 'suspend'])->name('api.v1.plant.suspend');
    Route::patch('/plant/{plant}/activate', [PlantController::class, 'activate'])->name('api.v1.plant.activate');
    Route::delete('/plant/{plant}', [PlantController::class, 'destroy'])->name('api.v1.plant.destroy');

    // Imágenes de plantas
    Route::prefix('plant/{plantId}/imagenes')->group(function () {
        Route::get('/', [ImagenPlantaController::class, 'index'])->name('api.v1.imagenplanta.index');
        Route::post('/', [ImagenPlantaController::class, 'store'])->name('api.v1.imagenplanta.store');
        Route::patch('/{imagenId}/principal', [ImagenPlantaController::class, 'principal'])->name('api.v1.imagenplanta.principal');
        Route::delete('/{imagenId}', [ImagenPlantaController::class, 'destroy'])->name('api.v1.imagenplanta.destroy');
    });

    // Administración de cuidados
    Route::post('/plantcare', [PlantCareController::class, 'store'])->name('api.v1.plantcare.store');
    Route::put('/plantcare/{plantCare}', [PlantCareController::class, 'update'])->name('api.v1.plantcare.update');
    Route::patch('/plantcare/{plantCare}', [PlantCareController::class, 'update'])->name('api.v1.plantcare.patch');
    Route::delete('/plantcare/{plantCare}', [PlantCareController::class, 'destroy'])->name('api.v1.plantcare.destroy');

    // Administración de plagas
    Route::get('/admin/plagas', [PlagaController::class, 'index'])->name('api.v1.plagas.adminIndex');
    Route::get('/admin/plagas/{id}', [PlagaController::class, 'show'])->name('api.v1.plagas.adminShow');
    Route::post('/plagas', [PlagaController::class, 'store'])->name('api.v1.plagas.store');
    Route::put('/plagas/{id}', [PlagaController::class, 'update'])->name('api.v1.plagas.update');
    Route::patch('/plagas/{id}', [PlagaController::class, 'update'])->name('api.v1.plagas.patch');
    Route::patch('/plagas/{id}/suspender', [PlagaController::class, 'suspender'])->name('api.v1.plagas.suspender');
    Route::patch('/plagas/{id}/reactivar', [PlagaController::class, 'reactivar'])->name('api.v1.plagas.reactivar');
    Route::delete('/plagas/{id}', [PlagaController::class, 'destroy'])->name('api.v1.plagas.destroy');

    // Imágenes de plagas
    Route::prefix('plagas/{plagaId}/imagenes')->group(function () {
        Route::get('/', [ImagenPlagaController::class, 'index'])->name('api.v1.imagenplaga.index');
        Route::post('/', [ImagenPlagaController::class, 'store'])->name('api.v1.imagenplaga.store');
        Route::patch('/{imagenId}/principal', [ImagenPlagaController::class, 'principal'])->name('api.v1.imagenplaga.principal');
        Route::delete('/{imagenId}', [ImagenPlagaController::class, 'destroy'])->name('api.v1.imagenplaga.destroy');
    });

    // Administración de tratamientos
    Route::get('/admin/tratamientos', [TratamientoController::class, 'index'])->name('api.v1.tratamientos.adminIndex');
    Route::get('/admin/tratamientos/{id}', [TratamientoController::class, 'show'])->name('api.v1.tratamientos.adminShow');
    Route::post('/tratamientos', [TratamientoController::class, 'store'])->name('api.v1.tratamientos.store');
    Route::put('/tratamientos/{id}', [TratamientoController::class, 'update'])->name('api.v1.tratamientos.update');
    Route::patch('/tratamientos/{id}', [TratamientoController::class, 'update'])->name('api.v1.tratamientos.patch');
    Route::patch('/tratamientos/{id}/suspender', [TratamientoController::class, 'suspender'])->name('api.v1.tratamientos.suspender');
    Route::patch('/tratamientos/{id}/reactivar', [TratamientoController::class, 'reactivar'])->name('api.v1.tratamientos.reactivar');
    Route::delete('/tratamientos/{id}', [TratamientoController::class, 'destroy'])->name('api.v1.tratamientos.destroy');

    // Administración de medicamentos
    Route::post('/medicamentos', [MedicamentoController::class, 'store']);
    Route::put('/medicamentos/{id}', [MedicamentoController::class, 'update']);
    Route::delete('/medicamentos/{id}', [MedicamentoController::class, 'destroy']);
    Route::patch('/medicamentos/{id}/suspender', [MedicamentoController::class, 'suspender']);
    Route::patch('/medicamentos/{id}/activar', [MedicamentoController::class, 'activar']);
    Route::get('/admin/medicamentos', [MedicamentoController::class, 'adminIndex']);

    // Administración de usuarios
    Route::get('/admin/users', [UserController::class, 'index'])->name('api.v1.user.index');
    Route::get('/admin/users/{id}', [UserController::class, 'show'])->name('api.v1.user.show');
    Route::post('/admin/users', [UserController::class, 'store'])->name('api.v1.user.store');
    Route::patch('/admin/users/{id}/suspend', [UserController::class, 'suspend'])->name('api.v1.user.suspend');
    Route::patch('/admin/users/{id}/activate', [UserController::class, 'activate'])->name('api.v1.user.activate');

    // Administración de sugerencias de IA
    Route::get('/admin/sugerencias-ia', [SugerenciaIaController::class, 'index'])->name('api.v1.sugerencias.index');
    Route::get('/admin/sugerencias-ia/{id}', [SugerenciaIaController::class, 'show'])->name('api.v1.sugerencias.show');
    Route::get('/admin/sugerencias-ia/{id}/aceptar', [SugerenciaIaController::class, 'aceptar'])->name('api.v1.sugerencias.aceptar');
    Route::patch('/admin/sugerencias-ia/{id}/rechazar', [SugerenciaIaController::class, 'rechazar'])->name('api.v1.sugerencias.rechazar');

    // Administración de planes
    Route::get('/admin/planes', [PlanController::class, 'adminIndex']);
    Route::put('/admin/planes/{id}', [PlanController::class, 'update']);

    // Administración de suscripciones
    Route::get('/admin/suscripciones', [SuscripcionController::class, 'adminIndex']);
    Route::get('/admin/suscripciones/{id}', [SuscripcionController::class, 'adminShow'])->whereNumber('id');

    // Administración de pagos
    Route::get('/admin/pagos', [PagoController::class, 'adminIndex']);
    Route::get('/admin/pagos/{id}', [PagoController::class, 'adminShow'])->whereNumber('id');
});
