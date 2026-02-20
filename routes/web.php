<?php

use App\Http\Controllers\Auth\OAuthLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return ['Laravel' => app()->version()];
});

// OAuth2 Login Routes (required by Passport's authorize flow)
Route::get('/login', [OAuthLoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [OAuthLoginController::class, 'login']);
