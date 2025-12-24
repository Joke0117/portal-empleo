<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Modules\Recursos\Http\Controllers\RecursosController;
use Modules\Recursos\Http\Controllers\MantenimientoCorrectivoController;
use Modules\Recursos\Http\Controllers\MantenimientoCorrectivoSeguimientoController;


Route::middleware('api.auth')->resource('mantenimiento-correctivo', MantenimientoCorrectivoController::class);

Route::middleware('api.auth')->group(function () {
    // Obtener tipos de seguimiento
    Route::get('/mantenimiento-correctivo/tipos-seguimiento', [MantenimientoCorrectivoSeguimientoController::class, 'obtenerTiposSeguimiento']);

    // Crear un seguimiento para un reporte de mantenimiento
    Route::post('/mantenimiento-correctivo/{codigoReporte}/seguimiento', [MantenimientoCorrectivoSeguimientoController::class, 'crearSeguimiento']);

    // Obtener seguimientos de un reporte de mantenimiento
    Route::get('/mantenimiento-correctivo/{codigoReporte}/seguimientos', [MantenimientoCorrectivoSeguimientoController::class, 'obtenerSeguimientos']);

    // Cerrar un reporte de mantenimiento
    Route::post('/mantenimiento-correctivo/{codigoReporte}/cerrar', [MantenimientoCorrectivoSeguimientoController::class, 'cerrarReporte']);
});