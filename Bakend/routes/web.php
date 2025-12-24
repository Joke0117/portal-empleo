<?php

use Illuminate\Support\Facades\Route;
use Modules\PortalEmpleo\Http\Controllers\PortalEmpleoController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('portalempleos', PortalEmpleoController::class)->names('portalempleo');
});
