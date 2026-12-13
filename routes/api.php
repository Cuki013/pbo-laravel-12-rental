<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Api\VehicleTypeController;
use Illuminate\Support\Facades\Route;

/*
| Semua route di file ini otomatis diberi awalan /api (diatur di bootstrap/app.php).
| name('api.') supaya nama route tidak bentrok dengan route web (vehicles.index, dll).
*/
Route::name('api.')->group(function () {
    Route::get('/vehicle-types', [VehicleTypeController::class, 'index'])->name('vehicle-types.index');

    // apiResource = resource tanpa create & edit (API tidak butuh halaman form)
    Route::apiResource('vehicles', VehicleController::class);

    Route::apiResource('customers', CustomerController::class)->only(['index', 'show']);

    Route::apiResource('rentals', RentalController::class)->only(['index', 'show', 'store']);
    Route::put('/rentals/{rental}/kembalikan', [RentalController::class, 'kembalikan'])->name('rentals.return');

    Route::get('/stats', [StatsController::class, 'index'])->name('stats');
});
