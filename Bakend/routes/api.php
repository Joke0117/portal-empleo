<?php

use Illuminate\Support\Facades\Route;

// --- IMPORTACIÓN DE CONTROLADORES ---

// Módulo Egresados
use Modules\PortalEmpleo\Http\Controllers\Egresados\HojaVidaController;
use Modules\PortalEmpleo\Http\Controllers\Egresados\BusquedaVacanteController;
use Modules\PortalEmpleo\Http\Controllers\Egresados\PostulacionController;

// Módulo Empresas
use Modules\PortalEmpleo\Http\Controllers\Empresas\EmpresaRegistroController;
use Modules\PortalEmpleo\Http\Controllers\Empresas\EmpresaPerfilController;
use Modules\PortalEmpleo\Http\Controllers\Empresas\VacanteController;
use Modules\PortalEmpleo\Http\Controllers\Empresas\PostulanteController;
use Modules\PortalEmpleo\Http\Controllers\Empresas\BusquedaOferenteController;
use Modules\PortalEmpleo\Http\Controllers\Empresas\ProgramaController;
use Modules\PortalEmpleo\Http\Controllers\Empresas\ItemsController;

// Módulo Empleo (Prestador)
use Modules\PortalEmpleo\Http\Controllers\Empleo\ModeracionController;
use Modules\PortalEmpleo\Http\Controllers\Empleo\RemisionController;
use Modules\PortalEmpleo\Http\Controllers\Empleo\OrientacionController;
use Modules\PortalEmpleo\Http\Controllers\Empleo\ExportacionController;
use Modules\PortalEmpleo\Http\Controllers\Empleo\ReporteController;
use Modules\PortalEmpleo\Http\Controllers\Empleo\CatalogoController;
use Modules\PortalEmpleo\Http\Controllers\Empleo\PostulacionPrestadorController;

// Controlador general del portal (rutas públicas)
use Modules\PortalEmpleo\Http\Controllers\PortalEmpleoController;

// ---------------------------------------------------------------------
// --- RUTAS PÚBLICAS Y SIN AUTENTICACIÓN ---
// ---------------------------------------------------------------------

// Ruta principal del portal
Route::get('/portal-empleo', [PortalEmpleoController::class, 'index']);

// ---------------------------------------------------------------------
// --- RUTAS PROTEGIDAS POR MIDDLEWARE (api.auth) ---
// ---------------------------------------------------------------------

Route::middleware('api.auth')->group(function () {

    // ------------------------------------
    // --- RUTAS PARA EGRESADOS ---
    // ------------------------------------
    Route::prefix('egresado')->group(function () {
        // Validación y Catálogos
        Route::get('/verificar-por-origen', [HojaVidaController::class, 'verificarEgresadoPorCodigoOrigen']);
        Route::get('/catalogos/{nombreCatalogo}', [HojaVidaController::class, 'obtenerCatalogoParaSelects']);
        Route::get('/niveles-estudio', [HojaVidaController::class, 'listarNivelesEstudio']);

        // Hoja de Vida (CV)
        Route::get('/hoja-vida', [HojaVidaController::class, 'show']);
        Route::post('/hoja-vida/actualizar', [HojaVidaController::class, 'update'])->name('egresado.hoja_vida.actualizar');

        // Generación de PDF de la Hoja de Vida
        Route::get('/hoja-vida/pdf', [HojaVidaController::class, 'generarPDF']);

        // Secciones de la Hoja de Vida
        Route::post('/datos-personales', [HojaVidaController::class, 'guardarDatosPersonales'])->name('egresado.datos_personales.guardar');

        // Formación Académica (CRUD)
        Route::post('/formacion', [HojaVidaController::class, 'storeFormacion']);
        Route::put('/formacion/{idFormacion}', [HojaVidaController::class, 'updateFormacion']);
        Route::delete('/formacion/{idFormacion}', [HojaVidaController::class, 'destroyFormacion']);

        // Experiencia Laboral (CRUD)
        Route::post('/experiencia', [HojaVidaController::class, 'storeExperiencia']);
        Route::put('/experiencia/{idExperiencia}', [HojaVidaController::class, 'updateExperiencia']);
        Route::delete('/experiencia/{idExperiencia}', [HojaVidaController::class, 'destroyExperiencia']);

        // Postulaciones y Vacantes
        Route::get('/vacantes', [BusquedaVacanteController::class, 'index']);
        Route::post('/vacantes/{codigoVacante}/postular', [PostulacionController::class, 'store']);
        Route::get('/postulaciones', [PostulacionController::class, 'index']);
        Route::put('/postulaciones/{id}/reactivar', [PostulacionController::class, 'reactivate']);
    });


    // ----------------------------------
    // --- RUTAS PARA EMPRESAS ---
    // ----------------------------------
    Route::prefix('empresa')->group(function () {
        // Registro (puede ser una ruta protegida si el registro lo hace un administrador o funcionario)
        Route::post('/registro', [EmpresaRegistroController::class, 'store']);

        // Perfil y Dashboard
        Route::get('/perfil', [EmpresaPerfilController::class, 'show']);
        Route::put('/perfil', [EmpresaPerfilController::class, 'update']);
        Route::get('/dashboard', [EmpresaPerfilController::class, 'dashboard']);

        // Sedes (CRUD)
        Route::post('/sedes', [EmpresaPerfilController::class, 'storeSede']);
        Route::put('/sedes/{idSede}', [EmpresaPerfilController::class, 'updateSede']);
        Route::delete('/sedes/{idSede}', [EmpresaPerfilController::class, 'destroySede']);

        // Funcionarios (CRUD)
        Route::post('/funcionarios', [EmpresaPerfilController::class, 'storeFuncionario']);
        Route::put('/funcionarios/{idFuncionario}', [EmpresaPerfilController::class, 'updateFuncionario']);
        Route::delete('/funcionarios/{idFuncionario}', [EmpresaPerfilController::class, 'destroyFuncionario']);

        // Vacantes (API Resource)
        Route::apiResource('vacantes', VacanteController::class);
        Route::get('/vacantes/{idVacante}/postulantes', [PostulanteController::class, 'index']);

        // Postulantes y Oferentes
        Route::post('/postulantes/preseleccionar', [PostulanteController::class, 'preseleccionar']);
        Route::get('/oferentes/buscar', [BusquedaOferenteController::class, 'index']);

        // Catálogos para la Empresa
        Route::prefix('catalogos')->group(function () {
            // Catálogos generales basados en nombre de tabla
            Route::get('/items/{tableName}', [ItemsController::class, 'getGenericItems']);
            // Catálogos específicos
            Route::get('/programas-academicos', [ProgramaController::class, 'getProgramas'])->name('empresa.catalogos.programas');
            Route::get('/disciplinas', [PostulanteController::class, 'listarDisciplinas']);
        });
    });


    // ----------------------------------------------------
    // --- RUTAS PARA EMPLEO (PRESTADOR / ADMINISTRACIÓN) ---
    // ----------------------------------------------------
    Route::prefix('empleo')->group(function () {
        // Moderación
        Route::get('/vacantes/moderacion', [ModeracionController::class, 'listarVacantes']);
        Route::patch('/vacantes/{idVacante}/moderar', [ModeracionController::class, 'actualizarEstado']);

        // Servicios de Colocación
        Route::post('/remisiones', [RemisionController::class, 'store']);
        Route::post('/orientaciones', [OrientacionController::class, 'store']);
        Route::get('/orientaciones/tipos', [OrientacionController::class, 'tipos']);

        // 🆕 Gestión de Postulaciones por Prestador (Remisión de HV)
        Route::prefix('prestador')->group(function () {
            // Listar todas las postulaciones en estado APLICADA (1)
            Route::get('/postulaciones', [PostulacionPrestadorController::class, 'index']);

            // Actualizar estado de postulación (REMITIR=3 o RECHAZAR=6)
            Route::put('/postulaciones/{id}/estado', [PostulacionPrestadorController::class, 'actualizarEstado']);

            // Ver perfil completo del egresado
            Route::get('/postulaciones/egresado/{id}/perfil', [PostulacionPrestadorController::class, 'verPerfilEgresado']);

            // Ver detalles de la vacante
            Route::get('/vacantes/{id}', [PostulacionPrestadorController::class, 'verDetalleVacante']);
        });

        // Exportación de Datos
        Route::post('/exportar/vacantes', [ExportacionController::class, 'exportarVacantes']);
        Route::post('/exportar/oferentes', [ExportacionController::class, 'exportarOferentes']);
        Route::get('/exportaciones/historial', [ExportacionController::class, 'listarHistorial']);
        Route::get('/exportaciones/{idExportacion}/descargar', [ExportacionController::class, 'descargarExportacion']);

        // Reportes
        Route::get('/reportes/colocacion', [ReporteController::class, 'reporteColocacion']);

        // Gestión de Catálogos (CRUD Genérico)
        Route::prefix('catalogos')->group(function () {
            Route::get('/{catalogo}', [CatalogoController::class, 'index']);
            Route::post('/{catalogo}', [CatalogoController::class, 'store']);
            Route::get('/{catalogo}/{id}', [CatalogoController::class, 'show']);
            Route::put('/{catalogo}/{id}', [CatalogoController::class, 'update']);
            Route::delete('/{catalogo}/{id}', [CatalogoController::class, 'destroy']);
        });
    });
});