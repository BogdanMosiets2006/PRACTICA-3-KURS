<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\EnergyProductionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/energy', [EnergyProductionController::class, 'index']);
Route::post('/energy', [EnergyProductionController::class, 'store']);
Route::put('/energy/{energy}', [EnergyProductionController::class, 'update']);
Route::delete('/energy', [EnergyProductionController::class, 'destroyMany']);
Route::get('/energy/totals', [EnergyProductionController::class, 'totals']);
Route::get('/energy/export', [EnergyProductionController::class, 'export']);
Route::get('/energy/task1', [EnergyProductionController::class, 'task1']);
Route::get('/energy/task2', [EnergyProductionController::class, 'task2']);
Route::get('/energy/task3', [EnergyProductionController::class, 'task3']);
