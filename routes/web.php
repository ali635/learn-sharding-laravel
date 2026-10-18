<?php

use App\Http\Controllers\ShardingDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShardingDashboardController::class, 'index'])->name('home');

Route::prefix('sharding')->name('sharding.')->group(function () {
    Route::get('/', [ShardingDashboardController::class, 'index'])->name('index');
    Route::get('/api/stats', [ShardingDashboardController::class, 'apiStats'])->name('api.stats');
    Route::get('/api/customers', [ShardingDashboardController::class, 'apiCustomers'])->name('api.customers');
    Route::post('/api/customers', [ShardingDashboardController::class, 'apiStoreCustomer'])->name('api.customers.store');
    Route::get('/api/customers/{id}', [ShardingDashboardController::class, 'apiShowCustomer'])->name('api.customers.show');
    Route::put('/api/customers/{id}', [ShardingDashboardController::class, 'apiUpdateCustomer'])->name('api.customers.update');
    Route::delete('/api/customers/{id}', [ShardingDashboardController::class, 'apiDeleteCustomer'])->name('api.customers.destroy');
    Route::post('/api/experiment', [ShardingDashboardController::class, 'apiRunExperiment'])->name('api.experiment');
});
