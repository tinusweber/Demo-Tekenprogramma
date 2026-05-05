<?php

use App\Http\Controllers\DrawingController;
use App\Http\Controllers\EditorPlacementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ScaleCalibrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DrawingController::class, 'index'])->name('drawings.index');
Route::get('/drawings/create', [DrawingController::class, 'create'])->name('drawings.create');
Route::post('/drawings', [DrawingController::class, 'store'])->name('drawings.store');
Route::get('/drawings/{drawing}', [DrawingController::class, 'show'])->name('drawings.show');

Route::post('/drawings/{drawing}/calibration', [ScaleCalibrationController::class, 'store'])
    ->name('drawings.calibration.store');

Route::post('/drawings/{drawing}/placements', [EditorPlacementController::class, 'store'])
    ->name('drawings.placements.store');
Route::patch('/drawings/{drawing}/placements/{placedProduct}', [EditorPlacementController::class, 'update'])
    ->name('drawings.placements.update');
Route::delete('/drawings/{drawing}/placements/{placedProduct}', [EditorPlacementController::class, 'destroy'])
    ->name('drawings.placements.destroy');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
