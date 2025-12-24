<?php

use Illuminate\Support\Facades\Route;
use Modules\Recursos\Http\Controllers\RecursosController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('recursos', RecursosController::class)->names('recursos');
});
