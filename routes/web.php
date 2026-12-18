<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Inertia::render('Home'))->name('home');

Route::middleware('auth')->post('/sales', [\App\Http\Controllers\SaleController::class, 'store'])->name('sales.store');

Route::middleware('auth')->post('/sales', [\App\Http\Controllers\SaleController::class, 'store'])->name('sales.store');
