<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductFileController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/products', [ProductFileController::class, 'index'])->name('products.index');
Route::get('/products/data', [ProductFileController::class, 'data'])->name('products.data');
Route::post('/products', [ProductFileController::class, 'store'])->name('products.store');
Route::put('/products/{id}', [ProductFileController::class, 'update'])->name('products.update');
