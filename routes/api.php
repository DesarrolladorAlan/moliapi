<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Ruta protegida para obtener usuario autenticado
Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

