<?php

use App\Http\Controllers\Api\AnalysisController;
use App\Http\Controllers\Api\LibraryVideoController;
use App\Http\Controllers\Api\SystemController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app' => config('app.name'),
    'time' => now()->toIso8601String(),
]))->name('api.health');

Route::get('/system/status', [SystemController::class, 'status']);

Route::get('/analyses', [AnalysisController::class, 'index']);
Route::post('/analyses', [AnalysisController::class, 'store']);
Route::get('/analyses/{analysis}', [AnalysisController::class, 'show']);
Route::post('/analyses/{analysis}/retry', [AnalysisController::class, 'retry']);
Route::delete('/analyses/{analysis}', [AnalysisController::class, 'destroy']);

Route::get('/library', [LibraryVideoController::class, 'index']);
Route::post('/library', [LibraryVideoController::class, 'store']);
Route::get('/library/{video}', [LibraryVideoController::class, 'show']);
Route::post('/library/{video}', [LibraryVideoController::class, 'update']);
Route::post('/library/{video}/reindex', [LibraryVideoController::class, 'reindex']);
Route::delete('/library/{video}', [LibraryVideoController::class, 'destroy']);
