<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

// Rutas para conectar vendedores
Route::get('/sellers', [SellerController::class, 'index'])->name('sellers.index');
Route::post('/sellers', [SellerController::class, 'store'])->name('sellers.store');
Route::get('/sellers/{seller}/connect', [SellerController::class, 'connect'])->name('sellers.connect');
Route::get('/mercadopago/callback', [SellerController::class, 'callback'])->name('mercadopago.callback');

// Rutas para checkout con split
Route::get('/checkout/{seller}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/{seller}', [CheckoutController::class, 'process'])->name('checkout.process');
Route::get('/success', [CheckoutController::class, 'success'])->name('checkout.success');

Route::post('/webhook/mercadopago', [CheckoutController::class, 'webhook'])->name('mercadopago.webhook');