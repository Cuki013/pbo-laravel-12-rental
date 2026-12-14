<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleTypeController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Wajib login
Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('home');

    // Transaksi
    Route::resource('rentals', RentalController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/rentals/{rental}/kembalikan', [RentalController::class, 'returnForm'])->name('rentals.return-form');
    Route::put('/rentals/{rental}/kembalikan', [RentalController::class, 'processReturn'])->name('rentals.return');
    Route::post('/rentals/{rental}/pembayaran', [PaymentController::class, 'store'])->name('payments.store');

    // Master data
    Route::resource('vehicles', VehicleController::class);
    Route::patch('/vehicles/{vehicle}/perawatan', [VehicleController::class, 'toggleMaintenance'])->name('vehicles.maintenance');
    Route::resource('customers', CustomerController::class);

    // Khusus admin
    Route::middleware(['admin'])->group(function () {
        Route::resource('vehicle-types', VehicleTypeController::class)->except(['show']);
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    });
});
