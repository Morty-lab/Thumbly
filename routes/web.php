<?php

use Illuminate\Support\Facades\Route;

// Every non-API path is handed to the React SPA; React Router decides what renders.
Route::view('/{any?}', 'app')
    ->where('any', '^(?!api(?:/|$)|up$|sanctum/).*$')
    ->name('spa');
