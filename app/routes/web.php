<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\SyncLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::prefix('comptes')->name('accounts.')->group(function (): void {
        Route::get('/', [SocialAccountController::class, 'index'])->name('index');
        Route::get('/historique', [SyncLogController::class, 'index'])->name('sync-logs');
        Route::post('/{account}/deconnexion', [SocialAccountController::class, 'disconnect'])->name('disconnect');
    });
});
