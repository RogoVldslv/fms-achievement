<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LoginController;
use App\Livewire\CatalogPage;
use App\Livewire\ProfilePage;
use Illuminate\Support\Facades\Route;

Route::get('/', CatalogPage::class)->name('home');
Route::get('/users/{user}', ProfilePage::class)->name('profiles.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
